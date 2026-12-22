<?php

namespace Drupal\Tests\token_custom\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\token_custom\Entity\TokenCustom;
use Drupal\token_custom\Entity\TokenCustomType;

/**
 * Tests editing and deleting custom tokens and token types in the UI.
 *
 * @group token_custom
 */
class TokenCustomManageTest extends BrowserTestBase {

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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->drupalLogin($this->drupalCreateUser([
      'administer custom tokens',
      'administer custom token types',
    ]));
  }

  /**
   * Tests the add page depending on the number of token types.
   */
  public function testAddPage(): void {
    // With only the default token type, its token form is shown.
    $this->drupalGet('admin/structure/token-custom/add');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->addressEquals('admin/structure/token-custom/add/custom');
    $this->assertSession()->fieldExists('name[0][value]');

    // With several token types, a list of them is shown.
    $this->createTokenType('site-texts', 'Site texts');
    $this->drupalGet('admin/structure/token-custom/add');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->linkByHrefExists('admin/structure/token-custom/add/custom');
    $this->assertSession()->linkByHrefExists('admin/structure/token-custom/add/site-texts');
    $this->clickLink('Site texts');
    $this->assertSession()->addressEquals('admin/structure/token-custom/add/site-texts');
    $this->assertSession()->fieldExists('name[0][value]');

    // Without token types, a message links to the token type form.
    TokenCustomType::load('custom')->delete();
    TokenCustomType::load('site-texts')->delete();
    $this->drupalGet('admin/structure/token-custom/add');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('There is no custom token type yet.');
    $this->assertSession()->linkByHrefExists('admin/structure/token-custom/type/add');
  }

  /**
   * Tests editing and deleting a custom token.
   */
  public function testEditAndDeleteToken(): void {
    $this->createTokenType('site-texts', 'Site texts');
    TokenCustom::create([
      'type' => 'site-texts',
      'machine_name' => 'keywords',
      'name' => 'Keywords',
      'content' => ['value' => 'good', 'format' => 'plain_text'],
    ])->save();

    $this->drupalGet('admin/structure/token-custom/manage/keywords/edit');
    $this->assertSession()->statusCodeEquals(200);
    // The machine name cannot be changed.
    $this->assertSession()->elementAttributeExists('css', 'input[name="machine_name[0][value]"]', 'disabled');
    $this->submitForm([
      'name[0][value]' => 'Keywords updated',
      'description[0][value]' => 'Updated description.',
      'content[0][value]' => 'better',
    ], 'Save');
    $this->assertSession()->pageTextContains('Site texts Keywords updated has been updated.');
    $this->assertSession()->addressEquals('admin/structure/token-custom');
    $this->assertSession()->pageTextContains('Updated description.');

    $token = $this->reloadToken('keywords');
    $this->assertSame('Keywords updated', $token->label());
    $this->assertSame('better', $token->getRawContent());

    $this->drupalGet('admin/structure/token-custom/manage/keywords/delete');
    $this->assertSession()->pageTextContains('Are you sure you want to delete custom token Keywords updated?');
    $this->submitForm([], 'Delete');
    $this->assertSession()->addressEquals('admin/structure/token-custom');
    $this->assertNull($this->reloadToken('keywords'));
  }

  /**
   * Tests editing and deleting a custom token type.
   */
  public function testEditAndDeleteTokenType(): void {
    $this->createTokenType('site-texts', 'Site texts');
    TokenCustom::create([
      'type' => 'site-texts',
      'machine_name' => 'keywords',
      'name' => 'Keywords',
      'content' => ['value' => 'good', 'format' => 'plain_text'],
    ])->save();

    $this->drupalGet('admin/structure/token-custom/type/manage/site-texts/edit');
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([
      'name' => 'Site texts updated',
      'description' => 'Updated type description.',
    ], 'Save');
    $this->assertSession()->pageTextContains('The token_custom type Site texts updated has been updated.');
    $this->assertSession()->pageTextContains('Updated type description.');

    // A token type that is in use cannot be deleted.
    $this->drupalGet('admin/structure/token-custom/type/manage/site-texts/delete');
    $this->assertSession()->pageTextContains('Site texts updated is used by 1 custom token on your site.');
    $this->assertSession()->buttonNotExists('Delete');

    $this->reloadToken('keywords')->delete();
    $this->drupalGet('admin/structure/token-custom/type/manage/site-texts/delete');
    $this->submitForm([], 'Delete');
    $this->assertSession()->pageTextContains('has been deleted.');
    \Drupal::entityTypeManager()->getStorage('token_custom_type')->resetCache();
    $this->assertNull(TokenCustomType::load('site-texts'));
  }

  /**
   * Creates a custom token type.
   *
   * @param string $id
   *   The machine name.
   * @param string $name
   *   The name.
   */
  protected function createTokenType(string $id, string $name): void {
    TokenCustomType::create([
      'machineName' => $id,
      'name' => $name,
      'description' => '',
    ])->save();
  }

  /**
   * Loads a custom token without the static cache.
   *
   * @param string $id
   *   The machine name of the token.
   *
   * @return \Drupal\token_custom\Entity\TokenCustom|null
   *   The token, or NULL if it doesn't exist.
   */
  protected function reloadToken(string $id): ?TokenCustom {
    $storage = \Drupal::entityTypeManager()->getStorage('token_custom');
    $storage->resetCache([$id]);
    return $storage->load($id);
  }

}
