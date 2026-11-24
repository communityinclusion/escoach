<?php

declare(strict_types=1);

namespace Drupal\memcache\Hook;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Runtime requirements for the memcache module.
 *
 * Drupal 11.2 introduced hook_runtime_requirements() and deprecated the
 * runtime phase of hook_requirements(); from 11.3 a procedural
 * hook_requirements() has to carry #[LegacyRequirementsHook], which also stops
 * core from invoking it. memcache_requirements() in memcache.install is kept
 * for Drupal 10 and 11.1, which never load this class, and both paths share
 * _memcache_requirements(). On 11.2 core runs both and merges the identical
 * rows.
 *
 * Install-time checks live in
 * \Drupal\memcache\Install\Requirements\MemcacheRequirements; the update phase
 * has never reported anything.
 */
final class MemcacheRequirementsHooks {

  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * Implements hook_runtime_requirements().
   */
  #[Hook('runtime_requirements')]
  public function runtime(): array {
    $this->moduleHandler->loadInclude('memcache', 'install');
    return _memcache_requirements('runtime', extension_loaded('memcache'), extension_loaded('memcached'));
  }

}
