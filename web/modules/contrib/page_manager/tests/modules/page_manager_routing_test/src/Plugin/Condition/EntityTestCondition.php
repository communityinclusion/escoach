<?php

namespace Drupal\page_manager_routing_test\Plugin\Condition;

use Drupal\Core\Condition\Attribute\Condition;
use Drupal\Core\Condition\ConditionPluginBase;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Test Plugin for entity conditions.
 */
#[Condition(
  id: 'page_manager_routing_test__entity_test',
  label: new TranslatableMarkup('Entity Test'),
  context_definitions: [
    'entity_test' => new EntityContextDefinition('entity:entity_test'),
  ],
)]
class EntityTestCondition extends ConditionPluginBase {

  /**
   * {@inheritdoc}
   */
  public function evaluate() {
    return (bool) $this->getContext('entity_test');
  }

  /**
   * {@inheritdoc}
   */
  public function summary() {
    return '';
  }

}
