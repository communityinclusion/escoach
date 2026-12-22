<?php

declare(strict_types=1);

namespace Drupal\email_registration\Commerce;

use Drupal\commerce\CredentialsCheckFlood as CommerceCredentialsCheckFlood;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\user\UserAuthenticationInterface;

/**
 * Applies the Commerce per-account flood limit to login with an email address.
 *
 * Commerce looks up the flood identifier by username only. With an email
 * address it finds no account, so only the IP-based limit applies. This class
 * looks up the account through lookupAccount() first.
 *
 * Replaces the commerce.credentials_check_flood service class when Commerce
 * is installed.
 *
 * @see \Drupal\email_registration\EmailRegistrationServiceProvider::alter()
 * @see \Drupal\commerce\CredentialsCheckFlood::getAccountIdentifier()
 */
class CredentialsCheckFlood extends CommerceCredentialsCheckFlood {

  public function __construct(
    FloodInterface $flood,
    EntityTypeManagerInterface $entity_type_manager,
    ConfigFactoryInterface $config_factory,
    protected UserAuthenticationInterface $userAuth,
  ) {
    parent::__construct($flood, $entity_type_manager, $config_factory);
  }

  /**
   * {@inheritdoc}
   */
  protected function getAccountIdentifier($ip, $name) {
    $account = $this->userAuth->lookupAccount($name);
    // Fall back to the username lookup. Commerce clears flood events with the
    // account name, which lookupAccount() does not find when username login
    // is disabled.
    return parent::getAccountIdentifier($ip, $account ? $account->getAccountName() : $name);
  }

}
