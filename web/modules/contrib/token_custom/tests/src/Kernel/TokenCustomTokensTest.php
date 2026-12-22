<?php

namespace Drupal\Tests\token_custom\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\filter\Entity\FilterFormat;

/**
 * Tests token info and replacement of custom tokens.
 *
 * @group token_custom
 */
class TokenCustomTokensTest extends TokenCustomKernelTestBase {

  /**
   * Tests that custom token types and tokens are listed in token info.
   */
  public function testTokenInfo(): void {
    $this->createTokenType('site_texts');
    $this->createToken('site_texts', 'keywords', 'good,nice,friendly');
    \Drupal::token()->resetInfo();

    $info = \Drupal::token()->getInfo();
    $this->assertSame('Site_texts', (string) $info['types']['site_texts']['name']);
    $this->assertSame('Description of site_texts.', (string) $info['types']['site_texts']['description']);
    $this->assertSame('Keywords', (string) $info['tokens']['site_texts']['keywords']['name']);
    $this->assertSame('Description of keywords.', (string) $info['tokens']['site_texts']['keywords']['description']);
  }

  /**
   * Tests the replacement of custom tokens.
   */
  public function testTokenReplacement(): void {
    $this->createTokenType('site_texts');
    $this->createTokenType('other');
    $this->createToken('site_texts', 'keywords', 'good,nice,friendly');
    $this->createToken('other', 'slogan', 'Hello world');

    $this->assertSame('Keywords: <p>good,nice,friendly</p>', $this->replace('Keywords: [site_texts:keywords]'));
    $this->assertSame("<p>good,nice,friendly</p>\n <p>Hello world</p>", $this->replace('[site_texts:keywords] [other:slogan]'));

    // Unknown tokens and tokens used with another type are not replaced.
    $this->assertSame('[site_texts:unknown]', $this->replace('[site_texts:unknown]'));
    $this->assertSame('[other:keywords]', $this->replace('[other:keywords]'));
    $this->assertSame('[unknown_type:keywords]', $this->replace('[unknown_type:keywords]'));

    // The token adds its cacheability metadata.
    $metadata = new BubbleableMetadata();
    \Drupal::token()->replace('[site_texts:keywords]', [], [], $metadata);
    $this->assertContains('token_custom:keywords', $metadata->getCacheTags());
  }

  /**
   * Tests that the content is processed by its text format.
   */
  public function testTextFormat(): void {
    FilterFormat::create([
      'format' => 'escaped',
      'name' => 'Escaped',
      'filters' => [
        'filter_html_escape' => ['status' => TRUE],
      ],
    ])->save();
    FilterFormat::create([
      'format' => 'raw',
      'name' => 'Raw',
      'filters' => [],
    ])->save();

    $this->createTokenType('site_texts');
    $escaped = $this->createToken('site_texts', 'escaped', '<em>Text</em>', 'escaped');
    $this->createToken('site_texts', 'raw', '<em>Text</em>', 'raw');

    $this->assertSame('&lt;em&gt;Text&lt;/em&gt;', $this->replace('[site_texts:escaped]'));
    $this->assertSame('<em>Text</em>', $this->replace('[site_texts:raw]'));
    $this->assertSame('escaped', $escaped->getFormat());
    $this->assertSame('<em>Text</em>', $escaped->getRawContent());

    // Without a format, the default format of the current user is used, which
    // is the fallback format for a user without text format permissions.
    $escaped->content->format = NULL;
    $this->assertSame('plain_text', $escaped->getFormat());
  }

  /**
   * Tests that changes to tokens and token types are picked up.
   */
  public function testCacheInvalidation(): void {
    $this->createTokenType('site_texts');
    $token = $this->createToken('site_texts', 'keywords', 'good');
    $this->assertSame('<p>good</p>', $this->replace('[site_texts:keywords]'));

    // Updated content is used.
    $token->content->value = 'better';
    $token->save();
    $this->assertSame('<p>better</p>', $this->replace('[site_texts:keywords]'));

    // A token type created after the allowlist was built is available.
    $this->createTokenType('new_type');
    $this->createToken('new_type', 'slogan', 'Hello');
    $this->assertSame('<p>Hello</p>', $this->replace('[new_type:slogan]'));

    // Deleted tokens are no longer replaced.
    $token->delete();
    $this->assertSame('[site_texts:keywords]', $this->replace('[site_texts:keywords]'));
  }

  /**
   * Tests that deleting a token in the UI updates the token info.
   */
  public function testTokenInfoAfterDeleteForm(): void {
    $this->createTokenType('site_texts');
    $token = $this->createToken('site_texts', 'keywords', 'good');
    \Drupal::token()->resetInfo();
    $this->assertArrayHasKey('keywords', \Drupal::token()->getInfo()['tokens']['site_texts']);

    $formObject = \Drupal::entityTypeManager()->getFormObject('token_custom', 'delete');
    $formObject->setEntity($token);
    $formState = new FormState();
    \Drupal::formBuilder()->submitForm($formObject, $formState);

    $this->assertArrayNotHasKey('keywords', \Drupal::token()->getInfo()['tokens']['site_texts'] ?? []);
  }

}
