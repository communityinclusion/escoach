<?php

/**
 * @file
 * Post update functions for the Email Registration Username module.
 */

declare(strict_types=1);

use Drupal\Core\Utility\UpdateException;
use Drupal\email_registration_username\Plugin\Validation\Constraint\CustomDisplayNameRequiredConstraint;

/**
 * Add a langcode to the email_registration_username.settings config.
 *
 * Config with a translatable value requires a langcode.
 */
function email_registration_username_post_update_add_langcode(): void {
  $config = \Drupal::configFactory()->getEditable('email_registration_username.settings');
  if (!$config->isNew() && $config->get('langcode') === NULL) {
    $config->set('langcode', \Drupal::languageManager()->getDefaultLanguage()->getId())
      ->save();
  }
}

/**
 * Fix settings that would be rejected by strict config validation.
 *
 * The module's settings are now fully validatable: both keys are required and
 * cannot be NULL, and the "custom" mode requires a custom display name.
 *
 * An invalid mode falls back to the "email_registration" mode, which is what
 * the display name override applied to an unknown mode. An empty custom
 * display name is replaced with the default, so the "custom" mode keeps
 * hiding the display name instead of showing the email address prefix.
 */
function email_registration_username_post_update_fix_invalid_settings(): void {
  $config = \Drupal::configFactory()->getEditable('email_registration_username.settings');
  if ($config->isNew()) {
    return;
  }
  $custom = $config->get('username_display_custom');
  // Set both keys, so a missing key is reported as NULL at its own path.
  $config->set('username_display_custom', is_scalar($custom) ? (string) $custom : '')
    ->set('username_display_override_mode', $config->get('username_display_override_mode'));

  // Validate against the config schema, which defines the allowed modes and
  // the custom display name requirement.
  $validate = fn () => \Drupal::service('config.typed')
    ->createFromNameAndData($config->getName(), $config->getRawData())
    ->validate();
  foreach ($validate() as $violation) {
    if ($violation->getPropertyPath() === 'username_display_override_mode') {
      $config->set('username_display_override_mode', 'email_registration');
    }
    elseif ($violation->getConstraint() instanceof CustomDisplayNameRequiredConstraint) {
      $config->set('username_display_custom', '*******');
    }
  }

  $remaining = [];
  foreach ($validate() as $violation) {
    $remaining[] = $violation->getPropertyPath() . ': ' . $violation->getMessage();
  }
  if ($remaining) {
    throw new UpdateException(sprintf(
      'The %s config is invalid. Fix it and run the updates again: %s',
      $config->getName(),
      implode(' ', $remaining),
    ));
  }
  $config->save();
}
