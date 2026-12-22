<?php

namespace Drupal\Tests\superfish\Kernel;

use Drupal\Core\Asset\AttachedAssets;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that the Superfish JavaScript assets are loaded after jQuery.
 *
 * Drupal 11.5 dropped the ordering weight of core/jquery from
 * core.libraries.yml; the dependency graph traversal then places core/jquery
 * after unrelated libraries unless the Superfish libraries declare it as a
 * dependency themselves.
 *
 * @group superfish
 */
#[Group('superfish')]
#[RunTestsInSeparateProcesses]
class LibraryOrderTest extends KernelTestBase {

  /**
   * The app root directory.
   */
  protected string $appRoot;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['superfish'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->appRoot = (string) $this->container->getParameter('app.root');
  }

  /**
   * Tests that the plugin libraries are resolved after core/jquery.
   */
  public function testPluginLibrariesAreLoadedAfterJquery(): void {
    // Attach the libraries in the same order as SuperfishBlock::build(),
    // preceded by unrelated page libraries, as on a real page.
    $assets = new AttachedAssets();
    $assets->setLibraries([
      'core/drupal.active-link',
      'core/drupal.time-diff',
      'superfish/superfish_hoverintent',
      'superfish/superfish_smallscreen',
      'superfish/superfish_supersubs',
      'superfish/superfish_supposition',
      'superfish/superfish',
    ]);

    $keys = $this->resolveFooterKeys($assets);

    // The external Superfish library must be found, otherwise the plugin
    // libraries are not registered at all.
    $library_keys = array_filter($keys, static fn (string $key): bool => str_contains($key, 'drupal-superfish'));
    $this->assertNotEmpty($library_keys, 'The external Superfish library was resolved.');

    $this->assertSuperfishAssetsComeAfterJquery($keys);
  }

  /**
   * Tests that the easing library is resolved after core/jquery.
   *
   * SuperfishBlock::build() attaches superfish_easing before all other
   * Superfish libraries, and it does not depend on superfish/init, so it
   * requires its own jQuery dependency declaration.
   */
  public function testEasingLibraryIsLoadedAfterJquery(): void {
    // The easing library is optional and usually not installed; create a
    // fixture directory so that the superfish_easing library is registered.
    $easing_dir = $this->appRoot . '/libraries/easing';
    $created = !is_dir($easing_dir);
    if ($created) {
      mkdir($easing_dir, 0775, TRUE);
    }
    try {
      $assets = new AttachedAssets();
      $assets->setLibraries([
        'core/drupal.active-link',
        'core/drupal.time-diff',
        'superfish/superfish_easing',
        'superfish/superfish_hoverintent',
        'superfish/superfish_smallscreen',
        'superfish/superfish_supersubs',
        'superfish/superfish_supposition',
        'superfish/superfish',
      ]);

      $keys = $this->resolveFooterKeys($assets);

      $this->assertNotEmpty(
        array_filter($keys, static fn (string $key): bool => str_contains($key, 'easing/jquery.easing.js')),
        'The superfish_easing library was resolved.'
      );

      $this->assertSuperfishAssetsComeAfterJquery($keys);
    }
    finally {
      if ($created) {
        rmdir($easing_dir);
      }
    }
  }

  /**
   * Tests that core/jquery is attached through the plugin libraries.
   *
   * The plugin libraries must pull in jQuery themselves, so that it is
   * present even if the main superfish library is not attached.
   */
  public function testJqueryIsAttachedByPluginLibraries(): void {
    $assets = new AttachedAssets();
    $assets->setLibraries([
      'superfish/superfish_hoverintent',
      'superfish/superfish_smallscreen',
      'superfish/superfish_supersubs',
      'superfish/superfish_supposition',
    ]);

    $keys = $this->resolveFooterKeys($assets);

    $this->assertContains(
      'core/assets/vendor/jquery/jquery.min.js',
      $keys,
      'core/jquery is attached through the plugin libraries.'
    );
  }

  /**
   * Resolves the JavaScript footer asset keys for the given attachments.
   *
   * @param \Drupal\Core\Asset\AttachedAssets $assets
   *   The attached assets.
   *
   * @return string[]
   *   The footer asset keys in resolved order.
   */
  protected function resolveFooterKeys(AttachedAssets $assets): array {
    [, $js_footer] = $this->container->get('asset.resolver')->getJsAssets(
      $assets,
      FALSE,
      $this->container->get('language_manager')->getCurrentLanguage()
    );
    return array_keys($js_footer);
  }

  /**
   * Asserts that every Superfish asset is positioned after jQuery.
   *
   * @param string[] $keys
   *   The resolved footer asset keys.
   */
  protected function assertSuperfishAssetsComeAfterJquery(array $keys): void {
    $jquery_position = array_search(
      'core/assets/vendor/jquery/jquery.min.js',
      $keys,
      TRUE
    );
    $this->assertNotFalse($jquery_position, 'The core jQuery asset was resolved.');
    $jquery_position = (int) $jquery_position;

    foreach ($keys as $position => $key) {
      if (str_contains($key, 'drupal-superfish') || str_contains($key, 'superfish/js/superfish.js') || str_contains($key, 'easing/jquery.easing.js')) {
        $this->assertGreaterThan(
          $jquery_position,
          $position,
          sprintf('Asset %s must be loaded after jQuery.', $key)
        );
      }
    }
  }

}
