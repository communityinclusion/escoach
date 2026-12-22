<?php

/**
 * @file
 * Legacy preprocessors of the Superfish module.
 *
 * Kept for backwards compatibility with Drupal versions that do not support
 * "initial preprocess" callbacks in theme hook definitions (< 11.2.0), and
 * with any external code still calling the legacy function names directly.
 */

use Drupal\superfish\Hook\ThemeHooks;

/**
 * Prepares variables for the Superfish menu template.
 *
 * @param array $variables
 *   An associative array containing:
 *   - element: An associative array containing the properties of the element.
 *     Properties used: #menu_name, #html_id, #settings, #tree
 *     - menu_name: Unique menu identifier.
 *     - html_id: Unique HTML ID.
 *     - settings: Menu block settings.
 *     - tree: The menu tree.
 *
 * @see superfish.html.twig
 * @see \Drupal\superfish\Hook\ThemeHooks::preprocessSuperfish()
 */
function template_preprocess_superfish(array &$variables): void {
  \Drupal::service(ThemeHooks::class)->preprocessSuperfish($variables);
}

/**
 * Prepares variables for Superfish menu items templates.
 *
 * @param array $variables
 *   An associative array containing:
 *   - element: An associative array containing the properties of the element.
 *     Properties used: #tree, #settings, #cloned_parent
 *     - tree: The menu tree.
 *     - menu_name: Unique menu identifier.
 *     - settings: Block settings
 *     - cloned_parent: Cloned sub-menu parent link.
 *
 * @see superfish-menu-items.html.twig
 * @see \Drupal\superfish\Hook\ThemeHooks::preprocessSuperfishMenuItems()
 */
function template_preprocess_superfish_menu_items(array &$variables): void {
  \Drupal::service(ThemeHooks::class)->preprocessSuperfishMenuItems($variables);
}
