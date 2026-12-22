<?php

namespace Drupal\Tests\token_custom\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Tests that custom tokens are exposed to Views.
 *
 * @group token_custom
 */
class TokenCustomViewsDataTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'token',
    'token_custom',
    'field',
    'filter',
    'text',
    'views',
  ];

  /**
   * Tests that the token_custom entity type provides Views data.
   */
  public function testViewsData(): void {
    $this->installEntitySchema('token_custom');
    $this->installEntitySchema('token_custom_type');

    $dataTable = 'token_custom_field_data';
    $data = \Drupal::service('views.views_data')->get($dataTable);
    $this->assertNotEmpty($data, 'Views data is available for the token_custom data table.');
    $this->assertArrayHasKey('name', $data);
    $this->assertArrayHasKey('machine_name', $data);
    $this->assertArrayHasKey('description', $data);
  }

}
