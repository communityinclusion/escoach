<?php

/**
 * @file
 * Partial database to mimic a 2.0.0-rc site that was updated from 8.x-1.1.
 *
 * Load after email_registration-8.x-1.4.php. During the update from 8.x-1.1
 * to a 2.0.0 release candidate, email_registration_update_9001() ran first.
 * Then the post update that 8.x-1.2 added ran for the first time and set
 * "require_username_on_registration" again. The 8.x-1.4 fixture already
 * stores the setting and records the post update as run, so only the schema
 * version differs.
 */

declare(strict_types=1);

use Drupal\Core\Database\Database;

$connection = Database::getConnection();

$connection->merge('key_value')
  ->keys([
    'collection' => 'system.schema',
    'name' => 'email_registration',
  ])
  ->fields(['value' => serialize(9001)])
  ->execute();
