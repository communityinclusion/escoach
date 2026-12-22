<?php

/**
 * @file
 * Partial database to mimic a 2.0.0-rc site with email_registration_username.
 *
 * Load after email_registration-2.0.0-rc-from-8.x-1.1.php. The 2.0.0 release
 * candidates store the settings without a langcode and include
 * email_registration_username_update_9001().
 */

declare(strict_types=1);

use Drupal\Core\Database\Database;

$connection = Database::getConnection();

// Enable the module and its dependency.
$extensions = unserialize($connection->select('config')
  ->fields('config', ['data'])
  ->condition('collection', '')
  ->condition('name', 'core.extension')
  ->execute()
  ->fetchField(), ['allowed_classes' => FALSE]);
$extensions['module']['token'] = 0;
$extensions['module']['email_registration_username'] = 0;
$connection->update('config')
  ->fields(['data' => serialize($extensions)])
  ->condition('collection', '')
  ->condition('name', 'core.extension')
  ->execute();

// Set the schema versions. token has no update functions.
foreach (['token' => 8000, 'email_registration_username' => 9001] as $module => $version) {
  $connection->merge('key_value')
    ->keys([
      'collection' => 'system.schema',
      'name' => $module,
    ])
    ->fields(['value' => serialize($version)])
    ->execute();
}

// The 2.0.0-rc default configuration.
$connection->merge('config')
  ->keys([
    'collection' => '',
    'name' => 'email_registration_username.settings',
  ])
  ->fields([
    'data' => serialize([
      'username_display_override_mode' => 'disabled',
      'username_display_custom' => '*******',
    ]),
  ])
  ->execute();
