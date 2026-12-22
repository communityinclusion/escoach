<?php

namespace Drupal\geofield_map_extras\Hook;

use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for geofield_map_extras.
 */
class GeofieldMapExtrasHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new GeofieldMapExtrasHooks object.
   *
   * @param \Drupal\Core\Extension\ExtensionPathResolver $extensionPathResolver
   *   The extension path resolver.
   */
  public function __construct(
    protected ExtensionPathResolver $extensionPathResolver,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help($route_name, RouteMatchInterface $route_match) {
    $output = '';
    switch ($route_name) {
      case 'help.page.geofield_map_extras':
        $output .= '<h3>' . $this->t('Geofield Map Extras Help') . '</h3>';
        $output .= '<p>' . $this->t('Additional features to the main Geofield Map module.') . '</p>';
        $output .= '<p>' . $this->t('For more info: @readme', [
          '@readme' => Link::fromTextAndUrl($this->t('Readme.md'), Url::fromUri('base:/' . $this->extensionPathResolver->getPath('module', 'geofield_map_extras') . '/README.md', ['attributes' => ['target' => '_blank']]))->toString(),
        ]) . '</p>';
    }
    return $output;
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme($existing, $type, $theme, $path) {
    return [
      'geofield_static_google_map' => [
        'variables' => [
          'width' => NULL,
          'height' => NULL,
          'scale' => NULL,
          'locations' => NULL,
          'zoom' => NULL,
          'langcode' => NULL,
          'static_map_type' => NULL,
          'apikey' => NULL,
          'marker_color' => NULL,
          'marker_size' => NULL,
        ],
      ],
      'geofield_embed_google_map' => [
        'variables' => [
          'width' => NULL,
          'height' => NULL,
          'q' => NULL,
          'apikey' => NULL,
          'options_string' => NULL,
          'title' => NULL,
        ],
      ],
    ];
  }

}
