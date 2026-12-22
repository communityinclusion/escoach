<?php

namespace Drupal\email_registration_username\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\email_registration\Plugin\Action\UpdateUsernameAction;
use Drupal\email_registration\UsernameCleaner;
use Drupal\email_registration_username\Plugin\Action\UpdateUsernameWithMailAction;
use Drupal\user\UserInterface;

/**
 * Hook implementations for email_registration_username.
 */
class EmailRegistrationUsernameHooks {

  use StringTranslationTrait;

  public function __construct(
    protected UsernameCleaner $usernameCleaner,
  ) {}

  /**
   * Implements hook_email_registration_name_alter().
   */
  #[Hook('email_registration_name_alter')]
  public function emailRegistrationNameAlter(string &$newAccountName, UserInterface $account): void {
    // Reset to the original account name, as we never want to use the
    // pregenerated name from email_registration:
    $accountName = $account->getAccountName();

    if (empty($accountName) || str_starts_with($accountName, 'email_registration_')) {
      // For new accounts:
      // If the user is new, or starts with 'email_registration_', simply set
      // the user mail as the user name and return early:
      $newAccountName = $this->usernameCleaner->truncate($account->getEmail());
    }
    else {
      // If the user isn't new, but the mail got modified, sync both mail and
      // username again:
      $currentMail = $account->getEmail();
      if (!$account->isNew() && $currentMail !== $account->getOriginal()->getEmail()) {
        // If the old mail address was already synced with the account name:
        $originalMail = $account->getOriginal()->getEmail();
        if ($originalMail !== NULL && $this->usernameCleaner->truncate($originalMail) === $account->getOriginal()->getAccountName()) {
          // Re-sync the changed mail address with the account name:
          $newAccountName = $this->usernameCleaner->truncate($currentMail);
        }
      }
    }
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for user_form.
   */
  #[Hook('form_user_form_alter')]
  public function formUserFormAlter(array &$form, FormStateInterface $form_state): void {
    if (isset($form['account']['mail'])) {
      $form['account']['mail']['#description'] = $this->t('The email address is used as the username and may be publicly visible.');
    }
  }

  /**
   * Implements hook_action_info_alter().
   */
  #[Hook('action_info_alter')]
  public function actionInfoAlter(&$definitions): void {
    // Overwrite "UpdateUsernameAction" with "UpdateUsernameWithMailAction":
    foreach ($definitions as &$definition) {
      if ($definition['id'] === 'email_registration_update_username' && $definition['class'] == UpdateUsernameAction::class) {
        $definition['class'] = UpdateUsernameWithMailAction::class;
      }
    }
  }

}
