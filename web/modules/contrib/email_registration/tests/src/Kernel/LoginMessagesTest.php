<?php

declare(strict_types=1);

namespace Drupal\Tests\email_registration\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\email_registration\LoginMessages;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the login messages service.
 */
#[Group('email_registration')]
#[RunTestsInSeparateProcesses]
class LoginMessagesTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'email_registration',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['email_registration']);
  }

  /**
   * Tests that core and Commerce error messages are replaced.
   *
   * @param string $source
   *   The untranslated core or Commerce message.
   * @param array $arguments
   *   The message arguments.
   * @param bool $login_with_username
   *   The "login_with_username" setting.
   * @param string|null $password_url
   *   The password reset URL passed to replaceCoreErrors().
   * @param string $expected
   *   The expected replaced message.
   */
  #[DataProvider('providerReplaceCoreErrors')]
  public function testReplaceCoreErrors(string $source, array $arguments, bool $login_with_username, ?string $password_url, string $expected): void {
    $this->config('email_registration.settings')
      ->set('login_with_username', $login_with_username)
      ->save();

    $form_state = new FormState();
    // The test passes the core and Commerce source strings as data.
    // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
    $form_state->setErrorByName('name', new TranslatableMarkup($source, $arguments));
    $form_state->setErrorByName('pass', 'Unrelated error.');

    $this->assertTrue($this->container->get(LoginMessages::class)->replaceCoreErrors($form_state, $password_url));
    $errors = $form_state->getErrors();
    $this->assertSame($expected, (string) $errors['name']);
    $this->assertSame('Unrelated error.', $errors['pass']);
  }

  /**
   * Data provider for testReplaceCoreErrors().
   */
  public static function providerReplaceCoreErrors(): array {
    $core_unrecognized = 'Unrecognized username or password. <a href=":password">Forgot your password?</a>';
    $commerce_unrecognized = 'Unrecognized username or password. <a href=":url">Have you forgotten your password?</a>';
    $blocked = 'The username %name has not been activated or is blocked.';
    return [
      'core unrecognized, email only' => [
        $core_unrecognized, [':password' => '/core'], FALSE, '/reset',
        'Unrecognized email address or password. <a href="/reset">Forgot your password?</a>',
      ],
      'core unrecognized, username allowed' => [
        $core_unrecognized, [':password' => '/core'], TRUE, '/reset',
        'Unrecognized email address, username, or password. <a href="/reset">Forgot your password?</a>',
      ],
      'Commerce unrecognized, replaced URL' => [
        $commerce_unrecognized, [':url' => '/user/password?name=a%40example.com'], TRUE, '/reset',
        'Unrecognized email address, username, or password. <a href="/reset">Forgot your password?</a>',
      ],
      'blocked, email only' => [
        $blocked, ['%name' => 'a@example.com'], FALSE, NULL,
        'The account with email address <em class="placeholder">a@example.com</em> has not been activated or is blocked.',
      ],
      'blocked, username allowed' => [
        $blocked, ['%name' => 'a_user'], TRUE, NULL,
        'The account <em class="placeholder">a_user</em> has not been activated or is blocked.',
      ],
    ];
  }

  /**
   * Tests that other error messages are left unchanged.
   */
  public function testReplaceCoreErrorsIgnoresOtherErrors(): void {
    $form_state = new FormState();
    $form_state->setErrorByName('name', new TranslatableMarkup('The email address %mail is not valid.', ['%mail' => 'x']));

    $this->assertFalse($this->container->get(LoginMessages::class)->replaceCoreErrors($form_state));
    $this->assertSame('The email address <em class="placeholder">x</em> is not valid.', (string) $form_state->getErrors()['name']);
  }

  /**
   * Tests that a settings.php override of 1 enables username login.
   */
  public function testLoginWithUsernameCastsSetting(): void {
    // Saved config is cast to the schema type; settings.php overrides are
    // not.
    $GLOBALS['config']['email_registration.settings']['login_with_username'] = 1;
    $this->container->get('config.factory')->reset('email_registration.settings');
    $this->assertTrue($this->container->get(LoginMessages::class)->loginWithUsername());
    $this->assertSame('Unrecognized email address, username, or password.', $this->container->get(LoginMessages::class)->unrecognizedHttp());
  }

}
