<?php

namespace Drupal\page_manager_test\Hook;

use Drupal\Core\Block\BlockPluginInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for page_manager_test.
 */
class PageManagerTestHooks {

  /**
   * Implements hook_block_view_alter().
   */
  #[Hook('block_view_alter')]
  public function blockViewAlter(array &$build, BlockPluginInterface $block) {
    $label = $build['#configuration']['label'];
    if ($label == 'Label to be altered') {
      // Change the block label for PageManagerAdminTest::doTestAlterBlock().
      $build['#configuration']['label'] = 'Altered label';
    }
  }

}
