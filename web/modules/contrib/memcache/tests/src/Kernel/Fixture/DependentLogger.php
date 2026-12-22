<?php

declare(strict_types=1);

namespace Drupal\Tests\memcache\Kernel\Fixture;

use Psr\Log\AbstractLogger;

/**
 * A logger that depends on a service that reads from memcache.
 *
 * Stands in for core's syslog logger, which needs config.factory, which
 * needs config.typed, which needs module_handler.
 */
final class DependentLogger extends AbstractLogger {

  /**
   * The messages logged on the memcache channel.
   *
   * @var string[]
   */
  public array $messages = [];

  /**
   * Constructs a DependentLogger.
   *
   * @param \Drupal\Tests\memcache\Kernel\Fixture\ReadsCacheOnConstruct $dependency
   *   A service that reads from memcache in its constructor.
   */
  public function __construct(protected ReadsCacheOnConstruct $dependency) {}

  /**
   * {@inheritdoc}
   */
  public function log($level, $message, array $context = []): void {
    if (($context['channel'] ?? '') === 'memcache') {
      $this->messages[] = strtr((string) $message, array_filter($context, 'is_scalar'));
    }
  }

}
