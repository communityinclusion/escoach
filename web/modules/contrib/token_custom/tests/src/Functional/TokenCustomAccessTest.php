<?php

namespace Drupal\Tests\token_custom\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\token_custom\Entity\TokenCustom;
use Drupal\token_custom\Entity\TokenCustomType;

/**
 * Tests access to the custom token pages.
 *
 * @group token_custom
 */
class TokenCustomAccessTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'token_custom',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Token pages: path => permission granting access.
   */
  protected const TOKEN_PAGES = [
    'admin/structure/token-custom/add' => 'administer custom tokens',
    'admin/structure/token-custom/manage/keywords/edit' => 'administer custom tokens',
    'admin/structure/token-custom/manage/keywords/delete' => 'administer custom tokens',
  ];

  /**
   * Token type pages: path => permission granting access.
   */
  protected const TYPE_PAGES = [
    'admin/structure/token-custom/type' => 'administer custom token types',
    'admin/structure/token-custom/type/add' => 'administer custom token types',
    'admin/structure/token-custom/type/manage/site-texts/edit' => 'administer custom token types',
    'admin/structure/token-custom/type/manage/site-texts/delete' => 'administer custom token types',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    TokenCustomType::create([
      'machineName' => 'site-texts',
      'name' => 'Site texts',
      'description' => '',
    ])->save();
    TokenCustom::create([
      'type' => 'site-texts',
      'machine_name' => 'keywords',
      'name' => 'Keywords',
      'content' => ['value' => 'good', 'format' => 'plain_text'],
    ])->save();
  }

  /**
   * Tests access to the pages with different permissions.
   */
  public function testAccess(): void {
    $overview = 'admin/structure/token-custom';
    $allPages = [$overview => NULL] + static::TOKEN_PAGES + static::TYPE_PAGES;

    // Anonymous users and users without permissions have no access.
    foreach (array_keys($allPages) as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(403);
    }
    $this->drupalLogin($this->drupalCreateUser());
    foreach (array_keys($allPages) as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(403);
    }

    // "access custom tokens overview" only grants access to the overview.
    $this->drupalLogin($this->drupalCreateUser(['access custom tokens overview']));
    $this->drupalGet($overview);
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Keywords');
    $this->assertSession()->linkByHrefNotExists('admin/structure/token-custom/manage/keywords/edit');
    $this->assertSession()->linkByHrefNotExists('admin/structure/token-custom/manage/keywords/delete');
    foreach (array_keys(static::TOKEN_PAGES + static::TYPE_PAGES) as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(403);
    }

    // "administer custom tokens" grants access to the token pages only.
    $this->drupalLogin($this->drupalCreateUser(['administer custom tokens']));
    foreach (array_keys([$overview => NULL] + static::TOKEN_PAGES) as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(200);
    }
    foreach (array_keys(static::TYPE_PAGES) as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(403);
    }

    // "administer custom token types" grants access to the type pages only.
    $this->drupalLogin($this->drupalCreateUser(['administer custom token types']));
    foreach (array_keys(static::TYPE_PAGES) as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(200);
    }
    // The add page only offers to create a token type.
    $this->drupalGet('admin/structure/token-custom/add');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('There is no custom token type yet.');
    $this->assertSession()->fieldNotExists('name[0][value]');
    $tokenPages = static::TOKEN_PAGES;
    unset($tokenPages['admin/structure/token-custom/add']);
    foreach (array_keys([$overview => NULL] + $tokenPages) as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(403);
    }
  }

}
