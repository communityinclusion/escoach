<?php

namespace Drupal\email_registration\Hook;

use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\email_registration\UsernameGenerator;

/**
 * User entity form hook implementations for email_registration.
 */
class EmailRegistrationUserFormHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new EmailRegistrationUserFormHooks object.
   *
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\email_registration\UsernameGenerator $usernameGenerator
   *   The username generator.
   */
  public function __construct(
    protected AccountInterface $currentUser,
    protected UsernameGenerator $usernameGenerator,
  ) {}

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for user_form.
   */
  #[Hook('form_user_form_alter')]
  public function formUserFormAlter(array &$form, FormStateInterface $form_state): void {
    if (isset($form['account']['name']) && isset($form['account']['mail'])) {
      // Make the mail field always required with this module:
      $form['account']['mail']['#required'] = TRUE;

      $form_object = $form_state->getFormObject();
      assert($form_object instanceof EntityFormInterface);
      /** @var \Drupal\user\UserInterface $user */
      $user = $form_object->getEntity();

      // See if the current user has the name edit permissions:
      $hasUsernameEditPermissions = ($this->currentUser->hasPermission('change own username') && $this->currentUser->id() === $user->id()) || $this->currentUser->hasPermission('administer users');
      // Disallow users to edit a username if they don't have the right
      // permissions:
      if (!$hasUsernameEditPermissions) {
        // Disable the username field:
        $form['account']['name']['#type'] = 'value';
      }

      // If the user is new, we can be sure, we are on the user create page:
      if ($user->isNew()) {
        // Modify the form validation, so we are able to leave the name value
        // empty:
        array_unshift($form['#validate'], static::class . ':validateUserFormName');
        $form['account']['name']['#required'] = FALSE;

        // If the user has the permissions to edit the username field, let them
        // know, what to expect:
        if ($hasUsernameEditPermissions) {
          $form['account']['name']['#description'] = $this->t('Leave empty to generate the username from the email address.<br>') . $form['account']['name']['#description'];
        }
      }
    }
  }

  /**
   * Validation callback for the user form.
   *
   * Sets a temporary username if the username is empty because core forbids
   * an empty username. The user presave hook replaces the username.
   *
   * @param array $form
   *   The form structure.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @see \Drupal\email_registration\Hook\EmailRegistrationHooks::userPresave()
   */
  public function validateUserFormName(array &$form, FormStateInterface $form_state): void {
    if (empty($form_state->getValue('name'))) {
      $form_state->setValue('name', $this->usernameGenerator->generateRandomUsername());
    }
  }

}
