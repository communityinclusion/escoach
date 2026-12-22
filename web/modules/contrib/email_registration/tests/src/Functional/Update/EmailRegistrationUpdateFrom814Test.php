<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration\Functional\Update;

use Drupal\FunctionalTests\Update\UpdatePathTestBase;
use Drupal\Tests\email_registration\Traits\EmailRegistrationTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the update path from email_registration 8.x-1.4.
 */
#[Group('email_registration')]
#[RunTestsInSeparateProcesses]
class EmailRegistrationUpdateFrom814Test extends UpdatePathTestBase {
  use EmailRegistrationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setDatabaseDumpFiles(): void {
    $this->databaseDumpFiles = [
      DRUPAL_ROOT . '/core/modules/system/tests/fixtures/update/drupal-11.3.0.bare.standard.php.gz',
      __DIR__ . '/../../../fixtures/update/email_registration-8.x-1.1.php',
      __DIR__ . '/../../../fixtures/update/email_registration-8.x-1.4.php',
    ];
  }

  /**
   * Tests that updates remove "require_username_on_registration".
   */
  public function testRemoveRequireUsernameOnRegistration(): void {
    $raw_data = $this->config('email_registration.settings')->getRawData();
    $this->assertArrayHasKey('require_username_on_registration', $raw_data);

    $this->runUpdates();

    $config = $this->config('email_registration.settings');
    $this->assertArrayNotHasKey('require_username_on_registration', $config->getRawData());
    $this->assertFalse($config->get('login_with_username'));

    $this->assertAccountSettingsFormSaves();
  }

}
