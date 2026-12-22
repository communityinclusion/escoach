<?php

declare(strict_types=1);

namespace Drupal\email_registration;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Password\PasswordInterface;
use Drupal\user\UserAuthentication as CoreUserAuthentication;
use Drupal\user\UserInterface;

/**
 * Looks up accounts by email address, and optionally by username.
 *
 * Core looks up accounts by username only. This service looks up accounts by
 * email address. If the "login_with_username" setting is enabled, when no
 * account has the email address, fall back to username lookup.
 */
class UserAuthentication extends CoreUserAuthentication {

  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    PasswordInterface $password_checker,
    protected LoginMessages $loginMessages,
  ) {
    parent::__construct($entity_type_manager, $password_checker);
  }

  /**
   * {@inheritdoc}
   */
  public function lookupAccount($identifier): UserInterface|false {
    if (!is_string($identifier)) {
      return FALSE;
    }
    // Remove surrounding whitespace, such as a space added by mobile keyboard
    // autocomplete.
    $identifier = trim($identifier);
    if ($identifier === '') {
      return FALSE;
    }

    // loadByProperties() skips query access checks. Login runs as the
    // anonymous user, so a module that restricts query access to user
    // entities, such as Group, must not cause the lookup to fail.
    $storage = $this->entityTypeManager->getStorage('user');

    // Look up by email address first. If one user's username equals another
    // user's email address, the email address match wins.
    $accounts = $storage->loadByProperties(['mail' => $identifier]);
    if ($account = reset($accounts)) {
      return $account;
    }

    if ($this->loginMessages->loginWithUsername()) {
      $accounts = $storage->loadByProperties(['name' => $identifier]);
      if ($account = reset($accounts)) {
        return $account;
      }
    }

    return FALSE;
  }

}
