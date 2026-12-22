<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration_username\Functional;

use Drupal\Tests\email_registration\Functional\EmailRegistrationFunctionalTestBase;
use Drupal\Tests\email_registration\Traits\EmailRegistrationTestTrait;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * This class provides methods specifically for testing something.
 */
#[Group('email_registration_username')]
#[RunTestsInSeparateProcesses]
class EmailRegistrationUsernameFunctionalTest extends EmailRegistrationFunctionalTestBase {
  use EmailRegistrationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'token',
    'email_registration_username',
  ];

  /**
   * Tests if installing the module, won't break the site.
   */
  public function testInstallation(): void {
    $session = $this->assertSession();
    $this->drupalGet('<front>');
    // Ensure the status code is success:
    $session->statusCodeEquals(200);
    // Ensure the correct test page is loaded as front page:
    $session->pageTextContains('Test page text.');
  }

  /**
   * Tests if uninstalling the module, won't break the site.
   */
  public function testUninstallation(): void {
    $this->drupalLogin($this->adminUser);
    // Go to uninstallation page an uninstall email_registration_username:
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();
    $this->drupalGet('/admin/modules/uninstall');
    $session->statusCodeEquals(200);
    $page->checkField('edit-uninstall-email-registration-username');
    $page->pressButton('edit-submit');
    $session->statusCodeEquals(200);
    // Confirm uninstall:
    $page->pressButton('edit-submit');
    $session->statusCodeEquals(200);
    $session->pageTextContains('The selected modules have been uninstalled.');
    // Retest the frontpage:
    $this->drupalGet('<front>');
    // Ensure the status code is success:
    $session->statusCodeEquals(200);
    // Ensure the correct test page is loaded as front page:
    $session->pageTextContains('Test page text.');
  }

  /**
   * Tests if the account registration works as expected.
   */
  public function testAccountRegistration(): void {
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();
    $testUserMail = 'test@test.com';

    // Register a new user via UI:
    $this->drupalGet('/user/register');
    $session->statusCodeEquals(200);
    $page->fillField('edit-mail', $testUserMail);
    $page->pressButton('edit-submit');
    $session->statusCodeEquals(200);
    $session->pageTextContains('A welcome message with further instructions has been sent to your email address.');

    // Check, that the new users account name is equal to their mail:
    $users = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['mail' => $testUserMail]);
    $testUser = $users ? reset($users) : NULL;
    $this->assertSame($testUserMail, $testUser->getEmail());
    $this->assertSame($testUserMail, $testUser->getAccountName());
  }

  /**
   * Tests, that the mail and username are in sync on already synced account.
   */
  public function testMailAndUsernameSyncedOnSyncedAccount(): void {
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    // Change the mail and see if the username will be changed as well:
    $testUser->setEmail('changed@changed.com')->save();
    $this->assertSame($testUser->getEmail(), $testUser->getAccountName());
  }

  /**
   * Tests, that mail and username don't sync, if they were not synced before.
   */
  public function testMailAndUsernameNotSyncedOnUnsyncedAccount(): void {
    // Create a test user with an unsynced mail and username:
    $testUser = $this->drupalCreateUser([], 'test', FALSE, [
      'mail' => 'test@test.com',
    ]);
    // Change the mail and see if the username stays the same:
    $testUser->setEmail('changed@changed.com')->save();
    $this->assertSame('test', $testUser->getAccountName());
  }

  /**
   * Tests the "email_registration_update_username" action.
   */
  public function testBatchAction(): void {
    // Check the active users username:
    $this->assertSame('user', $this->user->getAccountName());
    $this->assertSame('adminUser', $this->adminUser->getAccountName());

    $updateUsernameAction = \Drupal::entityTypeManager()
      ->getStorage('action')
      ->load('email_registration_update_username');
    $updateUsernameAction->execute([$this->user, $this->adminUser]);

    // Check the active users username is now their email address:
    $this->assertSame($this->user->getEmail(), $this->user->getAccountName());
    $this->assertSame($this->adminUser->getEmail(), $this->adminUser->getAccountName());
  }

  /**
   * Tests if the override can be disabled.
   */
  public function testDisplayOverrideDisabled(): void {
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    $this->config('email_registration_username.settings')->set('username_display_override_mode', 'disabled')->save();
    // Login as a user without the 'view user email addresses' permission:
    $this->drupalLogin($this->user);

    // Override shouldn't happen:
    $this->assertSame('test@test.com', $testUser->getDisplayName());
  }

  /**
   * Tests the override default.
   */
  public function testDisplayOverrideDefault(): void {
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    $this->config('email_registration_username.settings')->set('username_display_override_mode', 'email_registration')->save();
    // Login as a user without the 'view user email addresses' permission:
    $this->drupalLogin($this->user);

    $this->assertNotSame('test@test.com', $testUser->getDisplayName());
    // The default/fallback logic should obfuscate "test@test.com" to "test":
    $this->assertSame('test', $testUser->getDisplayName());
  }

  /**
   * Test override with a custom static override value.
   */
  public function testCustomDisplayOverrideStaticValue(): void {
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    // Login as a user without the 'view user email addresses' permission:
    $this->drupalLogin($this->user);
    $this->config('email_registration_username.settings')->set('username_display_override_mode', 'custom')->save();
    $this->config('email_registration_username.settings')->set('username_display_custom', 'OBFUSCATED')->save();

    $this->assertNotSame('test@test.com', $testUser->getDisplayName());
    $this->assertSame('OBFUSCATED', $testUser->getDisplayName());
  }

  /**
   * Tests override with a static override value set through the UI.
   */
  public function testDisplayOverrideStaticValueViaUi(): void {
    $session = $this->assertSession();
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    // Login as a user with admin permissions:
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('/admin/config/people/accounts');
    $session->statusCodeEquals(200);

    // Use submitForm() rather than pressButton(): it resets the test's config
    // factory, so $this->config() below reads the saved values.
    // In 'custom' mode, reject values that are empty after trimming.
    $this->submitForm([
      'username_display_override_mode' => 'custom',
      'username_display_custom' => '   ',
    ], 'Save configuration');
    $session->pageTextContains('A custom display name is required when the display name override mode is "custom".');
    $config = $this->config('email_registration_username.settings');
    $this->assertSame('disabled', $config->get('username_display_override_mode'));

    // Surrounding whitespace is trimmed before the value is saved.
    $this->submitForm([
      'username_display_override_mode' => 'custom',
      'username_display_custom' => '  OBFUSCATED  ',
    ], 'Save configuration');
    $session->statusCodeEquals(200);
    $session->pageTextContains('The configuration options have been saved.');
    $config = $this->config('email_registration_username.settings');
    $this->assertSame('custom', $config->get('username_display_override_mode'));
    $this->assertSame('OBFUSCATED', $config->get('username_display_custom'));
    $this->drupalLogout();

    // The anonymous user should see all users obfuscated:
    $this->assertNotSame('test@test.com', $testUser->getDisplayName());
    $this->assertSame('OBFUSCATED', $testUser->getDisplayName());

    // An authenticated user without the "view user email addresses", should
    // also see it obfuscated:
    $this->drupalLogin($this->user);
    $this->assertNotSame('test@test.com', $testUser->getDisplayName());
    $this->assertSame('OBFUSCATED', $testUser->getDisplayName());
  }

  /**
   * Tests override with a token.
   */
  public function testDisplayOverrideTokenSiteName(): void {
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    // Login as a user without the 'view user email addresses' permission:
    $this->drupalLogin($this->user);
    $this->config('email_registration_username.settings')->set('username_display_override_mode', 'custom')->save();
    $this->config('email_registration_username.settings')->set('username_display_custom', '[site:name]')->save();

    $this->assertSame('Drupal', $testUser->getDisplayName());
  }

  /**
   * Tests override with a different token.
   */
  public function testDisplayOverrideTokenUserMail(): void {
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    // Login as a user without the 'view user email addresses' permission:
    $this->drupalLogin($this->user);
    $this->config('email_registration_username.settings')->set('username_display_override_mode', 'custom')->save();
    $this->config('email_registration_username.settings')->set('username_display_custom', '[user:mail]')->save();

    $this->assertSame('test@test.com', $testUser->getDisplayName());
  }

  /**
   * Test the override on nodes.
   */
  public function testDisplayOverrideOnNode(): void {
    $session = $this->assertSession();
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);
    \Drupal::service('module_installer')->install(['node']);

    $this->createContentType(['type' => 'article']);
    $node = $this->createNode([
      'type' => 'article',
      'id' => 1,
      'title' => 'test123',
    ]);
    $node->setOwner($testUser);
    $node->save();

    // Login as a user without the 'view user email addresses' permission:
    $this->drupalLogin($this->user);
    $this->config('email_registration_username.settings')->set('username_display_override_mode', 'email_registration')->save();

    // See if the author is obfuscated:
    $this->drupalGet('/node/' . $node->id());
    $session->pageTextContains('Submitted by test on');
    $session->pageTextNotContains('Submitted by test@test.com on');

    $this->drupalLogout();
    // Login as a user WITH the 'view user email addresses' permission:
    $mailUser = $this->drupalCreateUser(['view user email addresses'], 'mailUser@mailUser.com', FALSE, ['mail' => 'mailUser@mailUser.com']);
    $this->drupalLogin($mailUser);

    // See if the author is not obfuscated anymore:
    $this->drupalGet('/node/' . $node->id());
    $session->pageTextContains('Submitted by test@test.com on');
    $session->pageTextNotContains('Submitted by test on');

    // Logout and see what a user without the "View user email address" and
    // "View user information" can see:
    $this->drupalLogout();
    $this->drupalGet('/node/' . $node->id());
    $session->pageTextContains('Submitted by test on');
    $session->pageTextNotContains('Submitted by test@test.com on');
  }

  /**
   * Test the override on profile pages.
   */
  public function testDisplayOverrideOnProfilePage(): void {
    $session = $this->assertSession();
    // Create a test user with an already synced mail and username:
    $testUser = $this->drupalCreateUser([], 'test@test.com', FALSE, [
      'mail' => 'test@test.com',
    ]);

    // Login as a user without the 'view user email addresses' permission, but
    // with the 'access user profiles' permission:
    $accessUserRole = $this->createRole(['access user profiles']);
    $this->user->addRole($accessUserRole);
    $this->user->save();
    $this->drupalLogin($this->user);
    $this->config('email_registration_username.settings')->set('username_display_override_mode', 'email_registration')->save();

    // See if the author is obfuscated:
    $this->drupalGet('/user/' . $testUser->id());
    $session->elementTextEquals('css', 'h1', 'test');

    $this->drupalLogout();
    // Login as a user WITH the 'view user email addresses' and 'access user
    // profiles' permissions:
    $mailUser = $this->drupalCreateUser([
      'view user email addresses',
      'access user profiles',
    ], 'mailUser@mailUser.com', FALSE, ['mail' => 'mailUser@mailUser.com']);
    $this->drupalLogin($mailUser);

    // See if the author is not obfuscated anymore:
    $this->drupalGet('/user/' . $testUser->id());
    $session->elementTextEquals('css', 'h1', 'test@test.com');
  }

  /**
   * Tests username truncation when registering with a very long email.
   */
  public function testLongEmailUsernameTruncation(): void {
    $this->container->get('config.factory')->getEditable('user.settings')
      ->set('verify_mail', FALSE)
      ->set('register', UserInterface::REGISTER_VISITORS)
      ->save();

    // Full email longer than UserInterface::USERNAME_MAX_LENGTH (60).
    // Local part is 49 chars; with "@example.com" the mail is 61 chars.
    $localPart = str_repeat('a', UserInterface::USERNAME_MAX_LENGTH - 11);
    $pass = $this->randomString(10);
    $mail = $localPart . '@example.com';
    $this->assertGreaterThan(UserInterface::USERNAME_MAX_LENGTH, mb_strlen($mail));

    $this->drupalGet('/user/register');
    $this->submitForm([
      'mail' => $mail,
      'pass[pass1]' => $pass,
      'pass[pass2]' => $pass,
    ], 'Create new account');

    $users = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['mail' => $mail]);
    $account = $users ? reset($users) : NULL;
    $this->assertNotFalse($account);

    // Check if we get the expected trimmed mail as username:
    $expectedUsername = mb_substr($mail, 0, UserInterface::USERNAME_MAX_LENGTH);
    $this->assertSame($expectedUsername, $account->getAccountName());

    // Assert that the length equals:
    $this->assertEquals(UserInterface::USERNAME_MAX_LENGTH, mb_strlen($account->getAccountName()));
  }

  /**
   * Tests that saving the settings form keeps "login_with_username" unchanged.
   *
   * The submodule disables the checkbox, so the form must save the stored
   * value unchanged. Store TRUE, because the unchecked disabled checkbox
   * would also submit FALSE.
   */
  public function testLoginWithUsernameStaysDisabled(): void {
    $this->config('email_registration.settings')->set('login_with_username', TRUE)->save();
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('/admin/config/people/accounts');
    $this->assertSession()->fieldDisabled('login_with_username');
    $this->submitForm([], 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');
    $this->assertTrue($this->config('email_registration.settings')->get('login_with_username'));
  }

}
