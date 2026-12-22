<?php

declare(strict_types=1);

namespace Drupal\Tests\memcache\Kernel\Fixture;

use Drupal\memcache\Driver\MemcacheDriverFactory;

/**
 * A service that reads from memcache while it is being constructed.
 *
 * Stands in for module_handler, whose bootstrap cache bin is read for the
 * first time while the container is constructing it.
 */
final class ReadsCacheOnConstruct {

  /**
   * What the read returned.
   *
   * @var mixed
   */
  public mixed $result;

  /**
   * Constructs a ReadsCacheOnConstruct.
   *
   * @param \Drupal\memcache\Driver\MemcacheDriverFactory $factory
   *   The memcache driver factory.
   */
  public function __construct(MemcacheDriverFactory $factory) {
    $this->result = $factory->get('default')->get('foo');
  }

}
