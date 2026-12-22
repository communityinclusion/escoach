<?php

declare(strict_types=1);

namespace Drupal\email_registration_username\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the EmailRegistrationUsernameCustomDisplayNameRequired constraint.
 */
final class CustomDisplayNameRequiredConstraintValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    assert($constraint instanceof CustomDisplayNameRequiredConstraint);

    // The constraint is on the settings mapping, so $value holds all keys.
    // ValidKeys reports missing or unknown keys, and Choice reports an
    // invalid mode.
    if (!is_array($value) || ($value['username_display_override_mode'] ?? NULL) !== 'custom') {
      return;
    }
    $custom = $value['username_display_custom'] ?? NULL;
    // The settings form trims the value before validation. Trim here too, so
    // whitespace-only values from other sources (e.g. config import) fail.
    if (trim(is_scalar($custom) ? (string) $custom : '') === '') {
      $this->context->buildViolation($constraint->message)
        ->atPath('username_display_custom')
        ->addViolation();
    }
  }

}
