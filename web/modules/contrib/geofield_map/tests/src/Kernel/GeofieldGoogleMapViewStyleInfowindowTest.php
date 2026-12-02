<?php

declare(strict_types=1);

namespace Drupal\Tests\geofield_map\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\geofield_map\Plugin\Field\FieldFormatter\GeofieldGoogleMapFormatter;
use Drupal\KernelTests\KernelTestBase;
use Drupal\views\Entity\View;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the sanitization of the Geofield Google Map Views style infowindow.
 *
 * @group geofield_map
 */
#[RunTestsInSeparateProcesses]
class GeofieldGoogleMapViewStyleInfowindowTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'filter',
    'text',
    'entity_test',
    'views',
    'geofield',
    'geofield_map',
  ];

  /**
   * {@inheritdoc}
   *
   * @todo Remove once the Views style config schema is complete (i.e. the
   *   'force_open' and 'icon_file_wrapper.icon_file' keys).
   */
  // phpcs:ignore DrupalPractice.Objects.StrictSchemaDisabled.StrictConfigSchema
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('entity_test');
    $this->installConfig(['system', 'field', 'filter', 'views', 'geofield_map']);

    foreach (['field_geo' => 'geofield', 'field_plain_multi' => 'string'] as $field_name => $type) {
      FieldStorageConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'entity_test',
        'type' => $type,
        'cardinality' => -1,
      ])->save();
      FieldConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'entity_test',
        'bundle' => 'entity_test',
      ])->save();
    }
  }

  /**
   * Tests the multi-value split infowindow path of the Views style.
   */
  public function testMultiValueSplitInfowindowIsEscaped(): void {
    $payloads = [
      '<img src=x onerror=alert(document.domain)>',
      '"><svg onload=alert(1)>',
    ];
    EntityTest::create([
      'name' => 'Safe label',
      'field_geo' => ['POINT (12.5 41.9)', 'POINT (13.5 42.9)'],
      'field_plain_multi' => $payloads,
    ])->save();

    $map_marker_and_infowindow = [
      'infowindow_field' => 'field_plain_multi',
      'multivalue_split' => TRUE,
    ] + GeofieldGoogleMapFormatter::getDefaultSettings()['map_marker_and_infowindow'];
    $map_marker_and_infowindow['theming']['plugin_id'] = 'none';

    $field_defaults = [
      'table' => 'entity_test__field_geo',
      'field' => 'field_geo',
      'plugin_id' => 'field',
      'entity_type' => 'entity_test',
      'entity_field' => 'field_geo',
    ];
    View::create([
      'id' => 'geofield_map_infowindow_test',
      'label' => 'Geofield Map infowindow test',
      'base_table' => 'entity_test',
      'display' => [
        'default' => [
          'display_plugin' => 'default',
          'id' => 'default',
          'display_options' => [
            'row' => ['type' => 'fields'],
            'style' => [
              'type' => 'geofield_google_map',
              'options' => [
                'data_source' => ['field_geo' => 'field_geo'],
                'entity_source' => '__base_table',
                'map_marker_and_infowindow' => $map_marker_and_infowindow,
              ],
            ],
            'fields' => [
              'field_geo' => ['id' => 'field_geo'] + $field_defaults,
              'field_plain_multi' => [
                'id' => 'field_plain_multi',
                'table' => 'entity_test__field_plain_multi',
                'field' => 'field_plain_multi',
                'entity_field' => 'field_plain_multi',
              ] + $field_defaults,
            ],
          ],
        ],
      ],
    ])->save();

    $view = Views::getView('geofield_map_infowindow_test');
    $build = $view->preview('default');
    $this->container->get('renderer')->renderInIsolation($build);

    $map_settings = $build['#attached']['drupalSettings']['geofield_google_map'] ?? [];
    $this->assertNotEmpty($map_settings);
    $js_settings = reset($map_settings);
    $this->assertNotEmpty($js_settings['data']['features']);

    $descriptions = array_map(static fn ($feature) => (string) $feature['properties']['description'], $js_settings['data']['features']);
    $this->assertCount(2, $descriptions);
    foreach ($payloads as $payload) {
      $this->assertContains(Html::escape($payload), $descriptions);
    }
    foreach ($descriptions as $description) {
      $this->assertStringNotContainsString('<img', $description);
      $this->assertStringNotContainsString('<svg', $description);
    }
  }

}
