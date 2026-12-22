<?php

/**
 * @file
 * Partial database to mimic a site with email_registration 8.x-1.4 installed.
 *
 * Load after email_registration-8.x-1.1.php. 8.x-1.2 added the
 * "require_username_on_registration" setting and the post update that sets
 * it. 8.x-1.4 has no further update functions.
 */

declare(strict_types=1);

use Drupal\Core\Database\Database;

$connection = Database::getConnection();

// The 8.x-1.4 configuration.
$connection->merge('config')
  ->keys([
    'collection' => '',
    'name' => 'email_registration.settings',
  ])
  ->fields([
    'data' => serialize([
      'login_with_username' => FALSE,
      'require_username_on_registration' => FALSE,
    ]),
  ])
  ->execute();

// Record the post update as run.
$existing_updates = unserialize($connection->select('key_value')
  ->fields('key_value', ['value'])
  ->condition('collection', 'post_update')
  ->condition('name', 'existing_updates')
  ->execute()
  ->fetchField(), ['allowed_classes' => FALSE]);
$existing_updates[] = 'email_registration_post_update_require_username_on_registration';
$connection->update('key_value')
  ->fields(['value' => serialize($existing_updates)])
  ->condition('collection', 'post_update')
  ->condition('name', 'existing_updates')
  ->execute();
