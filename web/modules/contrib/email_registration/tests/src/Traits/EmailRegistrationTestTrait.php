<?php

namespace Drupal\Tests\email_registration\Traits;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Session\AccountInterface;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;

/**
 * A helper trait for the email_registration module.
 */
trait EmailRegistrationTestTrait {

  /**
   * Overwrites the default "drupalLogin" implementation.
   */
  protected function drupalLogin(AccountInterface $account): void {
    if ($this->loggedInUser) {
      $this->drupalLogout();
    }

    $this->drupalGet('user/login');
    $this->submitForm([
      'mail' => $account->getEmail(),
      // drupalCreateUser() sets the dynamic passRaw property.
      // @phpstan-ignore property.notFound
      'pass' => $account->passRaw,
    ], 'Log in');

    $this->assertLoggedIn($account);
  }

  /**
   * Asserts that a particular user is logged in.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account to check for being logged in.
   */
  protected function assertLoggedIn(AccountInterface $account): void {
    // drupalUserIsLoggedIn() reads the dynamic sessionId property.
    // @phpstan-ignore property.notFound
    $account->sessionId = $this->getSession()->getCookie(\Drupal::service('session_configuration')->getOptions(\Drupal::request())['name']);
    $this->assertTrue($this->drupalUserIsLoggedIn($account), new FormattableMarkup('User %name successfully logged in.', ['%name' => $account->getAccountName()]));

    assert($account instanceof UserInterface);
    $this->loggedInUser = $account;
    $this->container->get('current_user')->setAccount($account);
  }

  /**
   * Asserts that the account settings form saves as uid 1.
   *
   * The form validates the whole email_registration.settings config object,
   * so a stale key would block saving.
   *
   * @param array<string, mixed> $edit
   *   The form values to submit. If login_with_username is included, the
   *   saved config value is checked too.
   */
  protected function assertAccountSettingsFormSaves(array $edit = ['login_with_username' => TRUE]): void {
    $account = User::load(1);
    $this->assertNotNull($account);
    // @phpstan-ignore property.notFound
    $account->passRaw = $this->rootUser->passRaw;
    $this->drupalLogin($account);
    $this->drupalGet('/admin/config/people/accounts');
    $this->submitForm($edit, 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');
    if (array_key_exists('login_with_username', $edit)) {
      $config = $this->config('email_registration.settings');
      $this->assertSame((bool) $edit['login_with_username'], $config->get('login_with_username'));
    }
  }

}
