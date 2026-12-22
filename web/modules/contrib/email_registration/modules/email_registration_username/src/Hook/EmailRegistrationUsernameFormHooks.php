<?php

declare(strict_types=1);

namespace Drupal\email_registration_username\Hook;

use Drupal\Core\Form\ConfigTarget;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\OrderAfter;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Settings form hook implementations for email_registration_username.
 */
class EmailRegistrationUsernameFormHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new EmailRegistrationUsernameFormHooks object.
   *
   * @param \Drupal\Core\Render\RendererInterface $renderer
   *   The renderer.
   */
  public function __construct(
    protected RendererInterface $renderer,
  ) {}

  /**
   * Implements hook_form_FORM_ID_alter() for user_admin_settings.
   */
  #[Hook('form_user_admin_settings_alter', order: new OrderAfter(modules: ['email_registration']))]
  public function formUserAdminSettingsAlter(array &$form, FormStateInterface $form_state): void {
    // Disable the 'login_with_username' config, as it doesn't make sense with
    // this module enabled:
    if (isset($form['email_registration']['login_with_username'])) {
      $form['email_registration']['login_with_username']['#disabled'] = TRUE;
      $form['email_registration']['login_with_username']['#description'] .= $this->t('<br><strong>Disabled through "Email Registration Username"</strong>.');
    }

    $token_tree = [
      '#theme' => 'token_tree_link',
      '#token_types' => ['user'],
    ];
    $form['email_registration']['username_display_override_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Override user display name'),
      '#description' => $this->t("Allows dynamic overriding of the user display name (using <em>hook_user_format_name_alter()</em>).<br>Note, that if a user has the 'view user email addresses' permission, no override will apply for that user."),
      '#options' => [
        'disabled' => $this->t("Disabled - Shows the username (=email) (Note: Higher risk of information disclosure)"),
        'email_registration' => $this->t("Email registration default - Replace the name with the part of the email address before the '@'"),
        'custom' => $this->t("Custom - Replace the name with a custom value (allows tokens)"),
      ],
      '#config_target' => 'email_registration_username.settings:username_display_override_mode',
    ];
    $rendered_token_tree = $this->renderer->render($token_tree);
    $form['email_registration']['username_display_custom'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom display username'),
      '#description' => $this->t('Enter text to replace a users display name with static text (e.g. "****") or tokens. @browse_tokens_link', [
        '@browse_tokens_link' => $rendered_token_tree,
      ]),
      '#states' => [
        'visible' => [
          ':input[name="username_display_override_mode"]' => ['value' => 'custom'],
        ],
        'required' => [
          ':input[name="username_display_override_mode"]' => ['value' => 'custom'],
        ],
      ],
      '#config_target' => new ConfigTarget(
        'email_registration_username.settings',
        'username_display_custom',
        toConfig: static::class . '::trimValue',
      ),
    ];
  }

  /**
   * Trims the custom display name before it is saved to config.
   *
   * @param string|null $value
   *   The submitted value.
   *
   * @return string
   *   The trimmed value.
   */
  public static function trimValue(?string $value): string {
    return trim((string) $value);
  }

}
