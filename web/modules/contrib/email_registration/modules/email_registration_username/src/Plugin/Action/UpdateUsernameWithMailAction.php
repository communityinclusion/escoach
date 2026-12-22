<?php

declare(strict_types=1);

namespace Drupal\email_registration_username\Plugin\Action;

use Drupal\Core\Action\ActionBase;
use Drupal\Core\Action\Attribute\Action;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\email_registration\UsernameCleaner;
use Drupal\user\UserInterface;

/**
 * Auto username mail rename bulk action.
 *
 * Note, this action is replacing the "UpdateUsernameAction" action.
 */
#[Action(
  id: 'email_registration_update_username',
  label: new TranslatableMarkup('Update username (from email_registration)'),
  type: 'user',
)]
class UpdateUsernameWithMailAction extends ActionBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected UsernameCleaner $usernameCleaner,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public function execute($account = NULL): void {
    // Rename the given user:
    if (!empty($account) && $account instanceof UserInterface) {
      $account->setUsername($this->usernameCleaner->truncate($account->getEmail()));
      $account->save();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function access($object, ?AccountInterface $account = NULL, $return_as_object = FALSE) {
    /** @var \Drupal\user\UserInterface $object */
    $access = $object->status->access('edit', $account, TRUE)
      ->andIf($object->access('update', $account, TRUE));

    return $return_as_object ? $access : $access->isAllowed();
  }

}
