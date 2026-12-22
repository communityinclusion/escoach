<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration\Functional\Update;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the update path from a 2.0.0-rc site that was updated from 8.x-1.1.
 *
 * 8.x-1.1 does not support Drupal 10 or later, so a site must update the
 * module before updating core. The fixtures set up the resulting 2.0.0-rc
 * state directly; the 8.x-1.x updates are not run.
 *
 * On 2.0.0-rc, email_registration_update_9001() already ran, so
 * email_registration_update_9002() must remove the stale
 * "require_username_on_registration" setting. The test is inherited from
 * EmailRegistrationUpdateFrom814Test; only the fixtures differ.
 */
#[Group('email_registration')]
#[RunTestsInSeparateProcesses]
class EmailRegistrationUpdateFrom811Test extends EmailRegistrationUpdateFrom814Test {

  /**
   * {@inheritdoc}
   */
  protected function setDatabaseDumpFiles(): void {
    parent::setDatabaseDumpFiles();
    $this->databaseDumpFiles[] = __DIR__ . '/../../../fixtures/update/email_registration-2.0.0-rc-from-8.x-1.1.php';
  }

}
