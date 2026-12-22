<?php

/**
 * @file
 * Partial database to mimic a site with email_registration 8.x-1.1 installed.
 *
 * Load after a core database dump.
 */

declare(strict_types=1);

use Drupal\Core\Database\Database;

$connection = Database::getConnection();

// Enable the module.
$extensions = unserialize($connection->select('config')
  ->fields('config', ['data'])
  ->condition('collection', '')
  ->condition('name', 'core.extension')
  ->execute()
  ->fetchField(), ['allowed_classes' => FALSE]);
$extensions['module']['email_registration'] = 0;
$connection->update('config')
  ->fields(['data' => serialize($extensions)])
  ->condition('collection', '')
  ->condition('name', 'core.extension')
  ->execute();

// Set the schema version. 8.x-1.1 includes email_registration_update_8100().
$connection->merge('key_value')
  ->keys([
    'collection' => 'system.schema',
    'name' => 'email_registration',
  ])
  ->fields(['value' => serialize(8100)])
  ->execute();

// The 8.x-1.1 default configuration.
$connection->merge('config')
  ->keys([
    'collection' => '',
    'name' => 'email_registration.settings',
  ])
  ->fields([
    'data' => serialize([
      'login_with_username' => FALSE,
    ]),
  ])
  ->execute();
