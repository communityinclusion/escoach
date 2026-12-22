<?php

namespace Drupal\Tests\token_custom\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\token_custom\Entity\TokenCustom;
use Drupal\token_custom\Entity\TokenCustomType;

/**
 * Base class for custom token kernel tests.
 */
abstract class TokenCustomKernelTestBase extends KernelTestBase {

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
    $this->installConfig(['filter', 'system']);
  }

  /**
   * Creates a custom token type.
   *
   * @param string $id
   *   The machine name of the token type.
   *
   * @return \Drupal\token_custom\Entity\TokenCustomType
   *   The saved token type.
   */
  protected function createTokenType(string $id): TokenCustomType {
    $type = TokenCustomType::create([
      'machineName' => $id,
      'name' => ucfirst($id),
      'description' => "Description of $id.",
    ]);
    $type->save();
    return $type;
  }

  /**
   * Creates a custom token.
   *
   * @param string $type
   *   The token type.
   * @param string $machineName
   *   The machine name of the token.
   * @param string $content
   *   The token content.
   * @param string $format
   *   The text format of the content.
   *
   * @return \Drupal\token_custom\Entity\TokenCustom
   *   The saved token.
   */
  protected function createToken(string $type, string $machineName, string $content, string $format = 'plain_text'): TokenCustom {
    $token = TokenCustom::create([
      'type' => $type,
      'machine_name' => $machineName,
      'name' => ucfirst($machineName),
      'description' => "Description of $machineName.",
      'content' => [
        'value' => $content,
        'format' => $format,
      ],
    ]);
    $token->save();
    return $token;
  }

  /**
   * Replaces tokens in a text.
   *
   * @param string $text
   *   The text containing tokens.
   * @param array $options
   *   Options passed to the token service.
   *
   * @return string
   *   The text with tokens replaced, without leading and trailing whitespace.
   */
  protected function replace(string $text, array $options = []): string {
    return trim((string) \Drupal::token()->replace($text, [], $options));
  }

}
