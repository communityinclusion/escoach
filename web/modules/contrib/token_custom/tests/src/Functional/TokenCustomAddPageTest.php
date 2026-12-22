<?php

namespace Drupal\Tests\token_custom\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * Tests the links to the add custom token page.
 *
 * @group token_custom
 */
class TokenCustomAddPageTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block',
    'token_custom',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests the local action and the menu link to the add page.
   */
  public function testAddPageLinks(): void {
    $this->drupalPlaceBlock('local_actions_block');
    $this->drupalLogin($this->drupalCreateUser([
      'administer custom tokens',
    ]));

    // The local action on the overview leads to the token form.
    $this->drupalGet('admin/structure/token-custom');
    $this->clickLink('Add Token');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->addressEquals('admin/structure/token-custom/add/custom');
    $this->assertSession()->fieldExists('name[0][value]');

    // The menu link points to the add page.
    $links = \Drupal::service('plugin.manager.menu.link')->loadLinksByRoute('entity.token_custom.add_page');
    $this->assertArrayHasKey('token_custom_add.menus', $links);
  }

}
