<?php

declare(strict_types=1);

namespace Drupal\Tests\geofield_map\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\filter\Entity\FilterFormat;
use Drupal\geofield_map\Plugin\Field\FieldFormatter\GeofieldGoogleMapFormatter;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the sanitization of the Geofield Google Map formatter infowindow.
 *
 * @group geofield_map
 */
#[Group('geofield_map')]
#[RunTestsInSeparateProcesses]
class GeofieldGoogleMapFormatterInfowindowTest extends KernelTestBase {

  /**
   * A stored XSS payload.
   */
  protected const PAYLOAD = '<img src=x onerror=alert(document.domain)>';

  /**
   * The last rendered field build.
   *
   * @var array
   */
  protected array $build = [];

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
    'geofield',
    'geofield_map',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('entity_test');
    $this->installConfig(['system', 'field', 'filter', 'geofield_map']);

    FilterFormat::create([
      'format' => 'restricted_html',
      'name' => 'Restricted HTML',
      'filters' => [
        'filter_html' => [
          'status' => TRUE,
          'settings' => [
            'allowed_html' => '<p> <strong> <em>',
          ],
        ],
      ],
    ])->save();

    $fields = [
      'field_geo' => ['geofield', -1],
      'field_plain' => ['string', 1],
      'field_plain_multi' => ['string', -1],
      'field_formatted' => ['text_long', 1],
    ];
    foreach ($fields as $field_name => [$type, $cardinality]) {
      FieldStorageConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'entity_test',
        'type' => $type,
        'cardinality' => $cardinality,
      ])->save();
      FieldConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'entity_test',
        'bundle' => 'entity_test',
      ])->save();
    }
  }

  /**
   * Returns the infowindow descriptions of the rendered map features.
   *
   * @param \Drupal\entity_test\Entity\EntityTest $entity
   *   The entity to render.
   * @param array $infowindow_settings
   *   The 'map_marker_and_infowindow' settings overrides.
   *
   * @return string[]
   *   The features descriptions, keyed by delta.
   */
  protected function getInfowindowDescriptions(EntityTest $entity, array $infowindow_settings): array {
    $settings = GeofieldGoogleMapFormatter::defaultSettings();
    $settings['map_marker_and_infowindow'] = $infowindow_settings + $settings['map_marker_and_infowindow'];
    $build = $entity->get('field_geo')->view([
      'type' => 'geofield_google_map',
      'settings' => $settings,
    ]);
    $this->build = $build;
    $map = $build[0][0] ?? $build[0];
    $js_settings = reset($map['#attached']['drupalSettings']['geofield_google_map']);
    $this->assertNotEmpty($js_settings['data']['features']);
    $descriptions = [];
    foreach ($js_settings['data']['features'] as $feature) {
      $descriptions[] = (string) $feature['properties']['description'];
    }
    return $descriptions;
  }

  /**
   * Asserts that a description doesn't carry any executable markup.
   *
   * @param string $description
   *   The infowindow description.
   */
  protected function assertNoExecutableMarkup(string $description): void {
    $this->assertStringNotContainsString('<img', $description);
    $this->assertStringNotContainsString('<script', $description);
    $this->assertDoesNotMatchRegularExpression('/<[^>]+\son\w+\s*=/i', $description);
  }

  /**
   * Tests the default "title" (entity label) infowindow path.
   */
  public function testTitleInfowindowIsEscaped(): void {
    $entity = EntityTest::create([
      'name' => self::PAYLOAD,
      'field_geo' => ['POINT (12.5 41.9)'],
    ]);
    $entity->save();

    $descriptions = $this->getInfowindowDescriptions($entity, ['infowindow_field' => 'title']);
    $this->assertSame(Html::escape(self::PAYLOAD), $descriptions[0]);
    $this->assertNoExecutableMarkup($descriptions[0]);
  }

  /**
   * Tests a single value plain text field as infowindow source.
   */
  public function testPlainTextFieldInfowindowIsEscaped(): void {
    $entity = EntityTest::create([
      'name' => 'Safe label',
      'field_geo' => ['POINT (12.5 41.9)'],
      'field_plain' => self::PAYLOAD,
    ]);
    $entity->save();

    $descriptions = $this->getInfowindowDescriptions($entity, ['infowindow_field' => 'field_plain']);
    $this->assertSame(Html::escape(self::PAYLOAD), $descriptions[0]);
    $this->assertNoExecutableMarkup($descriptions[0]);
  }

  /**
   * Tests a multi value plain text field with the multivalue split option.
   */
  public function testMultiValueSplitInfowindowIsEscaped(): void {
    $second_payload = '"><svg onload=alert(1)>';
    $entity = EntityTest::create([
      'name' => 'Safe label',
      'field_geo' => ['POINT (12.5 41.9)', 'POINT (13.5 42.9)'],
      'field_plain_multi' => [self::PAYLOAD, $second_payload],
    ]);
    $entity->save();

    $descriptions = $this->getInfowindowDescriptions($entity, [
      'infowindow_field' => 'field_plain_multi',
      'multivalue_split' => TRUE,
    ]);
    $this->assertCount(2, $descriptions);
    $this->assertContains(Html::escape(self::PAYLOAD), $descriptions);
    $this->assertContains(Html::escape($second_payload), $descriptions);
    foreach ($descriptions as $description) {
      $this->assertNoExecutableMarkup($description);
      $this->assertStringNotContainsString('<svg', $description);
    }
  }

  /**
   * Tests a formatted text field: processed through its own text format.
   */
  public function testFormattedTextFieldInfowindowIsFiltered(): void {
    $entity = EntityTest::create([
      'name' => 'Safe label',
      'field_geo' => ['POINT (12.5 41.9)'],
      'field_formatted' => [
        'value' => '<strong>Allowed</strong>' . self::PAYLOAD . '<script>alert(1)</script>',
        'format' => 'restricted_html',
      ],
    ]);
    $entity->save();

    $descriptions = $this->getInfowindowDescriptions($entity, ['infowindow_field' => 'field_formatted']);
    // Allowed markup is preserved, the rest is filtered out.
    $this->assertStringContainsString('<strong>Allowed</strong>', $descriptions[0]);
    $this->assertNoExecutableMarkup($descriptions[0]);
    // The text format cacheability is bubbled up to the field build.
    $this->assertContains('config:filter.format.restricted_html', $this->build['#cache']['tags'] ?? []);
  }

}
