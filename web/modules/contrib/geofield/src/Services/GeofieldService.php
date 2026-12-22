<?php

namespace Drupal\geofield\Services;

use Drupal\Core\Database\Connection;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Provides Geofield helpers formerly defined as functions in geofield.module.
 */
class GeofieldService {

  use StringTranslationTrait;

  /**
   * Constructs a GeofieldService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(
    protected Connection $database,
  ) {}

  /**
   * Returns the options for the radius of the Earth.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   The unit labels, keyed by the name of the GEOFIELD_* constant that
   *   holds the radius of the Earth in that unit.
   */
  public function radiusOptions(): array {
    return [
      'GEOFIELD_KILOMETERS' => $this->t('Kilometers'),
      'GEOFIELD_METERS' => $this->t('Meters'),
      'GEOFIELD_MILES' => $this->t('Miles'),
      'GEOFIELD_YARDS' => $this->t('Yards'),
      'GEOFIELD_FEET' => $this->t('Feet'),
      'GEOFIELD_NAUTICAL_MILES' => $this->t('Nautical Miles'),
    ];
  }

  /**
   * Builds the SQL query snippet for the haversine formula.
   *
   * @param array $options
   *   The haversine options:
   *   - origin_latitude: the origin latitude (in degrees).
   *   - origin_longitude: the origin longitude (in degrees).
   *   - earth_radius: the radius of the Earth (see the GEOFIELD_* constants).
   *   - destination_latitude: the database field with the latitude.
   *   - destination_longitude: the database field with the longitude.
   *
   * @return string
   *   The SQL query snippet for the haversine formula.
   */
  public function haversine(array $options = []): string {
    $formula = '( :earth_radius * ACOS( LEAST(1, COS( RADIANS(:origin_latitude)) * COS( RADIANS(:destination_latitude) ) * COS( RADIANS(:destination_longitude) - RADIANS(:origin_longitude) ) + SIN( RADIANS(:origin_latitude) ) * SIN( RADIANS(:destination_latitude) ) ) ) )';

    foreach ($options as $key => $field) {
      if (is_numeric($field)) {
        $formula = str_replace(':' . $key, $field, $formula);
      }
      else {
        $formula = str_replace(':' . $key, $this->database->escapeField($field), $formula);
      }
    }

    return $formula;
  }

}
