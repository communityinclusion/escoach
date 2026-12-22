<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration\Functional;

use Drupal\Core\Url;
use Drupal\email_registration\UsernameCleaner;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the email registration module.
 */
#[Group('email_registration')]
#[RunTestsInSeparateProcesses]
class EmailRegistrationFunctionalTest extends EmailRegistrationFunctionalTestBase {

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
    $page->checkField('edit-uninstall-email-registration');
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
   * Test the error message when a blocked user tries to login.
   */
  public function testBlockedUserLogin(): void {
    $user_config = $this->container->get('config.factory')->getEditable('user.settings');
    $email_registration_config = $this->container->get('config.factory')->getEditable('email_registration.settings');
    $user_config
      ->set('verify_mail', FALSE)
      ->save();
    $user = $this->createUser([], $this->randomMachineName(), FALSE, [
      'mail' => $this->randomMachineName() . '@example.com',
      'pass' => 'test',
      'status' => 0,
    ]);
    $email_registration_config->set('login_with_username', FALSE)->save();
    $this->drupalGet('user/login');
    $this->assertSession()->responseContains('Enter your email address.');
    $this->assertSession()->responseContains('Enter the password that accompanies your email address.');
    $this->submitForm([
      'name' => $user->get('mail')->value,
      'pass' => $user->passRaw,
    ], 'Log in');
    $this->assertSession()->pageTextContains('The account with email address ' . $user->get('mail')->value . ' has not been activated or is blocked.');
  }

  /**
   * Tests login form error messages with and without username login.
   */
  public function testLoginErrorMessages(): void {
    $email_registration_config = $this->container->get('config.factory')->getEditable('email_registration.settings');
    $user = $this->drupalCreateUser();
    $mail = $user->getEmail();
    $name = $user->getAccountName();

    // Username login disabled.
    $email_registration_config->set('login_with_username', FALSE)->save();
    $this->drupalGet('user/login');
    $this->submitForm(['name' => 'unknown@example.com', 'pass' => 'wrong-pass'], 'Log in');
    $this->assertSession()->pageTextContains('Unrecognized email address or password. Forgot your password?');
    $this->drupalGet('user/login');
    $this->submitForm(['name' => $mail, 'pass' => 'wrong-pass'], 'Log in');
    $this->assertSession()->pageTextContains('Unrecognized email address or password. Forgot your password?');
    // The password reset link must not expose the entered email address.
    $this->assertSession()->linkByHrefExists(Url::fromRoute('user.pass')->toString());
    $this->assertSession()->responseNotContains('user/password?name=');

    // Username login enabled.
    $email_registration_config->set('login_with_username', TRUE)->save();
    $this->drupalGet('user/login');
    $this->submitForm(['name' => $name, 'pass' => 'wrong-pass'], 'Log in');
    $this->assertSession()->pageTextContains('Unrecognized email address, username, or password. Forgot your password?');

    // Blocked user with username login enabled.
    $user->block()->save();
    $this->drupalGet('user/login');
    $this->submitForm(['name' => $name, 'pass' => $user->passRaw], 'Log in');
    $this->assertSession()->pageTextContains('The account ' . $name . ' has not been activated or is blocked.');
  }

  /**
   * Tests login form with whitespace around the email address or username.
   */
  public function testLoginTrimsWhitespace(): void {
    $email_registration_config = $this->container->get('config.factory')->getEditable('email_registration.settings');
    $user = $this->drupalCreateUser();

    // Username login disabled: the name field is an email field.
    $email_registration_config->set('login_with_username', FALSE)->save();
    $this->drupalGet('user/login');
    $this->submitForm(['name' => ' ' . $user->getEmail() . ' ', 'pass' => $user->passRaw], 'Log in');
    $this->assertSession()->addressEquals('user/' . $user->id());
    $this->drupalLogout();

    // Username login enabled: the name field is a textfield, which core does
    // not trim.
    $email_registration_config->set('login_with_username', TRUE)->save();
    $this->drupalGet('user/login');
    $this->submitForm(['name' => ' ' . $user->getEmail() . ' ', 'pass' => $user->passRaw], 'Log in');
    $this->assertSession()->addressEquals('user/' . $user->id());
    $this->drupalLogout();

    $this->drupalGet('user/login');
    $this->submitForm(['name' => ' ' . $user->getAccountName() . ' ', 'pass' => $user->passRaw], 'Log in');
    $this->assertSession()->addressEquals('user/' . $user->id());
  }

  /**
   * Tests per-account flood control for login with an email address.
   */
  public function testLoginFloodControl(): void {
    $this->config('user.flood')->set('user_limit', 3)->save();
    $user = $this->drupalCreateUser();

    for ($i = 0; $i < 3; $i++) {
      $this->drupalGet('user/login');
      $this->submitForm(['name' => $user->getEmail(), 'pass' => 'wrong-pass'], 'Log in');
      $this->assertSession()->pageTextContains('Unrecognized email address or password.');
    }

    // The limit applies even with the correct password.
    $this->drupalGet('user/login');
    $this->submitForm(['name' => $user->getEmail(), 'pass' => $user->passRaw], 'Log in');
    $this->assertSession()->statusCodeEquals(403);
    $this->assertSession()->pageTextContains('There have been more than 3 failed login attempts for this account.');
  }

  /**
   * Test various behaviors for anonymous users.
   */
  public function testRegistration(): void {
    $user_config = $this->container->get('config.factory')->getEditable('user.settings');
    $email_registration_config = $this->container->get('config.factory')->getEditable('email_registration.settings');
    $user_config
      ->set('verify_mail', FALSE)
      ->set('register', UserInterface::REGISTER_VISITORS)
      ->save();
    // Try to register a user.
    $name = $this->randomMachineName();
    $pass = $this->randomString(10);
    $register = [
      'mail' => $name . '@example.com',
      'pass[pass1]' => $pass,
      'pass[pass2]' => $pass,
    ];
    $this->drupalGet('/user/register');
    $this->submitForm($register, 'Create new account');
    $this->drupalLogout();

    $login = [
      'name' => $name . '@example.com',
      'pass' => $pass,
    ];
    $this->drupalGet('user/login');
    $this->submitForm($login, 'Log in');

    // Really basic confirmation that the user was created and logged in.
    $this->assertSession()->responseContains('<title>' . $name . ' | Drupal</title>');

    // Now try the immediate login.
    $this->drupalLogout();

    // Try to login with just username, should fail by default.
    $this->drupalGet('user/login');
    $this->assertSession()->responseContains('Enter your email address.');
    $this->assertSession()->responseContains('Email');
    $this->assertSession()->responseNotContains('Email or username');
    $login = [
      'name' => $name,
      'pass' => $pass,
    ];
    $this->submitForm($login, 'Log in');
    // When login_with_username is false, a user cannot login with just their
    // username. The name field is an email field, so core rejects the value.
    $this->assertSession()->pageTextContains('The email address ' . $name . ' is not valid.');
    $this->assertSession()->responseNotContains('<title>' . $name . ' | Drupal</title>');

    // Set login_with_username to TRUE and try to login with just username.
    $email_registration_config->set('login_with_username', TRUE)->save();
    $this->drupalGet('user/login');
    $this->assertSession()->responseContains('Enter your email address or username.');
    $this->assertSession()->responseContains('Email address or username');
    $this->submitForm($login, 'Log in');
    // When login_with_username is true, a user can login with just their
    // username.
    $this->assertSession()->responseContains('<title>' . $name . ' | Drupal</title>');
    $this->drupalLogout();

    $user_config
      ->set('verify_mail', FALSE)
      ->save();
    $name = $this->randomMachineName();
    $pass = $this->randomString(10);
    $register = [
      'mail' => $name . '@example.com',
      'pass[pass1]' => $pass,
      'pass[pass2]' => $pass,
    ];
    $this->drupalGet('/user/register');
    $this->submitForm($register, 'Create new account');
    // User properly created, immediately logged in.
    $this->assertSession()->responseContains('Registration successful. You are now logged in.');

    // Test UsernameCleaner::makeUnique().
    $this->drupalLogout();
    $user_config
      ->set('verify_mail', FALSE)
      ->set('register', UserInterface::REGISTER_VISITORS)
      ->save();
    $name = $this->randomMachineName(32);
    $pass = $this->randomString(10);

    $this->createUser([], $name);
    $next_unique_name = \Drupal::service(UsernameCleaner::class)->makeUnique($name);

    $register = [
      'mail' => $name . '@example2.com',
      'pass[pass1]' => $pass,
      'pass[pass2]' => $pass,
    ];
    $this->drupalGet('/user/register');
    $this->submitForm($register, 'Create new account');
    $users = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['mail' => $register['mail']]);
    $account = $users ? reset($users) : NULL;
    $this->assertSame($next_unique_name, $account->getAccountName());
    $this->drupalLogout();

    // Check if custom username stays the same when user is edited.
    $user = $this->createUser();
    $name = $user->label();
    $this->drupalLogin($user);
    $this->drupalGet('/user/' . $user->id() . '/edit');
    $this->submitForm([], 'Save');
    $this->assertEquals($name, User::load($user->id())->label(), 'Username should not change after empty edit.');
    $this->drupalLogout();
    $this->drupalLogin($user);
    $this->assertSame($next_unique_name, $account->getAccountName());
  }

  /**
   * Test the "change own username" permission and user edit save.
   */
  public function testUsernamePermissions(): void {
    // Set login_with_username to TRUE for $this->>drupalLogin.
    $this->container->get('config.factory')
      ->getEditable('email_registration.settings')
      ->set('login_with_username', TRUE)->save();

    $user = $this->createUser(['change own username']);
    $this->drupalLogin($user);
    $this->drupalGet('user/' . $user->id() . '/edit');
    $this->assertSession()->fieldExists('edit-name');

    $this->drupalLogout();

    $user = $this->createUser();
    $username = $user->getAccountName();

    $this->drupalLogin($user);
    $this->drupalGet('user/' . $user->id() . '/edit');
    // Test that the field is set to type=value.
    $this->assertSession()->fieldNotExists('edit-name');
    $this->assertSession()->pageTextContains($username);
    // Make sure the email isn't changed on save.
    $this->submitForm([], 'Save');
    $this->assertSession()->pageTextContains($username);
  }

  /**
   * Tests the options to allow the username on registration.
   */
  public function testAllowUsernameRegistration(): void {

    $name = strtolower($this->randomMachineName());
    $pass = $this->randomString();

    // Login as admin user:
    $this->drupalLogin($this->adminUser);

    $this->drupalGet('/admin/people/create');
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $session->fieldExists('edit-mail');
    // Admin users should see the Username field:
    $session->fieldExists('edit-name');
    // The modified username description should also exist:
    $session->elementTextEquals('css', '#edit-name--description', "Leave empty to generate the username from the email address.Several special characters are allowed, including space, period (.), hyphen (-), apostrophe ('), underscore (_), and the @ sign.");
    $session->fieldExists('Password');
    $session->fieldExists('Confirm password');

    // Omit the username.
    $page->fillField('edit-mail', "$name@example.com");
    $page->fillField('Password', $pass);
    $page->fillField('Confirm password', $pass);
    $page->pressButton('Create new account');

    $session->pageTextContains("Created a new user account for $name. No email has been sent.");

    // Log out.
    $this->drupalLogout();
    $this->drupalGet('/user/login');

    // Check that the username is not present on the login form.
    $session->fieldNotExists('Username');

    $page->fillField('Email address', "$name@example.com");
    $page->fillField('Password', $pass);
    $page->pressButton('Log in');

    // Check that the user is logged in.
    $session->pageTextContains($name);

    \Drupal::configFactory()->getEditable('email_registration.settings')
      ->set('login_with_username', TRUE)
      ->save();

    // Log out.
    $this->drupalLogout();
    $this->drupalGet('/user/login');

    // Login with username:
    $page->fillField('Email address or username', $name);
    $page->fillField('Password', $pass);
    $page->pressButton('Log in');

    // Check that the user is logged in.
    $session->pageTextContains($name);

    // Log out.
    $this->drupalLogout();
    $this->drupalGet('/user/login');

    // Login with email.
    $page->fillField('Email address or username', "$name@example.com");
    $page->fillField('Password', $pass);
    $page->pressButton('Log in');

    // Check that the user is logged in.
    $session->pageTextContains($name);
  }

  /**
   * Tests the "email_registration_update_username" action.
   */
  public function testBatchAction(): void {
    // Rename both the "user" and "adminUser":
    $this->user->setUsername('testUser1');
    $this->user->setEmail('testA@mail.com');
    $this->user->save();
    $this->adminUser->setUsername('testUser2');
    $this->adminUser->setEmail('testB@mail.com');
    $this->adminUser->save();

    // Execute our action on the users:
    $updateUsernameAction = \Drupal::entityTypeManager()
      ->getStorage('action')
      ->load('email_registration_update_username');
    $updateUsernameAction->execute([$this->user, $this->adminUser]);

    // The active users username should be a stripped variant of their
    // email-address:
    $this->assertSame('testA', $this->user->getAccountName());
    $this->assertSame('testB', $this->adminUser->getAccountName());
  }

  /**
   * Tests the "email_registration_update_username" action.
   */
  public function testBatchActionAlreadyExistingName(): void {
    // Rename both the "user" and "adminUser":
    $this->user->setUsername('testUser1');
    $this->user->save();
    $this->adminUser->setUsername('testUser2');
    $this->adminUser->save();
    // Execute our action on the users:
    $updateUsernameAction = \Drupal::entityTypeManager()
      ->getStorage('action')
      ->load('email_registration_update_username');
    $updateUsernameAction->execute([$this->user, $this->adminUser]);
    // The active "user" username should be a stripped variant of their
    // email-address:
    $this->assertSame('user', $this->user->getAccountName());
    // Since there is already an 'admin' user through BrowserTestBase,
    // this user will be named 'admin_1':
    $this->assertSame('admin_1', $this->adminUser->getAccountName());
  }

  /**
   * Tests user editing own credentials won't change their username.
   *
   * Makes sure, the email_registration naming conventions won't magically
   * overwrite the username, when the user is edited.
   */
  public function testUserEditOwnCredentialsDoesNotChangeUsername(): void {
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();
    $user = $this->createUser(['change own username']);
    $this->drupalLogin($user);
    $this->drupalGet('user/' . $user->id() . '/edit');
    // First let's see if changing the name won't reset the username:
    $page->fillField('edit-name', 'Changed Username');
    $page->pressButton('edit-submit');
    $session->statusCodeEquals(200);
    $session->pageTextContains('The changes have been saved.');
    $session->elementTextEquals('css', 'h1', 'Changed Username');
    $session->elementAttributeContains('css', '#edit-name', 'value', 'Changed Username');
    // Now do the same with the email-address:
    $page->fillField('edit-current-pass', $user->passRaw);
    $page->fillField('edit-mail', 'myVeryNewMail@address.com');
    $page->pressButton('edit-submit');
    $session->statusCodeEquals(200);
    $session->pageTextContains('The changes have been saved.');
    $session->elementTextEquals('css', 'h1', 'Changed Username');
    $session->elementAttributeContains('css', '#edit-name', 'value', 'Changed Username');
  }

  /**
   * Tests admin editing user credentials won't change their username.
   *
   * Makes sure, the email_registration naming conventions won't magically
   * overwrite the username, when the user is edited.
   */
  public function testAdminEditUserCredentialsDoesNotChangeUsername(): void {
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('user/' . $this->user->id() . '/edit');
    // First let's see if changing the name won't reset the username:
    $page->fillField('edit-name', 'Changed Username');
    $page->pressButton('edit-submit');
    $session->statusCodeEquals(200);
    $session->pageTextContains('The changes have been saved.');
    $session->elementTextEquals('css', 'h1', 'Changed Username');
    $session->elementAttributeContains('css', '#edit-name', 'value', 'Changed Username');
    // Now do the same with the email-address:
    $page->fillField('edit-mail', 'myVeryNewMail@address.com');
    $page->pressButton('edit-submit');
    $session->statusCodeEquals(200);
    $session->pageTextContains('The changes have been saved.');
    $session->elementTextEquals('css', 'h1', 'Changed Username');
    $session->elementAttributeContains('css', '#edit-name', 'value', 'Changed Username');
  }

  /**
   * Test programmatically editing user credentials won't change their username.
   *
   * Makes sure, the email_registration naming conventions won't magically
   * overwrite the username, when the user is edited.
   */
  public function testProgrammaticallyEditingUserDoesNotChangeUsername(): void {
    // First let's see if changing the name won't reset the username:
    $this->user->setUsername('Changed Username')->save();
    $this->assertEquals('Changed Username', $this->user->getAccountName());
    // Now do the same with the email-address:
    $this->user->setEmail('myVeryNewMail@address.com')->save();
    $this->assertEquals('myVeryNewMail@address.com', $this->user->getEmail());
    $this->assertEquals('Changed Username', $this->user->getAccountName());
  }

  /**
   * Tests, that logging in won't magically change the users username.
   */
  public function testLoginDoesNotChangeUsername(): void {
    $user = $this->drupalCreateUser([], 'Initial Username', FALSE, ['mail' => 'completelyDifferent@mail.com']);
    $this->drupalLogin($user);
    $this->assertEquals('Initial Username', $user->getAccountName());
    $this->assertEquals('completelyDifferent@mail.com', $user->getEmail());
  }

  /**
   * Tests saving "login_with_username" through the account settings form.
   */
  public function testLoginWithUsernameSettingViaUi(): void {
    $session = $this->assertSession();
    $this->drupalLogin($this->adminUser);

    foreach ([TRUE, FALSE] as $enabled) {
      $this->drupalGet('/admin/config/people/accounts');
      $this->submitForm(['login_with_username' => $enabled], 'Save configuration');
      $session->pageTextContains('The configuration options have been saved.');
      $this->assertSame($enabled, $this->config('email_registration.settings')->get('login_with_username'));
      if ($enabled) {
        $session->checkboxChecked('login_with_username');
      }
      else {
        $session->checkboxNotChecked('login_with_username');
      }
    }
  }

}
