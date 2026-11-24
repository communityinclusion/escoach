<?php

declare(strict_types=1);

namespace Drupal\Tests\page_manager_ui\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\page_manager\Entity\Page;
use Drupal\page_manager_ui\Controller\PageManagerController;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the page enable/disable operations of the page manager controller.
 *
 * @coversDefaultClass \Drupal\page_manager_ui\Controller\PageManagerController
 * @group page_manager_ui
 */
#[Group('page_manager_ui')]
#[RunTestsInSeparateProcesses]
class PageManagerControllerTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'ctools',
    'page_manager',
    'page_manager_ui',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->container->get('router.builder')->rebuild();
    $this->setUpCurrentUser();
  }

  /**
   * Tests that toggling the status discards a stale tempstore copy.
   *
   * @param bool $initial_status
   *   The status the page starts with.
   * @param string $op
   *   The operation to perform.
   * @param bool $has_tempstore
   *   Whether the page has a tempstore entry before the operation.
   *
   * @covers ::performPageOperation
   * @dataProvider providerPerformPageOperation
   */
  #[DataProvider('providerPerformPageOperation')]
  public function testPerformPageOperation(bool $initial_status, string $op, bool $has_tempstore): void {
    $page = Page::create([
      'id' => 'test_page',
      'label' => 'Test page',
      'path' => '/test-page',
      'status' => $initial_status,
    ]);
    $page->save();

    $tempstore = $this->container->get('tempstore.shared')
      ->get('page_manager.page');
    if ($has_tempstore) {
      $tempstore->set('test_page', ['page' => clone $page]);
    }

    $controller = PageManagerController::create($this->container);
    $controller->performPageOperation(Page::load('test_page'), $op);

    $this->assertSame(!$initial_status, Page::load('test_page')->status());
    $this->assertNull($tempstore->get('test_page'));
  }

  /**
   * Data provider for ::testPerformPageOperation().
   */
  public static function providerPerformPageOperation(): array {
    return [
      'enable with tempstore' => [FALSE, 'enable', TRUE],
      'disable with tempstore' => [TRUE, 'disable', TRUE],
      'disable without tempstore' => [TRUE, 'disable', FALSE],
    ];
  }

}
