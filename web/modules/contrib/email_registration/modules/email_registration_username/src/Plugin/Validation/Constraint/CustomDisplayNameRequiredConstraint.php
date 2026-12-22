<?php

declare(strict_types=1);

namespace Drupal\email_registration_username\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Requires a custom display name when the override mode is 'custom'.
 */
#[Constraint(
  id: 'EmailRegistrationUsernameCustomDisplayNameRequired',
  label: new TranslatableMarkup('Custom display name required in custom mode', [], ['context' => 'Validation']),
)]
class CustomDisplayNameRequiredConstraint extends SymfonyConstraint {

  public function __construct(
    public string $message = 'A custom display name is required when the display name override mode is "custom".',
    ?array $groups = NULL,
    mixed $payload = NULL,
  ) {
    parent::__construct(groups: $groups, payload: $payload);
  }

}
