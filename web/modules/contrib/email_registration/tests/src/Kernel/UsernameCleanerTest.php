<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\email_registration\UsernameCleaner;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the username cleaner service and its deprecated function wrappers.
 */
#[Group('email_registration')]
#[RunTestsInSeparateProcesses]
class UsernameCleanerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'email_registration',
  ];

  /**
   * The username cleaner.
   */
  protected UsernameCleaner $usernameCleaner;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->usernameCleaner = $this->container->get(UsernameCleaner::class);
  }

  /**
   * Tests UsernameCleaner::cleanup().
   */
  #[DataProvider('providerCleanup')]
  public function testCleanup(string $name, string $expected): void {
    $this->assertSame($expected, $this->usernameCleaner->cleanup($name));
  }

  /**
   * Data provider for ::testCleanup().
   *
   * @return array<string, array{string, string}>
   *   The name to clean up and the expected result.
   */
  public static function providerCleanup(): array {
    return [
      'valid name' => ['christopher.herberte', 'christopher.herberte'],
      'illegal characters' => ['<christopher>!', 'christopher'],
      'leading and trailing spaces' => ['  christopher  ', 'christopher'],
      'inner spaces' => ['christopher   herberte', 'christopher_herberte'],
      'empty name' => ['', 'user'],
      'only illegal characters' => ['!!!', 'user'],
      'long name' => [
        str_repeat('a', UserInterface::USERNAME_MAX_LENGTH),
        str_repeat('a', UserInterface::USERNAME_MAX_LENGTH - 11),
      ],
    ];
  }

  /**
   * Tests UsernameCleaner::truncate().
   */
  public function testTruncate(): void {
    $this->assertSame('christopher', $this->usernameCleaner->truncate('christopher'));
    $max = str_repeat('a', UserInterface::USERNAME_MAX_LENGTH);
    $this->assertSame($max, $this->usernameCleaner->truncate($max));
    $this->assertSame($max, $this->usernameCleaner->truncate($max . 'bbb'));
  }

  /**
   * Tests UsernameCleaner::mailToUsername().
   */
  public function testMailToUsername(): void {
    $this->assertSame('christopher.herberte', $this->usernameCleaner->mailToUsername('christopher.herberte@example.com'));
    $this->assertSame('christopher_herberte', $this->usernameCleaner->mailToUsername('christopher herberte@example.com'));
    $this->assertSame('user', $this->usernameCleaner->mailToUsername('@example.com'));
  }

  /**
   * Tests UsernameCleaner::makeUnique().
   */
  public function testMakeUnique(): void {
    $this->assertSame('alice', $this->usernameCleaner->makeUnique('alice'));

    $alice = User::create(['name' => 'alice']);
    $alice->save();
    User::create(['name' => 'alice_1'])->save();

    $this->assertSame('alice_2', $this->usernameCleaner->makeUnique('alice'));
    // The account's own name does not count as a duplicate.
    $this->assertSame('alice', $this->usernameCleaner->makeUnique('alice', (int) $alice->id()));
  }

  /**
   * Tests the deprecated procedural wrappers.
   */
  #[IgnoreDeprecations]
  public function testDeprecatedFunctions(): void {
    $message = '%s() is deprecated in email_registration:2.0.0 and is removed from email_registration:3.0.0. Use \Drupal\email_registration\UsernameCleaner::%s() instead. See https://www.drupal.org/node/3637029';
    $this->expectUserDeprecationMessage(sprintf($message, 'email_registration_unique_username', 'makeUnique'));
    $this->expectUserDeprecationMessage(sprintf($message, 'email_registration_cleanup_username', 'cleanup'));
    $this->expectUserDeprecationMessage(sprintf($message, 'email_registration_truncate_username', 'truncate'));
    $this->expectUserDeprecationMessage(sprintf($message, 'email_registration_strip_mail_and_cleanup', 'mailToUsername'));

    User::create(['name' => 'alice'])->save();
    $this->assertSame('alice_1', email_registration_unique_username('alice'));
    $this->assertSame('christopher_herberte', email_registration_cleanup_username(' christopher herberte '));
    $this->assertSame('christopher', email_registration_truncate_username('christopher'));
    $this->assertSame('christopher.herberte', email_registration_strip_mail_and_cleanup('christopher.herberte@example.com'));
  }

}
