<?php

declare(strict_types=1);

namespace Drupal\email_registration;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\email_registration\Commerce\CredentialsCheckFlood;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Defines a new registration service provider.
 */
class EmailRegistrationServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    // Replace the core authentication service with our version
    // which supports authorization through email.
    // Pass the added constructor argument by name. Drupal 11 lists the core
    // arguments explicitly, and Drupal 12 autowires them.
    $container->getDefinition('user.auth')
      ->setClass(UserAuthentication::class)
      ->setArgument('$loginMessages', new Reference(LoginMessages::class));

    // Apply the Commerce per-account flood limit to login with an email
    // address.
    if ($container->hasDefinition('commerce.credentials_check_flood')) {
      $container->getDefinition('commerce.credentials_check_flood')
        ->setClass(CredentialsCheckFlood::class)
        ->setArgument('$userAuth', new Reference('user.auth'));
    }
  }

}
