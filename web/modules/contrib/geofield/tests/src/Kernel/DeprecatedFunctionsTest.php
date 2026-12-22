<?php

namespace Drupal\Tests\geofield\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\geofield\Services\GeofieldService;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the deprecated procedural functions of geofield.deprecated.inc.
 *
 * @group geofield
 * @group legacy
 */
#[Group('geofield')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class DeprecatedFunctionsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['geofield'];

  /**
   * Tests that the deprecated functions return what the service returns.
   */
  public function testDeprecatedFunctions(): void {
    $service = $this->container->get(GeofieldService::class);

    $this->assertEquals($service->radiusOptions(), geofield_radius_options());

    $options = [
      'origin_latitude' => 41.9,
      'origin_longitude' => 12.5,
      'earth_radius' => GEOFIELD_KILOMETERS,
      'destination_latitude' => 'node.lat',
      'destination_longitude' => 'node.lon',
    ];
    $this->assertSame($service->haversine($options), geofield_haversine($options));
  }

}
