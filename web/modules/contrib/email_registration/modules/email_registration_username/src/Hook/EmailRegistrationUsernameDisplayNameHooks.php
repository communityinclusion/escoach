<?php

namespace Drupal\email_registration_username\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\email_registration\UsernameCleaner;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

/**
 * Display name hook implementations for email_registration_username.
 */
class EmailRegistrationUsernameDisplayNameHooks {

  /**
   * Constructs a new EmailRegistrationUsernameDisplayNameHooks object.
   *
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Closure $tokenClosure
   *   A closure that returns the token service. Avoid building it on
   *   every display name call because it is only needed in 'custom'
   *   mode.
   * @param \Drupal\email_registration\UsernameCleaner $usernameCleaner
   *   The username cleaner service.
   */
  public function __construct(
    protected AccountInterface $currentUser,
    protected ConfigFactoryInterface $configFactory,
    #[AutowireServiceClosure('token')]
    protected \Closure $tokenClosure,
    protected UsernameCleaner $usernameCleaner,
  ) {}

  /**
   * Implements hook_user_format_name_alter().
   *
   * @todo Discuss how we could (partially) cache the new name.
   */
  #[Hook('user_format_name_alter')]
  public function userFormatNameAlter(&$name, AccountInterface $account): void {
    // If the current user has the "View user email addresses" permission, do
    // not override and return early:
    if ($this->currentUser->hasPermission('view user email addresses')) {
      return;
    }
    $settings = $this->configFactory->get('email_registration_username.settings');
    // Override the display name, with the username_display_override_mode
    // given:
    $overrideMode = $settings->get('username_display_override_mode');
    switch ($overrideMode) {
      // Do not override:
      case 'disabled':
        return;

      // Override using the custom username_display_custom value:
      case 'custom':
        $customDisplayName = $settings->get('username_display_custom');
        $name = ($this->tokenClosure)()->replace($customDisplayName, ['user' => $account]);
        break;

      // For default or "email_registration" value, use the main module's
      // logic:
      default:
        // Only cleanup the mail address, if there is one (e.g. anonymous users
        // don't have one):
        if (!empty($account->getEmail())) {
          $name = $this->usernameCleaner->mailToUsername($account->getEmail());
        }
        break;
    }
  }

}
