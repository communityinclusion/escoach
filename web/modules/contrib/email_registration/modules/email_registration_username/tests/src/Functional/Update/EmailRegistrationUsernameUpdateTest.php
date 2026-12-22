<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration_username\Functional\Update;

use Drupal\FunctionalTests\Update\UpdatePathTestBase;
use Drupal\Tests\email_registration\Traits\EmailRegistrationTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Tests the email_registration_username update path from a 2.0.0-rc.
 */
#[Group('email_registration_username')]
#[RunTestsInSeparateProcesses]
class EmailRegistrationUsernameUpdateTest extends UpdatePathTestBase {
  use EmailRegistrationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setDatabaseDumpFiles(): void {
    $base_fixtures = __DIR__ . '/../../../../../../tests/fixtures/update';
    $this->databaseDumpFiles = [
      DRUPAL_ROOT . '/core/modules/system/tests/fixtures/update/drupal-11.3.0.bare.standard.php.gz',
      $base_fixtures . '/email_registration-8.x-1.1.php',
      $base_fixtures . '/email_registration-8.x-1.4.php',
      $base_fixtures . '/email_registration-2.0.0-rc-from-8.x-1.1.php',
      __DIR__ . '/../../../fixtures/update/email_registration_username-2.0.0-rc.php',
    ];
  }

  /**
   * Tests that the post updates make the settings valid.
   *
   * @param mixed $mode
   *   The stored username_display_override_mode.
   * @param mixed $custom
   *   The stored username_display_custom.
   * @param string $expected_mode
   *   The expected username_display_override_mode after the updates.
   * @param string $expected_custom
   *   The expected username_display_custom after the updates.
   */
  #[TestWith(['disabled', '*******', 'disabled', '*******'])]
  #[TestWith(['custom', 'OBFUSCATED', 'custom', 'OBFUSCATED'])]
  #[TestWith(['custom', '', 'custom', '*******'])]
  #[TestWith(['custom', '   ', 'custom', '*******'])]
  #[TestWith(['custom', 123, 'custom', '123'])]
  #[TestWith([NULL, '*******', 'email_registration', '*******'])]
  #[TestWith(['unknown', '*******', 'email_registration', '*******'])]
  #[TestWith(['disabled', NULL, 'disabled', ''])]
  public function testFixInvalidSettings(
    mixed $mode,
    mixed $custom,
    string $expected_mode,
    string $expected_custom,
  ): void {
    // Save as trusted data, so the values are stored without casting.
    $this->config('email_registration_username.settings')
      ->setData([
        'username_display_override_mode' => $mode,
        'username_display_custom' => $custom,
      ])
      ->save(TRUE);

    // runUpdates() asserts that all config matches its schema afterwards.
    $this->runUpdates();

    $config = $this->config('email_registration_username.settings');
    $this->assertSame($expected_mode, $config->get('username_display_override_mode'));
    $this->assertSame($expected_custom, $config->get('username_display_custom'));
    $this->assertSame('en', $config->get('langcode'));

    // The account settings form validates the whole config object, so it
    // only saves if the settings are valid. The login_with_username checkbox
    // is disabled when this module is enabled, so submit the form unchanged.
    $this->assertAccountSettingsFormSaves([]);
  }

  /**
   * Tests that the post update fails on settings it cannot fix.
   */
  public function testFixInvalidSettingsFails(): void {
    // Save as trusted data, so the invalid values are stored. The update can
    // fix the mode, but not the unknown key.
    $this->config('email_registration_username.settings')
      ->setData([
        'username_display_override_mode' => 'unknown',
        'username_display_custom' => '*******',
        'unknown_key' => TRUE,
      ])
      ->save(TRUE);

    $this->checkFailedUpdates = FALSE;
    $this->runUpdates();
    $this->assertSession()->pageTextContains(
      'The email_registration_username.settings config is invalid. Fix it and run the updates again: ' .
      "unknown_key: 'unknown_key' is not a supported key."
    );

    // The partly fixed config is not saved.
    $this->resetAll();
    $config = $this->config('email_registration_username.settings');
    $this->assertSame('unknown', $config->get('username_display_override_mode'));
  }

}
