<?php

declare(strict_types=1);

namespace Drupal\email_registration;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element\Email;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Login field setup and login messages for login with an email address.
 *
 * Core and Commerce messages refer to the username. This service replaces them
 * with messages that refer to the email address, and to the username as well
 * when the "login_with_username" setting is enabled. Ensures consistent
 * wording across the login form, the Commerce checkout pane, and HTTP login.
 */
class LoginMessages {

  use StringTranslationTrait;

  /**
   * Core and Commerce error messages for unknown accounts and wrong passwords.
   *
   * @see \Drupal\user\Form\UserLoginForm::validateFinal()
   * @see \Drupal\commerce_checkout\Plugin\Commerce\CheckoutPane\Login::validatePaneForm()
   */
  protected const CORE_UNRECOGNIZED_MESSAGES = [
    'Unrecognized username or password. <a href=":password">Forgot your password?</a>' => ':password',
    'Unrecognized username or password. <a href=":url">Have you forgotten your password?</a>' => ':url',
  ];

  /**
   * The core and Commerce error message for blocked accounts.
   *
   * @see \Drupal\user\Form\UserLoginForm::validateAuthentication()
   */
  protected const CORE_BLOCKED_MESSAGE = 'The username %name has not been activated or is blocked.';

  /**
   * The message core HTTP login uses for unknown accounts and wrong passwords.
   *
   * @see \Drupal\user\Controller\UserAuthenticationController::login()
   */
  public const CORE_UNRECOGNIZED_HTTP_MESSAGE = 'Unrecognized username or password.';

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Returns whether users can log in with their username.
   */
  public function loginWithUsername(): bool {
    return (bool) $this->configFactory->get('email_registration.settings')->get('login_with_username');
  }

  /**
   * Sets up the name and password fields of a login form.
   *
   * @param array $name
   *   The name form element.
   * @param array $pass
   *   The password form element.
   * @param array $form
   *   The complete form, for the cache tag.
   */
  public function alterNameElement(array &$name, array &$pass, array &$form): void {
    $login_with_username = $this->loginWithUsername();
    $name['#title'] = $login_with_username ? $this->t('Email address or username') : $this->t('Email address');
    $name['#description'] = $login_with_username ? $this->t('Enter your email address or username.') : $this->t('Enter your email address.');
    // An email field allows client side validation of the input format.
    $name['#type'] = $login_with_username ? 'textfield' : 'email';
    $name['#maxlength'] = Email::EMAIL_MAX_LENGTH;
    $pass['#description'] = $this->t('Enter the password that accompanies your email address.');
    // Make sure the form cache is invalidated when the setting changes.
    $form['#cache']['tags'][] = 'config:email_registration.settings';
  }

  /**
   * Returns the message for an unknown account or a wrong password.
   *
   * @param string $password_url
   *   The URL of the password reset page.
   */
  public function unrecognized(string $password_url): TranslatableMarkup {
    return $this->loginWithUsername()
      ? $this->t('Unrecognized email address, username, or password. <a href=":password">Forgot your password?</a>', [':password' => $password_url])
      : $this->t('Unrecognized email address or password. <a href=":password">Forgot your password?</a>', [':password' => $password_url]);
  }

  /**
   * Returns the message for a blocked account.
   *
   * @param string $name
   *   The email address or username the user entered.
   */
  public function blocked(string $name): TranslatableMarkup {
    return $this->loginWithUsername()
      ? $this->t('The account %name has not been activated or is blocked.', ['%name' => $name])
      : $this->t('The account with email address %name has not been activated or is blocked.', ['%name' => $name]);
  }

  /**
   * Returns the HTTP login message for an unknown account or a wrong password.
   *
   * Untranslated, like core's HTTP login messages.
   */
  public function unrecognizedHttp(): string {
    return $this->loginWithUsername()
      ? 'Unrecognized email address, username, or password.'
      : 'Unrecognized email address or password.';
  }

  /**
   * Replaces core and Commerce login error messages.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param string|null $password_url
   *   The URL of the password reset page, or NULL to keep the URL of the
   *   replaced message.
   *
   * @return bool
   *   TRUE if any message was replaced.
   */
  public function replaceCoreErrors(FormStateInterface $form_state, ?string $password_url = NULL): bool {
    $errors = $form_state->getErrors();
    $replaced = FALSE;
    foreach ($errors as $element_name => $error) {
      if (!$error instanceof TranslatableMarkup) {
        continue;
      }
      $source = $error->getUntranslatedString();
      $arguments = $error->getArguments();
      if (isset(static::CORE_UNRECOGNIZED_MESSAGES[$source])) {
        $url_argument = static::CORE_UNRECOGNIZED_MESSAGES[$source];
        $errors[$element_name] = $this->unrecognized($password_url ?? (string) ($arguments[$url_argument] ?? ''));
        $replaced = TRUE;
      }
      elseif ($source === static::CORE_BLOCKED_MESSAGE) {
        $errors[$element_name] = $this->blocked((string) ($arguments['%name'] ?? ''));
        $replaced = TRUE;
      }
    }

    if ($replaced) {
      // Form state keeps the first error set on an element, so clear the
      // errors and set them again with the replaced messages.
      $form_state->clearErrors();
      foreach ($errors as $element_name => $message) {
        $form_state->setErrorByName($element_name, $message);
      }
    }
    return $replaced;
  }

}
