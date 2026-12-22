<?php

declare(strict_types=1);

namespace Drupal\email_registration_name_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;
use Drupal\email_registration\UsernameCleaner;
use Drupal\user\UserInterface;

/**
 * Hook implementations for email_registration_name_test.
 */
class EmailRegistrationNameTestHooks {

  public function __construct(
    protected StateInterface $state,
    protected UsernameCleaner $usernameCleaner,
  ) {}

  /**
   * Implements hook_email_registration_name().
   */
  #[Hook('email_registration_name')]
  public function emailRegistrationName(UserInterface $account): ?string {
    $this->recordId('name', $account);
    if ($this->state->get('email_registration_name_test.hook', 'name') !== 'name') {
      return NULL;
    }

    return $this->usernameCleaner->makeUnique($this->uuidName('u', $account), (int) $account->id());
  }

  /**
   * Implements hook_email_registration_name_alter().
   */
  #[Hook('email_registration_name_alter')]
  public function emailRegistrationNameAlter(string &$newAccountName, UserInterface $account): void {
    $this->recordId('name_alter', $account);
    // Same guard as the hook_email_registration_name_alter() API example.
    $accountName = $account->getAccountName();
    if (!empty($accountName) && !str_starts_with($accountName, 'email_registration_')) {
      return;
    }
    switch ($this->state->get('email_registration_name_test.hook', 'name')) {
      case 'alter':
        $newAccountName = $this->uuidName('u', $account);
        break;

      case 'platform':
        $newAccountName = $this->uuidName($account->get('field_platform')->value ?? '', $account);
        break;
    }
  }

  /**
   * Builds a username from a prefix and the start of the account UUID.
   *
   * @param string $prefix
   *   The username prefix.
   * @param \Drupal\user\UserInterface $account
   *   The account to build the username for.
   *
   * @return string
   *   The cleaned up username.
   */
  protected function uuidName(string $prefix, UserInterface $account): string {
    return $this->usernameCleaner->cleanup($prefix . '-' . substr($account->uuid(), 0, 8));
  }

  /**
   * Records the account ID and new state seen by a hook implementation.
   *
   * @param string $hook
   *   The hook name, without the "email_registration_" prefix.
   * @param \Drupal\user\UserInterface $account
   *   The account passed to the hook.
   */
  protected function recordId(string $hook, UserInterface $account): void {
    $this->state->set('email_registration_name_test.seen.' . $hook, [
      'id' => $account->id(),
      'is_new' => $account->isNew(),
    ]);
  }

}
