<?php

namespace Drupal\Tests\token_custom\Kernel;

use Drupal\language\Entity\ConfigurableLanguage;

/**
 * Tests the replacement of translated custom tokens.
 *
 * @group token_custom
 */
class TokenCustomTranslationTest extends TokenCustomKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['language'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['language']);
    ConfigurableLanguage::createFromLangcode('de')->save();
    ConfigurableLanguage::createFromLangcode('fr')->save();
  }

  /**
   * Tests that the langcode option selects the translation.
   */
  public function testTranslatedReplacement(): void {
    $this->createTokenType('site_texts');
    $token = $this->createToken('site_texts', 'greeting', 'Hello');
    $token->addTranslation('de', [
      'name' => 'Hallo',
      'content' => [
        'value' => 'Hallo',
        'format' => 'plain_text',
      ],
    ])->save();

    $this->assertSame('<p>Hello</p>', $this->replace('[site_texts:greeting]', ['langcode' => 'en']));
    $this->assertSame('<p>Hallo</p>', $this->replace('[site_texts:greeting]', ['langcode' => 'de']));
    // Without a translation, the default language is used.
    $this->assertSame('<p>Hello</p>', $this->replace('[site_texts:greeting]', ['langcode' => 'fr']));
  }

}
