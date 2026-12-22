<?php

declare(strict_types=1);

namespace Drupal\email_registration_test\Hook;

use Drupal\Core\Database\Query\AlterableInterface;
use Drupal\Core\Database\Query\SelectInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for email_registration_test.
 */
class EmailRegistrationTestHooks {

  /**
   * Implements hook_query_TAG_alter() for the 'user_access' tag.
   *
   * Denies query access to all user entities. Some modules, such as Group,
   * restrict query access to user entities, for example to stop anonymous
   * users from seeing other users.
   */
  #[Hook('query_user_access_alter')]
  public function queryUserAccessAlter(AlterableInterface $query): void {
    if ($query instanceof SelectInterface) {
      $query->alwaysFalse();
    }
  }

}
