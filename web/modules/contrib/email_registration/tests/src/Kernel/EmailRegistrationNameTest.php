<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the documented username generation hooks.
 */
#[Group('email_registration')]
#[RunTestsInSeparateProcesses]
class EmailRegistrationNameTest extends KernelTestBase {

  /**
   * The deprecation message for hook_email_registration_name().
   */
  protected const NAME_HOOK_DEPRECATION = '"hook_email_registration_name()" is deprecated in email_registration:2.0.0 and is removed from email_registration:3.0.0. Use hook_email_registration_name_alter instead. See https://www.drupal.org/project/email_registration/issues/3396028';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'email_registration',
    'email_registration_name_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['user']);
  }

  /**
   * Tests that the API example includes the account UUID in the name.
   *
   * The user ID is not available yet when the hook runs for a new account.
   *
   * @see https://www.drupal.org/project/email_registration/issues/3504383
   */
  #[IgnoreDeprecations]
  public function testUsernameContainsAccountUuid(): void {
    $this->expectUserDeprecationMessage(self::NAME_HOOK_DEPRECATION);
    $account = $this->createAccount();
    $this->assertUuidName('u', $account);
  }

  /**
   * Tests that the user ID is not available in the hooks for a new account.
   *
   * Both hooks run in hook_ENTITY_TYPE_presave(), before storage assigns the
   * user ID.
   *
   * @see https://www.drupal.org/project/email_registration/issues/3504383
   */
  #[IgnoreDeprecations]
  public function testAccountIdNotAvailableInHooks(): void {
    $this->expectUserDeprecationMessage(self::NAME_HOOK_DEPRECATION);
    // createAccount() asserts that the saved account has an ID.
    $this->createAccount();

    $state = $this->container->get('state');
    foreach (['name', 'name_alter'] as $hook) {
      $seen = $state->get('email_registration_name_test.seen.' . $hook);
      $this->assertIsArray($seen, "hook_email_registration_$hook() was invoked.");
      $this->assertNull($seen['id'], "The user ID is not available in hook_email_registration_$hook().");
      $this->assertTrue($seen['is_new'], "The account is new in hook_email_registration_$hook().");
    }
  }

  /**
   * Tests that the alter hook includes the account UUID in the name.
   */
  public function testAlteredUsernameContainsAccountUuid(): void {
    $this->container->get('state')->set('email_registration_name_test.hook', 'alter');
    $account = $this->createAccount();
    $this->assertUuidName('u', $account);
  }

  /**
   * Tests that the alter hook keeps a username that is already set.
   */
  public function testAlterKeepsExistingUsername(): void {
    $this->container->get('state')->set('email_registration_name_test.hook', 'alter');
    // A new account with a username, as when an admin creates the account.
    $account = $this->createAccount(['name' => 'herberte']);
    $this->assertSame('herberte', $account->getAccountName());

    // A later save of the existing account.
    $account->save();
    $this->assertSame('herberte', $account->getAccountName());
  }

  /**
   * Tests that the alter hook renames an existing account with a temp name.
   *
   * The "Update username" action sets a temporary "email_registration_" name
   * on existing accounts and saves them.
   */
  public function testAlterRenamesExistingAccountWithTemporaryName(): void {
    $this->container->get('state')->set('email_registration_name_test.hook', 'alter');
    $account = $this->createAccount(['name' => 'herberte']);

    $account->setUsername('email_registration_' . $this->randomMachineName());
    $account->save();
    $this->assertFalse($this->container->get('state')->get('email_registration_name_test.seen.name_alter')['is_new']);
    $this->assertUuidName('u', $account);
  }

  /**
   * Tests that the alter hook can use a field value set on the new account.
   */
  public function testAlteredUsernameContainsFieldValue(): void {
    $this->enableModules(['field', 'options']);
    FieldStorageConfig::create([
      'field_name' => 'field_platform',
      'entity_type' => 'user',
      'type' => 'list_string',
      'settings' => [
        'allowed_values' => [
          'iOS' => 'iOS',
          'Android' => 'Android',
        ],
      ],
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_platform',
      'entity_type' => 'user',
      'bundle' => 'user',
      'label' => 'Platform',
    ])->save();
    $this->container->get('state')->set('email_registration_name_test.hook', 'platform');

    $account = $this->createAccount(['field_platform' => 'iOS']);
    $this->assertUuidName('iOS', $account);
  }

  /**
   * Asserts that the username is a prefix and the start of the account UUID.
   *
   * @param string $prefix
   *   The expected username prefix.
   * @param \Drupal\user\UserInterface $account
   *   The saved account.
   */
  protected function assertUuidName(string $prefix, UserInterface $account): void {
    $name = $account->getAccountName();
    $this->assertMatchesRegularExpression('/^' . preg_quote($prefix, '/') . '-[0-9a-f]{8}$/', $name);
    $this->assertStringEndsWith(substr($account->uuid(), 0, 8), $name);
  }

  /**
   * Creates a new account with an empty name and reloads it from storage.
   *
   * @param array $values
   *   (optional) Additional field values for the account.
   *
   * @return \Drupal\user\UserInterface
   *   The saved account, reloaded from storage.
   */
  protected function createAccount(array $values = []): UserInterface {
    // Leave the ID unset so that storage assigns it during registration.
    $account = User::create($values + [
      'name' => '',
      'mail' => 'test@example.com',
    ]);
    $account->save();
    $this->assertNotEmpty($account->id());

    $storage = $this->container->get('entity_type.manager')->getStorage('user');
    $storage->resetCache([$account->id()]);
    $account = $storage->load($account->id());
    $this->assertInstanceOf(UserInterface::class, $account);
    return $account;
  }

}
