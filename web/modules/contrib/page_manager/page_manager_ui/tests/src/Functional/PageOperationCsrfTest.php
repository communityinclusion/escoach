<?php

namespace Drupal\Tests\page_manager_ui\Functional;

use Drupal\page_manager\Entity\Page;
use Drupal\Tests\BrowserTestBase;

/**
 * Tests that the page enable and disable operations are CSRF protected.
 *
 * @group page_manager_ui
 */
class PageOperationCsrfTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['page_manager_ui'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Remove the default node_view page so the list holds a single page.
    Page::load('node_view')->delete();

    Page::create([
      'id' => 'csrf_test',
      'label' => 'CSRF test',
      'path' => '/csrf-test',
      'status' => TRUE,
    ])->save();

    $this->drupalLogin($this->drupalCreateUser(['administer pages']));
  }

  /**
   * Tests that a request without a CSRF token does not change the page status.
   */
  public function testOperationsWithoutToken() {
    $this->drupalGet('/admin/structure/page_manager/manage/csrf_test/disable');
    $this->assertSession()->statusCodeEquals(403);
    $this->assertTrue($this->loadPage()->status());

    $this->loadPage()->disable()->save();
    $this->drupalGet('/admin/structure/page_manager/manage/csrf_test/enable');
    $this->assertSession()->statusCodeEquals(403);
    $this->assertFalse($this->loadPage()->status());
  }

  /**
   * Tests that an invalid or mismatched token does not change the status.
   */
  public function testOperationsWithInvalidToken() {
    $this->drupalGet('/admin/structure/page_manager/manage/csrf_test/disable', [
      'query' => ['token' => 'invalid'],
    ]);
    $this->assertSession()->statusCodeEquals(403);
    $this->assertTrue($this->loadPage()->status());

    // A token is bound to its path, so the one issued for the disable link
    // must not be accepted by the enable route.
    $this->drupalGet('/admin/structure/page_manager');
    $href = $this->getSession()->getPage()->findLink('Disable')->getAttribute('href');
    parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
    $this->assertNotEmpty($query['token']);

    $this->loadPage()->disable()->save();
    $this->drupalGet('/admin/structure/page_manager/manage/csrf_test/enable', [
      'query' => ['token' => $query['token']],
    ]);
    $this->assertSession()->statusCodeEquals(403);
    $this->assertFalse($this->loadPage()->status());
  }

  /**
   * Tests that the operation links carry a valid token.
   */
  public function testOperationLinks() {
    $this->drupalGet('/admin/structure/page_manager');
    $this->clickLink('Disable');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('The CSRF test page has been disabled.');
    $this->assertFalse($this->loadPage()->status());

    $this->clickLink('Enable');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('The CSRF test page has been enabled.');
    $this->assertTrue($this->loadPage()->status());
  }

  /**
   * Loads the test page, bypassing the static config and entity caches.
   *
   * @return \Drupal\page_manager\PageInterface
   *   The page entity.
   */
  protected function loadPage() {
    \Drupal::configFactory()->reset('page_manager.page.csrf_test');
    return \Drupal::entityTypeManager()->getStorage('page')->loadUnchanged('csrf_test');
  }

}
