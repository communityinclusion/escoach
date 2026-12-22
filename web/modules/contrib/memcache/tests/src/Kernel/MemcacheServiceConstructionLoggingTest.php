<?php

declare(strict_types=1);

namespace Drupal\Tests\memcache\Kernel;

use Drupal\Component\DependencyInjection\Dumper\OptimizedPhpArrayDumper;
use Drupal\Core\DependencyInjection\Container;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\KernelTests\KernelTestBase;
use Drupal\memcache\Driver\DriverBase;
use Drupal\Tests\memcache\Kernel\Fixture\DependentLogger;
use Drupal\Tests\memcache\Kernel\Fixture\ReadsCacheOnConstruct;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Tests logging a failure while a service the logger needs is being built.
 *
 * The first read of the bootstrap bin happens while the container constructs
 * module_handler. A logger that depends on the config factory, such as core's
 * syslog logger, cannot be built at that point because config.typed needs
 * module_handler. A dead server must not turn that into a fatal error.
 *
 * @group memcache
 *
 * @see \Drupal\memcache\Driver\DriverBase::writeFailure()
 */
#[Group('memcache')]
#[RunTestsInSeparateProcesses]
final class MemcacheServiceConstructionLoggingTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'memcache'];

  /**
   * An address that no memcache server listens on.
   */
  const UNREACHABLE = 'memcache-unreachable.invalid:11211';

  /**
   * The dumped container the test runs its services from.
   *
   * @var \Drupal\Core\DependencyInjection\Container
   */
  protected Container $runtimeContainer;

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);

    $container->register('memcache_test.reads_cache_on_construct', ReadsCacheOnConstruct::class)
      ->addArgument(new Reference('memcache.factory'))
      ->setPublic(TRUE);
    $container->register('memcache_test.dependent_logger', DependentLogger::class)
      ->addArgument(new Reference('memcache_test.reads_cache_on_construct'))
      ->addTag('logger')
      ->setPublic(TRUE);
  }

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    if (!class_exists(\Memcached::class)) {
      $this->markTestSkipped('The Memcached PHP extension is not installed; the Memcache extension does not log from the driver.');
    }

    $this->setSetting('memcache', [
      'servers' => [self::UNREACHABLE => 'default'],
      'bins' => ['default' => 'default'],
      'key_prefix' => $this->databasePrefix,
      'extension' => \Memcached::class,
      // Keep the cross-request throttle out of the way: it depends on APCu.
      'failure_log_interval' => 0,
    ]);
    // Kernel tests run on the container builder, which tolerates circular
    // references. Sites run on the dumped container, which does not, so
    // switch to one. None of its services has been built yet.
    $dumper = new OptimizedPhpArrayDumper($this->container);
    $this->runtimeContainer = new Container($dumper->getArray());
    \Drupal::setContainer($this->runtimeContainer);

    // The once-per-request flag survives across tests in the same process.
    (new \ReflectionProperty(DriverBase::class, 'failureLogged'))->setValue(NULL, FALSE);
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    \Drupal::setContainer($this->container);
    parent::tearDown();
  }

  /**
   * Tests a failed read made by a service that the logger depends on.
   */
  public function testFailureWhileLoggerDependencyIsConstructed(): void {
    // Before the fix this threw ServiceCircularReferenceException:
    // memcache_test.reads_cache_on_construct -> logger.factory ->
    // memcache_test.dependent_logger.
    $service = $this->runtimeContainer->get('memcache_test.reads_cache_on_construct');
    $this->assertFalse($service->result);

    // Nothing could be logged yet. The next failure writes the one that was
    // kept, and is not logged itself: one entry per request.
    $logger = $this->runtimeContainer->get('memcache_test.dependent_logger');
    $this->assertSame([], $logger->messages);
    $driver = $this->runtimeContainer->get('memcache.factory')->get('default');
    $this->assertFalse($driver->set('bar', 'baz'));
    $this->assertFalse($driver->set('bar', 'baz'));
    $this->assertCount(1, $logger->messages);
    $this->assertStringContainsString('Memcache get failed for key ' . $this->databasePrefix . '%3Adefault%3A-foo on server(s) ' . self::UNREACHABLE, $logger->messages[0]);
  }

  /**
   * Tests that a failure nothing came after ends up in the PHP error log.
   */
  public function testDeferredFailureFallsBackToErrorLog(): void {
    $this->runtimeContainer->get('memcache_test.reads_cache_on_construct');

    // A real file: error_log() cannot write to the vfs:// site directory.
    $error_log = tempnam(sys_get_temp_dir(), 'memcache-deferred-');
    $previous_error_log = ini_set('error_log', $error_log);
    try {
      DriverBase::flushDeferredFailure();
      // Nothing is left to write a second time.
      DriverBase::flushDeferredFailure();
      $logged = file_get_contents($error_log);
    }
    finally {
      ini_set('error_log', $previous_error_log);
      unlink($error_log);
    }

    $this->assertSame(1, substr_count($logged, '[memcache] error: Memcache get failed for key ' . $this->databasePrefix . '%3Adefault%3A-foo on server(s) ' . self::UNREACHABLE));
  }

}
