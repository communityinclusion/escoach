<?php

declare(strict_types=1);

namespace Drupal\Tests\geofield_map\Unit;

use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\File\Exception\NotRegularDirectoryException;
use Drupal\Core\File\FileSystem;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\geofield_map\Services\MarkerIconService;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LoggerInterface;

/**
 * Tests marker discovery against directory creation races and invalid paths.
 *
 * @group geofield_map
 */
#[CoversClass(MarkerIconService::class)]
#[Group('geofield_map')]
class MarkerIconServiceTest extends UnitTestCase {

  /**
   * Tests another request creating the directory after the scan fails.
   */
  public function testConcurrentDirectoryCreation(): void {
    vfsStream::setup('root');
    $directory = 'vfs://root/icons';
    $file_system = $this->getMockBuilder(FileSystem::class)
      ->setConstructorArgs([$this->streamWrapperManager(), new Settings([])])
      ->onlyMethods(['scanDirectory'])
      ->getMock();
    $file_system->expects($this->once())->method('scanDirectory')->willReturnCallback(function () use ($directory): array {
      // Model a second request winning the race after our missing-dir check.
      mkdir($directory);
      throw new NotRegularDirectoryException('The marker directory was missing.');
    });
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('warning');

    $service = $this->markerIconService($file_system, $logger, $directory);
    $this->assertSame([], $this->getFiles($service));
    $this->assertDirectoryExists($directory);
  }

  /**
   * Tests another request winning the race during directory preparation.
   */
  public function testConcurrentCreationDuringPreparation(): void {
    vfsStream::setup('root');
    $directory = 'vfs://root/icons';
    $file_system = $this->getMockBuilder(FileSystem::class)
      ->setConstructorArgs([$this->streamWrapperManager(), new Settings([])])
      ->onlyMethods(['mkdir'])
      ->getMock();
    $file_system->expects($this->once())->method('mkdir')
      ->with($directory, NULL, TRUE)
      ->willReturnCallback(function () use ($directory): bool {
        // Another request creates the directory just before our mkdir call.
        mkdir($directory);
        return FALSE;
      });
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('warning');

    $service = $this->markerIconService($file_system, $logger, $directory);
    $this->assertSame([], $this->getFiles($service));
    $this->assertDirectoryExists($directory);
  }

  /**
   * Tests initialization when the configured path has missing parents.
   */
  public function testNestedDirectoryCreation(): void {
    vfsStream::setup('root');
    $directory = 'vfs://root/nested/icons';
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('warning');

    $service = $this->markerIconService($this->fileSystem(), $logger, $directory);
    $this->assertSame([], $this->getFiles($service));
    $this->assertDirectoryExists($directory);
  }

  /**
   * Tests a missing additional directory preserves the primary icons.
   */
  public function testMissingAdditionalDirectory(): void {
    vfsStream::setup('root', NULL, ['icons' => ['marker.png' => 'image']]);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('warning')
      ->with($this->callback(fn($message) => str_contains((string) $message, "'vfs://root/missing' folder couldn't be scanned")));

    $service = $this->markerIconService($this->fileSystem(), $logger, 'vfs://root/icons', 'vfs://root/missing');
    $this->assertSame(['vfs://root/icons/marker.png' => 'marker.png'], $this->getFiles($service));
    $this->assertDirectoryDoesNotExist('vfs://root/missing');
  }

  /**
   * Tests additional icons are still available on first primary initialization.
   */
  public function testAdditionalIconsWithMissingPrimaryDirectory(): void {
    vfsStream::setup('root', NULL, ['additional' => ['marker.png' => 'image']]);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('warning');

    $service = $this->markerIconService($this->fileSystem(), $logger, 'vfs://root/icons', 'vfs://root/additional');
    $this->assertSame(['vfs://root/additional/marker.png' => 'marker.png'], $this->getFiles($service));
    $this->assertDirectoryExists('vfs://root/icons');
  }

  /**
   * Tests an invalid directory continues to produce a useful warning.
   */
  public function testDirectoryCreationFailure(): void {
    vfsStream::setup('root', NULL, ['file' => 'not a directory']);
    $directory = 'vfs://root/file/icons';
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('warning')
      ->with($this->callback(fn($message) => str_contains((string) $message, "'vfs://root/file/icons' folder couldn't be created")));

    $service = $this->markerIconService($this->fileSystem(), $logger, $directory);
    $this->assertSame([], $this->getFiles($service));
    $this->assertDirectoryDoesNotExist($directory);
  }

  /**
   * Tests merging, sorting, recursion, and allowed extension filtering.
   */
  public function testExistingDirectories(): void {
    vfsStream::setup('root', NULL, [
      'icons' => [
        'z.png' => 'image',
        'a.PNG' => 'image',
        'ignored.txt' => 'text',
        'nested' => ['marker.png' => 'image'],
      ],
      'additional' => ['marker.png' => 'image'],
    ]);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('warning');

    $service = $this->markerIconService($this->fileSystem(), $logger, 'vfs://root/icons', 'vfs://root/additional');
    $this->assertSame([
      'vfs://root/additional/marker.png' => 'marker.png',
      'vfs://root/icons/a.PNG' => 'a.PNG',
      'vfs://root/icons/nested/marker.png' => 'marker.png',
      'vfs://root/icons/z.png' => 'z.png',
    ], $this->getFiles($service));
  }

  /**
   * Runs marker discovery independently of form rendering.
   */
  private function getFiles(MarkerIconService $service): array {
    return (new \ReflectionMethod($service, 'setMarkersFilesList'))->invoke($service);
  }

  /**
   * Creates a file system backed by PHP's registered filesystem wrappers.
   */
  private function fileSystem(): FileSystem {
    return new FileSystem($this->streamWrapperManager(), new Settings([]));
  }

  /**
   * Creates a stream wrapper manager that preserves the test's vfs URIs.
   */
  private function streamWrapperManager(): StreamWrapperManagerInterface {
    $manager = $this->createMock(StreamWrapperManagerInterface::class);
    $manager->method('normalizeUri')->willReturnArgument(0);
    return $manager;
  }

  /**
   * Creates a marker service with only discovery's dependencies initialized.
   */
  private function markerIconService(FileSystemInterface $file_system, LoggerInterface $logger, string $directory, string $additional = ''): MarkerIconService {
    $settings = $this->getConfigFactoryStub([
      'geofield_map.settings' => [
        'theming' => [
          'markers_location' => ['security' => '', 'rel_path' => $directory],
          'additional_markers_location' => $additional,
        ],
      ],
    ])->get('geofield_map.settings');

    return new class($file_system, $logger, $settings, $this->getStringTranslationStub()) extends MarkerIconService {

      /**
       * Initializes the dependencies needed for marker discovery.
       */
      public function __construct(FileSystemInterface $file_system, LoggerInterface $logger, ImmutableConfig $settings, TranslationInterface $translation) {
        $this->fileSystem = $file_system;
        $this->logger = $logger;
        $this->geofieldMapSettings = $settings;
        $this->allowedExtension = 'png';
        $this->setStringTranslation($translation);
      }

    };
  }

}
