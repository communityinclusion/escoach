<?php

namespace Drupal\geofield\GeoPHP;

/**
 * Provides a geoPHP Wrapper class.
 */
class GeoPHPWrapper implements GeoPHPInterface {

  /**
   * {@inheritdoc}
   */
  public function version() {
    return \geoPHP::version();
  }

  /**
   * {@inheritdoc}
   */
  public function load(mixed $data = NULL, ?string $type = NULL): ?object {
    try {
      $geometry = call_user_func_array(['\geoPHP', 'load'], func_get_args());
      // The class name is a string, see GeoPHPInterface::load().
      return is_a($geometry, 'Geometry') ? $geometry : NULL;
    }
    catch (\Exception $e) {
      return NULL;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getAdapterMap() {
    return call_user_func_array(['\geoPHP', 'getAdapterMap'], func_get_args());
  }

}
