<?php

namespace Drupal\geofield\Hook;

use Drupal\Core\Field\FieldTypeCategoryManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for geofield.
 */
class GeofieldHooks {

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme() {
    return [
      'geofield_dms' => [
        'variables' => [
          'components' => [],
        ],
      ],
      'geofield_latlon' => [
        'variables' => [
          'lat' => 0,
          'lon' => 0,
        ],
      ],
    ];
  }

  /**
   * Implements hook_field_type_category_info_alter().
   */
  #[Hook('field_type_category_info_alter')]
  public function fieldTypeCategoryInfoAlter(array &$definitions): void {
    $definitions[FieldTypeCategoryManagerInterface::FALLBACK_CATEGORY]['libraries'][] = 'geofield/geofield-icon';
  }

}
