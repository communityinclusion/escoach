<?php

namespace Drupal\Tests\geofield\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Tests\field\Kernel\FieldKernelTestBase;

/**
 * Tests using entity fields of the geofield field type.
 *
 * @group geofield
 */
#[Group('geofield')]
#[RunTestsInSeparateProcesses]
class GeofieldItemTest extends FieldKernelTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['geofield'];

  /**
   * Field storage entity.
   *
   * @var \Drupal\field\Entity\FieldStorageConfig
   */
  protected $fieldStorage;

  /**
   * Field entity.
   *
   * @var \Drupal\field\Entity\FieldConfig
   */
  protected $field;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('entity_test_rev');
  }

  /**
   * Tests processed properties.
   */
  public function testCrudAndUpdate() {
    $entity_type = 'entity_test';
    $this->createField($entity_type);

    // Create an entity with a random geofield field.
    $entity = EntityTest::create();
    $entity->geofield_field->value = $value = \Drupal::service('geofield.wkt_generator')->WktGenerateGeometry();
    $entity->name->value = $this->randomMachineName();
    $entity->save();

    $entity = EntityTest::load($entity->id());
    $this->assertInstanceOf(FieldItemListInterface::class, $entity->geofield_field, 'Field implements interface.');
    $this->assertInstanceOf(FieldItemInterface::class, $entity->geofield_field[0], 'Field item implements interface.');
    $this->assertEquals($entity->geofield_field->value, $value);

    // Test computed values.
    $geom = \Drupal::service('geofield.geophp')->load($value);
    if (!empty($geom)) {
      $centroid = $geom->getCentroid();
      $bounding = $geom->getBBox();
      $computed = [];

      $computed['geo_type'] = $geom->geometryType();
      $computed['lon'] = $centroid->getX();
      $computed['lat'] = $centroid->getY();
      $computed['left'] = $bounding['minx'];
      $computed['top'] = $bounding['maxy'];
      $computed['right'] = $bounding['maxx'];
      $computed['bottom'] = $bounding['miny'];
      $computed['geohash'] = $geom->out('geohash');

      foreach ($computed as $index => $computed_value) {
        $this->assertEquals($entity->geofield_field->{$index}, $computed_value);
      }
    }

    // Test the generateSampleValue() method.
    $entity = EntityTest::create();
    $entity->geofield_field->generateSampleItems();
    $this->entityValidateAndSave($entity);
  }

  /**
   * Tests that a value geoPHP cannot read survives a save.
   */
  public function testUnreadableValueIsKept() {
    $this->createField('entity_test');

    $entity = EntityTest::create(['name' => $this->randomMachineName()]);
    $entity->geofield_field->value = 'POINT (40 -A)';
    $this->assertFalse($entity->geofield_field->isEmpty());

    // The GeoType constraint sees the value, so validation reports it.
    $violations = $entity->validate();
    $this->assertCount(1, $violations);
    $this->assertSame('geofield_field.0.value', $violations[0]->getPropertyPath());

    // A save that skips validation keeps the value rather than dropping it.
    $entity->save();
    $entity = EntityTest::load($entity->id());
    $this->assertSame('POINT (40 -A)', $entity->geofield_field->value);
    $this->assertNull($entity->geofield_field->lat);

    // So does a later save that changes something else.
    $entity->name->value = $this->randomMachineName();
    $entity->save();
    $entity = EntityTest::load($entity->id());
    $this->assertSame('POINT (40 -A)', $entity->geofield_field->value);
  }

  /**
   * Tests that computed values follow the value, readable or not.
   */
  public function testComputedValuesFollowValue() {
    $this->createField('entity_test');
    $entity = EntityTest::create(['name' => $this->randomMachineName()]);
    $entity->geofield_field->value = 'POINT (40 -3)';
    $this->assertEquals(-3, $entity->geofield_field->lat);

    // A readable change through the property updates the computed values.
    $entity->geofield_field->value = 'POINT (10 20)';
    $this->assertEquals(20, $entity->geofield_field->lat);
    $this->assertEquals(10, $entity->geofield_field->lon);
    $entity->save();

    // An unreadable value clears them, across a save too.
    $entity->geofield_field->value = 'POINT (40 -A)';
    $this->assertNull($entity->geofield_field->lat);
    $this->assertNull($entity->geofield_field->geohash);
    $this->assertNull($entity->geofield_field->geo_type);
    $entity->save();
    $entity = EntityTest::load($entity->id());
    $this->assertSame('POINT (40 -A)', $entity->geofield_field->value);
    $this->assertNull($entity->geofield_field->lat);

    // Stale computed values passed in with an unreadable value are dropped.
    $entity->geofield_field->setValue([
      'value' => 'POINT (40 -A)',
      'lat' => 10,
      'lon' => 20,
    ]);
    $this->assertNull($entity->geofield_field->lat);
    $this->assertNull($entity->geofield_field->lon);
  }

  /**
   * Tests which values count as empty.
   */
  public function testIsEmpty() {
    $this->createField('entity_test');
    $entity = EntityTest::create();

    foreach (['', 'POINT EMPTY', 'GEOMETRYCOLLECTION EMPTY'] as $value) {
      $entity->geofield_field->value = $value;
      $this->assertTrue($entity->geofield_field[0]->isEmpty(), $value);
    }
    foreach (['POINT (1 2)', 'POINT (40 -A)', 'POAINT (40 -3)'] as $value) {
      $entity->geofield_field->value = $value;
      $this->assertFalse($entity->geofield_field[0]->isEmpty(), $value);
    }
  }

  /**
   * Creates a geofield field storage and field.
   *
   * @param string $entity_type
   *   Entity type for which the field should be created.
   */
  protected function createField($entity_type) {
    $this->fieldStorage = FieldStorageConfig::create([
      'field_name' => 'geofield_field',
      'entity_type' => $entity_type,
      'type' => 'geofield',
      'settings' => [
        'backend' => 'geofield_backend_default',
      ],
    ]);
    $this->fieldStorage->save();

    $this->field = FieldConfig::create([
      'field_storage' => $this->fieldStorage,
      'bundle' => $entity_type,
      'description' => 'Description for geofield_field',
      'settings' => [
        'backend' => 'geofield_backend_default',
      ],
      'required' => TRUE,
    ]);
    $this->field->save();
  }

}
