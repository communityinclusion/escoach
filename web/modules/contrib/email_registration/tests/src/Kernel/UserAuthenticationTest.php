<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the user.auth service provided by Email Registration.
 */
#[Group('email_registration')]
#[RunTestsInSeparateProcesses]
class UserAuthenticationTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'email_registration',
    'email_registration_test',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['email_registration']);
  }

  /**
   * Tests account lookup by email address and by username.
   */
  public function testLookupAccount(): void {
    $account = $this->createUser([], 'test_user', FALSE, ['mail' => 'test_user@example.com']);
    $user_auth = $this->container->get('user.auth');

    // Username login is disabled by default.
    $this->assertSame($account->id(), $user_auth->lookupAccount('test_user@example.com')->id());
    $this->assertFalse($user_auth->lookupAccount('test_user'));

    $this->setLoginWithUsername(TRUE);
    // Get the service again. Otherwise, PHPStan assumes lookupAccount()
    // returns the same value as before the setting changed.
    $user_auth = $this->container->get('user.auth');
    $this->assertSame($account->id(), $user_auth->lookupAccount('test_user@example.com')->id());
    $this->assertSame($account->id(), $user_auth->lookupAccount('test_user')->id());

    // Unknown and invalid identifiers.
    $this->assertFalse($user_auth->lookupAccount('unknown@example.com'));
    $this->assertFalse($user_auth->lookupAccount('unknown'));
    $this->assertFalse($user_auth->lookupAccount(''));
    $this->assertFalse($user_auth->lookupAccount(NULL));
  }

  /**
   * Tests that account lookup ignores surrounding whitespace.
   */
  public function testLookupAccountTrimsWhitespace(): void {
    $account = $this->createUser([], 'test_user', FALSE, ['mail' => 'test_user@example.com']);
    $this->setLoginWithUsername(TRUE);
    $user_auth = $this->container->get('user.auth');

    // Mobile keyboards often add a space when autocompleting.
    $this->assertSame($account->id(), $user_auth->lookupAccount(' test_user@example.com ')->id());
    $this->assertSame($account->id(), $user_auth->lookupAccount("\ttest_user@example.com\n")->id());
    $this->assertSame($account->id(), $user_auth->lookupAccount(' test_user ')->id());
    $this->assertFalse($user_auth->lookupAccount(' '));
  }

  /**
   * Tests that an email address match wins over a username match.
   */
  public function testLookupAccountPrefersEmail(): void {
    $this->setLoginWithUsername(TRUE);
    // The first user's username is the second user's email address.
    $this->createUser([], 'shared@example.com', FALSE, ['mail' => 'first@example.com']);
    $second = $this->createUser([], 'second', FALSE, ['mail' => 'shared@example.com']);

    $user_auth = $this->container->get('user.auth');
    $this->assertSame($second->id(), $user_auth->lookupAccount('shared@example.com')->id());
  }

  /**
   * Tests account lookup when query access to user entities is denied.
   */
  public function testLookupAccountWithoutQueryAccess(): void {
    $account = $this->createUser([], 'test_user', FALSE, ['mail' => 'test_user@example.com']);

    // Confirm that the test module denies query access to user entities.
    $ids = $this->container->get('entity_type.manager')
      ->getStorage('user')
      ->getQuery()
      ->accessCheck(TRUE)
      ->execute();
    $this->assertSame([], $ids);

    // Login looks up the account while the user is still anonymous, so the
    // lookup must not depend on query access. Check that lookupAccount()
    // finds the account by username and by email address while access is
    // denied.
    $this->setLoginWithUsername(TRUE);
    $user_auth = $this->container->get('user.auth');
    $this->assertSame($account->id(), $user_auth->lookupAccount('test_user')->id());
    $this->assertSame($account->id(), $user_auth->lookupAccount('test_user@example.com')->id());
  }

  /**
   * Sets the "login_with_username" setting.
   */
  protected function setLoginWithUsername(bool $value): void {
    $this->config('email_registration.settings')
      ->set('login_with_username', $value)
      ->save();
  }

}
