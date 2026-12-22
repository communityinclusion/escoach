<?php

namespace Drupal\Tests\token_custom\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\token_custom\Entity\TokenCustom;
use Drupal\token_custom\Entity\TokenCustomType;

/**
 * Tests that the token info follows changes to custom tokens and types.
 *
 * @group token_custom
 */
class TokenCustomTokenInfoTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'filter',
    'system',
    'text',
    'token',
    'token_custom',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('token_custom');
    $this->installConfig(['filter', 'system', 'token_custom']);
  }

  /**
   * Tests token info after saving and deleting tokens and types via the API.
   */
  public function testTokenInfo(): void {
    // Build and cache the token info.
    $this->assertArrayNotHasKey('site-texts', $this->getTokenInfo()['types']);

    // A new token type is listed.
    $type = TokenCustomType::create([
      'machineName' => 'site-texts',
      'name' => 'Site texts',
      'description' => '',
    ]);
    $type->save();
    $this->assertSame('Site texts', (string) $this->getTokenInfo()['types']['site-texts']['name']);

    // A changed token type is updated.
    $type->set('name', 'Site texts updated')->save();
    $this->assertSame('Site texts updated', (string) $this->getTokenInfo()['types']['site-texts']['name']);

    // A new token is listed.
    $token = TokenCustom::create([
      'type' => 'site-texts',
      'machine_name' => 'keywords',
      'name' => 'Keywords',
      'content' => ['value' => 'good', 'format' => 'plain_text'],
    ]);
    $token->save();
    $this->assertSame('Keywords', (string) $this->getTokenInfo()['tokens']['site-texts']['keywords']['name']);

    // A changed token is updated.
    $token->set('name', 'Keywords updated')->save();
    $this->assertSame('Keywords updated', (string) $this->getTokenInfo()['tokens']['site-texts']['keywords']['name']);

    // A deleted token is removed.
    $token->delete();
    $this->assertArrayNotHasKey('keywords', $this->getTokenInfo()['tokens']['site-texts'] ?? []);

    // A deleted token type is removed.
    $type->delete();
    $this->assertArrayNotHasKey('site-texts', $this->getTokenInfo()['types']);
  }

  /**
   * Gets the token info like a new request would.
   *
   * @return array
   *   The token info.
   */
  protected function getTokenInfo(): array {
    // Recreate the token service so that only the persistent cache is used.
    $this->container->set('token', NULL);
    return \Drupal::token()->getInfo();
  }

}
