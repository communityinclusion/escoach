<?php

/**
 * @file
 * Deprecated procedural functions, kept for backwards compatibility.
 *
 * These functions used to live in geofield.module. They now call the
 * geofield.service service. The file is loaded by geofield.module, so that
 * geofield.module itself holds no function without #[LegacyHook].
 */

use Drupal\geofield\Services\GeofieldService;

/**
 * Returns options for radius of the Earth.
 *
 * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
 *   The unit labels, keyed by the name of the GEOFIELD_* constant.
 *
 * @deprecated in geofield:10.3.6 and is removed from geofield:11.0.0. Use
 *   \Drupal::service(\Drupal\geofield\Services\GeofieldService::class)
 *   ->radiusOptions() instead.
 *
 * @see https://www.drupal.org/project/geofield/issues/3644014
 */
function geofield_radius_options() {
  @trigger_error('geofield_radius_options() is deprecated in geofield:10.3.6 and is removed from geofield:11.0.0. Use \Drupal\geofield\Services\GeofieldService::radiusOptions() instead. See https://www.drupal.org/project/geofield/issues/3644014', E_USER_DEPRECATED);
  return \Drupal::service(GeofieldService::class)->radiusOptions();
}

/**
 * Build SQL query snippet for the haversine formula.
 *
 * @param array $options
 *   The haversine options, see GeofieldService::haversine().
 *
 * @return string
 *   The generated SQL query snippet for haversine formula.
 *
 * @deprecated in geofield:10.3.6 and is removed from geofield:11.0.0. Use
 *   \Drupal::service(\Drupal\geofield\Services\GeofieldService::class)
 *   ->haversine() instead.
 *
 * @see https://www.drupal.org/project/geofield/issues/3644014
 */
function geofield_haversine(array $options = []) {
  @trigger_error('geofield_haversine() is deprecated in geofield:10.3.6 and is removed from geofield:11.0.0. Use \Drupal\geofield\Services\GeofieldService::haversine() instead. See https://www.drupal.org/project/geofield/issues/3644014', E_USER_DEPRECATED);
  return \Drupal::service(GeofieldService::class)->haversine($options);
}
