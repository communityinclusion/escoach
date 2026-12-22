<?php

namespace Drupal\email_registration_username\Hook;

use Drupal\Component\Plugin\PluginManagerInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Help hook implementations for email_registration_username.
 */
class EmailRegistrationUsernameHelpHooks {

  /**
   * Constructs a new EmailRegistrationUsernameHelpHooks object.
   *
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Component\Plugin\PluginManagerInterface|null $filterManager
   *   The filter plugin manager, if the filter module is installed.
   */
  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'plugin.manager.filter')]
    protected ?PluginManagerInterface $filterManager = NULL,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help($route_name, RouteMatchInterface $route_match) {
    if ($route_name === 'help.page.email_registration_username') {
      $text = file_get_contents(dirname(__DIR__, 2) . '/README.md');
      if (!$this->filterManager instanceof PluginManagerInterface || !$this->moduleHandler->moduleExists('markdown')) {
        return '<pre>' . Html::escape($text) . '</pre>';
      }
      // Use the Markdown filter to render the README.
      $settings = $this->configFactory->get('markdown.settings')->getRawData();
      $config = ['settings' => $settings];
      $filter = $this->filterManager->createInstance('markdown', $config);
      return $filter->process($text, 'en');
    }
    return NULL;
  }

}
