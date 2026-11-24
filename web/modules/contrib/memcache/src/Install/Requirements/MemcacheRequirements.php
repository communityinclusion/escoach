<?php

declare(strict_types=1);

namespace Drupal\memcache\Install\Requirements;

use Drupal\Core\Extension\InstallRequirementsInterface;

/**
 * Install-time requirements for the memcache module.
 *
 * Drupal 11.2 and later look for this class by convention and, when it exists,
 * no longer call the install phase of the procedural memcache_requirements().
 * Drupal 10 and 11.1 never load it. Both paths share _memcache_requirements()
 * in memcache.install.
 *
 * @see \Drupal\memcache\Hook\MemcacheRequirementsHooks
 */
final class MemcacheRequirements implements InstallRequirementsInterface {

  /**
   * {@inheritdoc}
   */
  public static function getRequirements(): array {
    // The module is not installed yet at this point, so the module handler
    // cannot load the file; core has usually required it already.
    if (!function_exists('_memcache_requirements')) {
      require_once dirname(__DIR__, 3) . '/memcache.install';
    }
    return _memcache_requirements('install', extension_loaded('memcache'), extension_loaded('memcached'));
  }

}
