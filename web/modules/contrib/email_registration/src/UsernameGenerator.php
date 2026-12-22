<?php

declare(strict_types=1);

namespace Drupal\email_registration;

use Drupal\Component\Uuid\UuidInterface;

/**
 * The Username Generator service.
 */
final class UsernameGenerator {

  public function __construct(
    protected UuidInterface $uuid,
    protected UsernameCleaner $usernameCleaner,
  ) {}

  /**
   * Generates a random suffixed username.
   *
   * @return string
   *   The generated username.
   */
  public function generateRandomUsername(): string {
    return $this->usernameCleaner->truncate('email_registration_' . $this->uuid->generate());
  }

}
