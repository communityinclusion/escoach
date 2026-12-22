<?php

namespace Drupal\geofield_map\Services;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\key\KeyRepositoryInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Provides Google Maps API configuration and localization.
 *
 * This service handles the retrieval of the Google Maps API key from
 * configuration and provides localized API URLs based on the request region.
 */
class GoogleMapsService {

  /**
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $config;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The Module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;

  /**
   * Key repository object.
   *
   * @var \Drupal\key\KeyRepositoryInterface
   */
  protected $keyRepository;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface|null
   */
  protected $currentUser;

  /**
   * The Geofield Map Geocoder service.
   *
   * @var \Drupal\geofield_map\Services\GeocoderService|null
   */
  protected $geocoderService;

  /**
   * The Gmap Api Key.
   *
   * @var string
   */
  protected $gmapApiKey;

  /**
   * The Gmap Api Key.
   *
   * @var array
   */
  public $gmapApiLocalization = [
    'default' => 'maps.googleapis.com/maps/api/js',
    'china' => 'maps.google.cn/maps/api/js',
  ];

  /**
   * Set the module related Gmap API Key.
   *
   * @return string
   *   The GmapApiKey
   */
  protected function setGmapApiKey() {
    $setting = $this->config->get('geofield_map.settings')->get('gmap_api_key');
    // If api key is the id of a key stored in the key module, load that.
    if ($this->moduleHandler->moduleExists('key') && isset($this->keyRepository)) {
      $key = $this->keyRepository->getKey($setting);
      if ($key) {
        $setting = $key->getKeyValue();
      }
    }
    return $setting;
  }

  /**
   * Constructs a new GoogleMapsService object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   A config factory for retrieving required config objects.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler.
   * @param \Drupal\key\KeyRepositoryInterface|null $key_repository
   *   The Key repository object.
   * @param \Drupal\Core\Session\AccountInterface|null $current_user
   *   The current user.
   * @param \Drupal\geofield_map\Services\GeocoderService|null $geocoder_service
   *   The Geofield Map Geocoder service.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    LanguageManagerInterface $language_manager,
    RequestStack $request_stack,
    ModuleHandlerInterface $module_handler,
    ?KeyRepositoryInterface $key_repository = NULL,
    ?AccountInterface $current_user = NULL,
    ?GeocoderService $geocoder_service = NULL,
  ) {
    $this->config = $config_factory;
    $this->languageManager = $language_manager;
    $this->moduleHandler = $module_handler;
    $this->requestStack = $request_stack;
    $this->keyRepository = $key_repository;
    $this->currentUser = $current_user;
    $this->geocoderService = $geocoder_service;
    $this->gmapApiKey = $this->setGmapApiKey();
  }

  /**
   * Get the module related Gmap API Key.
   *
   * @return string
   *   The GmapApiKey
   */
  public function getGmapApiKey() {
    return $this->gmapApiKey;
  }

  /**
   * Get the localized Gmap API Library.
   *
   * @param string $index
   *   The index parameter.
   *
   * @return string
   *   The Gmap Api library base Url
   */
  public function getGmapApiLocalization($index = 'default') {

    // In case of China, the google maps api should be called as not secure,
    // and this is possible only for not ssl web requests.
    $web_protocol = 'https://';
    if ($index == 'china' && !$this->requestStack->getCurrentRequest()->isSecure()) {
      $web_protocol = 'http://';
    }
    return isset($this->gmapApiLocalization[$index]) ? $web_protocol . $this->gmapApiLocalization[$index] : $web_protocol . $this->gmapApiLocalization['default'];
  }

  /**
   * Loads all Geofield Google Map client files and returns a map render array.
   *
   * @param array $js_settings
   *   The map rendering data.
   *
   * @return array
   *   The map render array.
   */
  public function googleMapRender(array $js_settings): array {
    $attached_libraries = [
      'geofield_map/geofield_google_map',
    ];

    // Add the Marker Cluster library, if asked.
    if ($js_settings['map_settings']['map_markercluster']['markercluster_control']) {
      $attached_libraries[] = 'geofield_map/marker_cluster';
    }

    // Add the OverlappingMarkerSpiderfier library, if asked.
    if (!isset($js_settings['map_settings']['map_oms']['map_oms_control']) || $js_settings['map_settings']['map_oms']['map_oms_control']) {
      $attached_libraries[] = 'geofield_map/overlappingmarkerspiderfier';
    }

    // Add the Leaflet Geocoder library and functionalities, if requested,
    // and the user has access to Geocoder Api Enpoints.
    // Fall back to the container for subclasses not passing the (new, and
    // optional for backward compatibility) constructor arguments.
    // phpcs:ignore DrupalPractice.Objects.GlobalDrupal.GlobalDrupal
    $current_user = $this->currentUser ?? \Drupal::currentUser();
    if ($this->moduleHandler->moduleExists('geocoder')
      && class_exists('\Drupal\geocoder\Controller\GeocoderApiEnpoints')
      && isset($js_settings['map_settings']['map_geocoder'])
      && $js_settings['map_settings']['map_geocoder']['control']
      && $current_user->hasPermission('access geocoder api endpoints')) {
      $attached_libraries[] = 'geofield_map/geocoder';

      // phpcs:ignore DrupalPractice.Objects.GlobalDrupal.GlobalDrupal
      $geocoder_service = $this->geocoderService ?? \Drupal::service('geofield_map.geocoder');
      // Get Filtered Js Map Geocoder Settings.
      $js_settings['map_settings']['map_geocoder']['settings'] = $geocoder_service->getJsGeocoderSettings($js_settings['map_settings']['map_geocoder']['settings']);
    }

    return [
      '#theme' => 'geofield_google_map',
      '#mapid' => $js_settings['mapid'],
      '#height' => $js_settings['map_settings']['map_dimensions']['height'],
      '#width' => $js_settings['map_settings']['map_dimensions']['width'],
      '#attached' => [
        'library' => $attached_libraries,
        'drupalSettings' => [
          'geofield_google_map' => [$js_settings['mapid'] => $js_settings],
        ],
      ],
      '#cache' => [
        'contexts' => ['url.path', 'url.query_args'],
      ],
    ];
  }

}
