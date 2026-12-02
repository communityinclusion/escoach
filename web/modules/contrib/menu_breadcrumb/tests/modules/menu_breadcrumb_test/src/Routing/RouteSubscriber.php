<?php

declare(strict_types=1);

namespace Drupal\menu_breadcrumb_test\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Adds a non-internal default parameter to the taxonomy term route.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection): void {
    if ($route = $collection->get('entity.taxonomy_term.canonical')) {
      $route->setDefault('mb_test_view', 'test_view');
    }
  }

}
