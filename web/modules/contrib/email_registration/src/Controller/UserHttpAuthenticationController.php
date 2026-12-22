<?php

declare(strict_types=1);

namespace Drupal\email_registration\Controller;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\email_registration\LoginMessages;
use Drupal\user\Controller\UserAuthenticationController;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Adapts core HTTP login to login with an email address.
 *
 * Core login() finds the account through UserAuthenticationInterface, which
 * this module replaces to accept an email address. Core
 * getLoginFloodIdentifier() looks up the account by username only. With an
 * email address it finds no account, so only the IP-based limit applies. This
 * class looks up the flood identifier through lookupAccount() instead, and
 * adds the email address to the login response.
 *
 * @see \Drupal\user\Controller\UserAuthenticationController::getLoginFloodIdentifier()
 */
class UserHttpAuthenticationController extends UserAuthenticationController {

  /**
   * The login field setup and messages.
   */
  protected LoginMessages $loginMessages;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->loginMessages = $container->get(LoginMessages::class);
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function login(Request $request) {
    try {
      $response = parent::login($request);
    }
    catch (BadRequestHttpException $e) {
      if ($e->getMessage() !== LoginMessages::CORE_UNRECOGNIZED_HTTP_MESSAGE) {
        throw $e;
      }
      throw new BadRequestHttpException($this->loginMessages->unrecognizedHttp(), $e);
    }
    return $this->addMailToResponse($request, $response);
  }

  /**
   * Adds the email address to the current_user data of a login response.
   *
   * Keeps the response format that this module returned before it used core
   * HTTP login. Core returns the username, but not the email address.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The login request.
   * @param \Symfony\Component\HttpFoundation\Response $response
   *   The response of a successful login.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The response, with the email address if the user can view it.
   */
  protected function addMailToResponse(Request $request, Response $response): Response {
    // Core's login finalizer set the logged-in user entity on the current
    // user, so no load is needed.
    // @see \Drupal\user\LoginFinalizer::finalizeLogin()
    $current_user = $this->currentUser();
    $account = $current_user instanceof AccountProxyInterface ? $current_user->getAccount() : $current_user;
    // Use the same access check as core uses for the other fields.
    if (!$account instanceof UserInterface || !$account->get('mail')->access('view', $account)) {
      return $response;
    }
    $format = $this->getRequestFormat($request);
    $data = $this->serializer->decode((string) $response->getContent(), $format);
    $data['current_user']['mail'] = $account->getEmail();
    $response->setContent($this->serializer->encode($data, $format));
    return $response;
  }

  /**
   * {@inheritdoc}
   */
  protected function getLoginFloodIdentifier(Request $request, $username) {
    $account = $this->userAuth->lookupAccount($username);
    if (!$account) {
      return '';
    }
    return parent::getLoginFloodIdentifier($request, $account->getAccountName());
  }

}
