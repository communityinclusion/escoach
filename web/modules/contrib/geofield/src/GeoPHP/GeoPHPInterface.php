<?php

namespace Drupal\geofield\GeoPHP;

/**
 * Provides a GeoPHPInterface.
 */
interface GeoPHPInterface {

  /**
   * Retrieves the GeoPHP library current version.
   *
   * @return string
   *   The version value.
   */
  public function version();

  /**
   * Loads a geometry object given some parameters.
   *
   * The geoPHP classes are global classes that the itamair/geophp Composer
   * class map does not list (only geoPHP.inc, which includes them), so static
   * analysis such as Upgrade Status cannot find them. The native type is
   * therefore object, and the documented type is \Geometry|null.
   *
   * @param mixed $data
   *   The data to load.
   * @param string|null $type
   *   The string type.
   *
   * @return \Geometry|null
   *   The geometry object, or NULL if the data cannot be read.
   */
  public function load(mixed $data = NULL, ?string $type = NULL): ?object;

  /**
   * Get the Adapter Map.
   *
   * @return mixed
   *   The Adapter Map.
   */
  public function getAdapterMap();

}
