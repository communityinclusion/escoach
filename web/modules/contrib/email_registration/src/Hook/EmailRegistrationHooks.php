<?php

namespace Drupal\email_registration\Hook;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\email_registration\UsernameCleaner;
use Drupal\user\UserInterface;

/**
 * Username generation hook implementations for email_registration.
 */
class EmailRegistrationHooks {

  /**
   * Constructs a new EmailRegistrationHooks object.
   *
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\email_registration\UsernameCleaner $usernameCleaner
   *   The username cleaner service.
   */
  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected UsernameCleaner $usernameCleaner,
  ) {}

  /**
   * Implements hook_ENTITY_TYPE_presave() for user entities.
   */
  #[Hook('user_presave')]
  public function userPresave(UserInterface $account): void {
    // Never rename the anonymous user. The anonymous account must keep an
    // empty name so that getDisplayName() falls back to the
    // user.settings:anonymous label. Without this, any save of user 0 (for
    // example by a module that bulk re-saves entities) would rename it to
    // "user" via UsernameCleaner::cleanup().
    if ($account->isAnonymous()) {
      return;
    }

    $newAccountName = $accountName = $account->getAccountName();
    // Other modules (including this one) might want to alter the username:
    $this->moduleHandler->alter('email_registration_name', $newAccountName, $account);
    // Only set the new name if it was altered:
    if ($accountName !== $newAccountName) {
      // Ensure it is unique. An alter implementation may set NULL, which never
      // matches an existing account, so keep it as is.
      if ($newAccountName !== NULL) {
        $newAccountName = $this->usernameCleaner->makeUnique($newAccountName, (int) $account->id());
      }
      $account->setUsername($newAccountName);
    }

    // @deprecated START:
    // @todo Remove in 3.x.
    // Don't create a new username if one is already set.
    if (empty($accountName) || str_starts_with($accountName, 'email_registration_')) {
      // Other modules may implement
      // hook_email_registration_name($account) to generate a username
      // (return a string to be used as the username, NULL to have
      // email_registration generate it).
      $names = $this->moduleHandler->invokeAll('email_registration_name', [$account]);
      // Remove any empty entries.
      $names = array_filter($names);

      if ($names !== []) {
        // One would expect a single implementation of the hook, but if there
        // are multiples out there use the last one.
        // If validation is required, the modules need to implement it
        // themselves.
        $newAccountName = array_pop($names);
        $account->setUsername($newAccountName);
        @trigger_error('"hook_email_registration_name()" is deprecated in email_registration:2.0.0 and is removed from email_registration:3.0.0. Use hook_email_registration_name_alter instead. See https://www.drupal.org/project/email_registration/issues/3396028', E_USER_DEPRECATED);
      }
    }
    // @deprecated END.
  }

  /**
   * Implements hook_email_registration_name_alter().
   */
  #[Hook('email_registration_name_alter')]
  public function emailRegistrationNameAlter(string &$newAccountName, UserInterface $account): void {
    if (empty($newAccountName) || str_starts_with($newAccountName, 'email_registration_')) {
      // Strip and clean the mail and use it as the new username:
      if ($mail = $account->getEmail()) {
        $newAccountName = $this->usernameCleaner->mailToUsername($mail);
      }
    }
  }

}
