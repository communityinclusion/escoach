<?php

declare(strict_types=1);

namespace Drupal\email_registration\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Element\Email;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\email_registration\LoginMessages;

/**
 * Login, password and settings form hooks for email_registration.
 */
class EmailRegistrationFormHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new EmailRegistrationFormHooks object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\email_registration\LoginMessages $loginMessages
   *   The login field setup and messages.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected LoginMessages $loginMessages,
  ) {}

  /**
   * Implements hook_form_FORM_ID_alter() for user_pass.
   */
  #[Hook('form_user_pass_alter')]
  public function formUserPassAlter(array &$form, FormStateInterface $form_state): void {
    if (!$this->loginMessages->loginWithUsername()) {
      $form['name']['#title'] = $this->t('Email address');
      // Only convert textfields to email fields. This field is a hidden value
      // when you are already logged in.
      if ($form['name']['#type'] === 'textfield') {
        // Allow client side validation of input format.
        $form['name']['#type'] = 'email';
        $form['name']['#maxlength'] = Email::EMAIL_MAX_LENGTH;
      }
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter() for user_login_form.
   */
  #[Hook('form_user_login_form_alter')]
  public function formUserLoginFormAlter(array &$form, FormStateInterface $form_state): void {
    $this->loginMessages->alterNameElement($form['name'], $form['pass'], $form);
    // Runs after core's validators to replace their error messages.
    $form['#validate'][] = static::class . ':validateUserLoginForm';
  }

  /**
   * Form validation handler for the user login form.
   *
   * Core's error messages refer to the username, so we need to
   * replace them with messages that refer to the email address.
   *
   * @see \Drupal\user\Form\UserLoginForm::validateAuthentication()
   * @see \Drupal\user\Form\UserLoginForm::validateFinal()
   */
  public function validateUserLoginForm(array &$form, FormStateInterface $form_state): void {
    $this->loginMessages->replaceCoreErrors($form_state);
  }

  /**
   * Implements hook_form_FORM_ID_alter() for user_admin_settings.
   */
  #[Hook('form_user_admin_settings_alter')]
  public function formUserAdminSettingsAlter(array &$form, FormStateInterface $form_state): void {
    $form['email_registration'] = [
      '#type' => 'details',
      '#title' => $this->t('Email Registration'),
      '#open' => TRUE,
    ];
    $form['email_registration']['login_with_username'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Allow log in with email address or username.'),
      '#description' => $this->t('Allow users to log in with either their email address or their username.'),
      '#config_target' => 'email_registration.settings:login_with_username',
    ];
  }

}
