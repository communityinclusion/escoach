<?php

namespace Drupal\token_custom\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBundleBase;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\token_custom\TokenCustomTypeInterface;

/**
 * Defines the Custom Token Type configuration entity.
 *
 * @ConfigEntityType(
 *   id = "token_custom_type",
 *   label = @Translation("Custom Token Type"),
 *   handlers = {
 *     "form" = {
 *       "add" = "Drupal\token_custom\Form\TokenCustomTypeForm",
 *       "edit" = "Drupal\token_custom\Form\TokenCustomTypeForm",
 *       "default" = "Drupal\token_custom\Form\TokenCustomTypeForm",
 *       "delete" = "Drupal\token_custom\Form\TokenCustomTypeDeleteForm"
 *     },
 *     "list_builder" = "Drupal\token_custom\TokenCustomTypeListBuilder",
 *     "route_provider" = {
 *       "html" = "Drupal\Core\Entity\Routing\DefaultHtmlRouteProvider",
 *     }
 *   },
 *   admin_permission = "administer custom token types",
 *   config_prefix = "type",
 *   bundle_of = "token_custom",
 *   revisionable = FALSE,
 *   translatable = FALSE,
 *   entity_keys = {
 *     "id" = "machineName",
 *     "label" = "name"
 *   },
 *   config_export = {
 *     "machineName",
 *     "name",
 *     "description",
 *   },
 *   links = {
 *     "add-form" = "/admin/structure/token-custom/type/add",
 *     "edit-form" = "/admin/structure/token-custom/type/manage/{token_custom_type}/edit",
 *     "delete-form" = "/admin/structure/token-custom/type/manage/{token_custom_type}/delete",
 *     "collection" = "/admin/structure/token-custom/type",
 *     "canonical" = "/admin/structure/token-custom/type/manage/{token_custom_type}/edit",
 *   }
 * )
 */
class TokenCustomType extends ConfigEntityBundleBase implements TokenCustomTypeInterface {

  /**
   * The machine name of this media bundle.
   *
   * @var string
   */
  public $machineName;

  /**
   * The human-readable name of the media bundle.
   *
   * @var string
   */
  public $name;

  /**
   * A brief description of this media bundle.
   *
   * @var string
   */
  public $description;

  /**
   * {@inheritdoc}
   */
  public function id() {
    return $this->machineName;
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->description;
  }

  /**
   * {@inheritdoc}
   */
  public function setDescription($description) {
    $this->description = $description;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(EntityStorageInterface $storage, $update = TRUE) {
    parent::postSave($storage, $update);

    drupal_static_reset('token_custom_type_allowlist');
    // Make new and changed token types available in the token info.
    \Drupal::token()->resetInfo();
  }

  /**
   * {@inheritdoc}
   */
  public static function postDelete(EntityStorageInterface $storage, array $entities) {
    parent::postDelete($storage, $entities);

    drupal_static_reset('token_custom_type_allowlist');
    \Drupal::token()->resetInfo();
  }

}
