<?php

namespace Drupal\geofield_map\Hook;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Image\ImageFactory;
use Drupal\Core\Link;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\ByteSizeMarkup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for geofield_map.
 */
class GeofieldMapHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new GeofieldMapHooks object.
   *
   * @param \Drupal\Core\Extension\ExtensionPathResolver $extensionPathResolver
   *   The extension path resolver.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Image\ImageFactory $imageFactory
   *   The image factory.
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $fileUrlGenerator
   *   The file URL generator.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   */
  public function __construct(
    protected ExtensionPathResolver $extensionPathResolver,
    protected ModuleHandlerInterface $moduleHandler,
    protected ImageFactory $imageFactory,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
    protected LoggerChannelFactoryInterface $loggerFactory,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help($route_name, RouteMatchInterface $route_match) {
    $output = '';
    switch ($route_name) {
      case 'help.page.geofield_map':
        $output .= '<h3>' . $this->t('Geofield Map Help') . '</h3>';
        $output .= '<p>' . $this->t('Map Widget, Formatter and Views integration for Geofields.') . '</p>';
        $output .= '<p>' . $this->t('For more info: @readme', [
          '@readme' => Link::fromTextAndUrl($this->t('Readme.md'), Url::fromUri('base:/' . $this->extensionPathResolver->getPath('module', 'geofield_map') . '/README.md', ['attributes' => ['target' => '_blank']]))->toString(),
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
      'geofield_map_widget' => [
        'variables' => [
          'mapid' => NULL,
          'width' => '100%',
          'height' => '450px',
        ],
      ],
      'geofield_google_map' => [
        'variables' => [
          'mapid' => NULL,
          'width' => '100%',
          'height' => '450px',
        ],
      ],
    ];
  }

  /**
   * Implements hook_preprocess_HOOK() for image_widget.
   *
   * Drupal 8, add an image field from a BuildForm with preview
   * https://stackoverflow.com/questions/34100546/drupal-8-add-an-image-field-from-a-buildform-with-preview/43936256#43936256
   */
  #[Hook('preprocess_image_widget')]
  public function preprocessImageWidget(&$variables) {
    $element = $variables['element'];

    // Check and initial setup for SVG file support.
    $svg_image_support = $this->moduleHandler->moduleExists('svg_image');
    $svg_image_is_file_svg = FALSE;

    // Only act when it is geofield_map_marker_icon_upload case.
    // @see: MarkerIconService->getIconFileManagedElement().
    if (!empty($element['#geofield_map_marker_icon_upload'])) {

      $variables['attributes'] = [
        'class' => [
          'image-widget',
          'js-form-managed-file',
          'form-managed-file',
          'clearfix',
        ],
      ];

      if (!empty($element['fids']['#value'])) {
        $file = reset($element['#files']);
        $element['file_' . $file->id()]['filename']['#suffix'] = ' <span class="file-size">(' . ByteSizeMarkup::create($file->getSize()) . ')</span> ';
        $file_variables = [
          'style_name' => $element['#preview_image_style'],
          'uri' => $file->getFileUri(),
        ];
        $image = $this->imageFactory->get($file->getFileUri());
        $file_is_manageable = FALSE;
        $file_width = $file_height = 1;

        if ($image->isValid()) {
          $file_is_manageable = TRUE;
          $file_width = $image->getWidth();
          $file_height = $image->getHeight();
        }

        if ($svg_image_support && $svg_image_is_file_svg = svg_image_is_file_svg($file)) {
          $file_is_manageable = TRUE;
          $file_variables = array_merge(svg_image_get_image_file_dimensions($file), $file_variables);
          $file_width = $file_variables['width'];
          $file_height = $file_variables['height'];
        }

        if ($file_is_manageable) {
          $style = $this->entityTypeManager->getStorage('image_style')->load($element['#preview_image_style']);
          $image_preview_width = 44;
          $image_preview_height = $image_preview_width * $file_width / $file_height;
          $element['preview'] = [
            '#weight' => -10,
            '#theme' => 'image_style',
            '#width' => $image_preview_width,
            '#height' => $image_preview_height,
            '#style_name' => $file_variables['style_name'],
            '#uri' => $file_variables['uri'],
          ];
          if (!isset($style)) {
            // Inform the site builders why their image didn't work.
            $element['preview']['#theme'] = 'image';
            unset($element['preview']['#style_name']);
            $this->loggerFactory->get('image')->warning('Image style (@style) missing for @image. Please add the missing style under /admin/config/media/image-styles.', [
              '@style' => $file_variables['style_name'],
              '@image' => $file_variables['uri'],
            ]);
          }

          // Manage SVG file Preview.
          if ($svg_image_support && $svg_image_is_file_svg) {
            $element['preview']['#theme'] = 'image';
            unset($element['preview']['#style_name']);
            // Tag the element as SVG.
            $element['#svg'] = TRUE;
          }

          // Store the dimensions in the form so the file doesn't have to be
          // accessed again. This is important for remote files.
          $element['width'] = [
            '#type' => 'hidden',
            '#value' => $image_preview_width,
          ];
          $element['height'] = [
            '#type' => 'hidden',
            '#value' => $image_preview_height,
          ];
        }
      }
      $variables['data'] = [];
      foreach (Element::children($element) as $child) {
        $variables['data'][$child] = $element[$child];
      }
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for select.
   */
  #[Hook('preprocess_select')]
  public function preprocessSelect(&$variables) {
    $element = $variables['element'];
    if (!empty($element['#geofield_map_marker_icon_select']) && !empty($element['#value']) && $element['#value'] != 'none') {
      $image = $this->imageFactory->get($element['#value']);
      $file_width = $file_height = 1;
      if ($image->isValid()) {
        $file_width = $image->getWidth();
        $file_height = $image->getHeight();
      }
      $image_preview_width = 44;
      $image_preview_height = $image_preview_width * $file_width / $file_height;
      $element['preview'] = [
        '#weight' => -10,
        '#theme' => 'image',
        '#width' => $image_preview_width,
        '#height' => $image_preview_height,
        '#uri' => $this->fileUrlGenerator->generateAbsoluteString($element['#value']),
      ];
      $variables['data'] = [];
      foreach (Element::children($element) as $child) {
        $variables['data'][$child] = $element[$child];
      }
    }
  }

}
