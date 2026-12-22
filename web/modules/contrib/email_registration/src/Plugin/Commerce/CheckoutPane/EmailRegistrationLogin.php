<?php

declare(strict_types=1);

namespace Drupal\email_registration\Plugin\Commerce\CheckoutPane;

use Drupal\commerce_checkout\Attribute\CommerceCheckoutPane;
use Drupal\commerce_checkout\Plugin\Commerce\CheckoutFlow\CheckoutFlowInterface;
use Drupal\commerce_checkout\Plugin\Commerce\CheckoutPane\Login;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\email_registration\LoginMessages;
use Drupal\email_registration\UsernameGenerator;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides the email registration login pane.
 */
#[CommerceCheckoutPane(
  id: 'email_registration_login',
  label: new TranslatableMarkup('Login with email registration or continue as guest'),
  default_step: '_disabled',
)]
class EmailRegistrationLogin extends Login {

  /**
   * The login field setup and messages.
   */
  protected LoginMessages $loginMessages;

  /**
   * The username generator.
   */
  protected UsernameGenerator $usernameGenerator;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition, ?CheckoutFlowInterface $checkout_flow = NULL) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition, $checkout_flow);
    $instance->loginMessages = $container->get(LoginMessages::class);
    $instance->usernameGenerator = $container->get(UsernameGenerator::class);
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function buildPaneForm(array $pane_form, FormStateInterface $form_state, array &$complete_form) {
    $pane_form = parent::buildPaneForm($pane_form, $form_state, $complete_form);

    $this->loginMessages->alterNameElement($pane_form['returning_customer']['name'], $pane_form['returning_customer']['password'], $complete_form);

    $pane_form['register']['name']['#type'] = 'value';
    $pane_form['register']['name']['#value'] = $this->usernameGenerator->generateRandomUsername();
    $pane_form['register']['mail']['#title'] = $this->t('Email');

    return $pane_form;
  }

  /**
   * {@inheritdoc}
   */
  public function validatePaneForm(array &$pane_form, FormStateInterface $form_state, array &$complete_form): void {
    parent::validatePaneForm($pane_form, $form_state, $complete_form);

    $triggering_element = $form_state->getTriggeringElement();
    if (($triggering_element['#op'] ?? NULL) !== 'login') {
      return;
    }

    // Commerce's error messages refer to the username, and its password reset
    // URL contains the entered name, which may be an email address.
    $this->loginMessages->replaceCoreErrors($form_state, Url::fromRoute('user.pass')->toString());
  }

  /**
   * {@inheritDoc}
   */
  protected function canRegisterAfterCheckout() {
    // If the parent pane is enabled, return early:
    if (parent::canRegisterAfterCheckout()) {
      return TRUE;
    }
    $emailRegisterPane = $this->checkoutFlow->getPane('email_registration_completion_registration');
    return $emailRegisterPane->getStepId() != '_disabled';
  }

}
