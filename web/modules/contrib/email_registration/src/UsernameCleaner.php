<?php

declare(strict_types=1);

namespace Drupal\email_registration;

use Drupal\Core\Database\Connection;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\user\UserInterface;

/**
 * Cleans up, truncates, and deduplicates usernames.
 *
 * Class methods expect input that has already passed core's username or email
 * validation, as on the /user/register and /admin/people/create forms. Code
 * that creates users programmatically should validate the name or email first.
 */
class UsernameCleaner {

  use StringTranslationTrait;

  public function __construct(
    protected Connection $database,
  ) {}

  /**
   * Cleans up a username.
   *
   * Strips illegal characters and leading and trailing spaces, converts other
   * series of whitespace to a single underscore, and shortens the name so that
   * self::makeUnique() can still append a suffix.
   *
   * @param string $name
   *   The username to clean up.
   *
   * @return string
   *   The cleaned up username, or a default name if nothing is left.
   */
  public function cleanup(string $name): string {
    // preg_replace() returns NULL on a PCRE error. Treat NULL as an empty
    // name.
    $name = preg_replace('/[^\x{80}-\x{F7} a-zA-Z0-9@_.\'-]/', '', $name) ?? '';
    $name = trim($name);
    $name = preg_replace('/\s+/', '_', $name) ?? '';
    if ($name === '') {
      $name = (string) $this->t('user');
    }
    // Leave room for the suffix that self::makeUnique() appends.
    if (mb_strlen($name) > UserInterface::USERNAME_MAX_LENGTH - 10) {
      $name = mb_substr($name, 0, UserInterface::USERNAME_MAX_LENGTH - 11);
    }
    return $name;
  }

  /**
   * Truncates a username to the maximum allowed length.
   *
   * @param string $name
   *   The username to truncate.
   *
   * @return string
   *   The username, truncated to UserInterface::USERNAME_MAX_LENGTH if needed.
   *
   * @see \Drupal\user\UserInterface::USERNAME_MAX_LENGTH
   */
  public function truncate(string $name): string {
    return mb_substr($name, 0, UserInterface::USERNAME_MAX_LENGTH);
  }

  /**
   * Converts an email address to a cleaned up username.
   *
   * Strips everything from the "@" on, then runs self::cleanup().
   *
   * @param string $mail
   *   The email address.
   *
   * @return string
   *   The cleaned up local part of the email address.
   */
  public function mailToUsername(string $mail): string {
    return $this->cleanup(preg_replace('/@.*$/', '', $mail) ?? '');
  }

  /**
   * Makes a username unique.
   *
   * Appends "_1", "_2", and so on until no other account uses the name.
   * Whether the comparison is case-sensitive depends on the database.
   *
   * @param string $name
   *   The username to start from.
   * @param int $uid
   *   (optional) The ID of the account being renamed, so that its own current
   *   name does not count as a duplicate. Pass 0 for new accounts.
   *
   * @return string
   *   A username that no other account uses.
   */
  public function makeUnique(string $name, int $uid = 0): string {
    // Iterate until we find a unique name.
    $i = 0;
    do {
      $candidate = $i === 0 ? $name : $name . '_' . $i;
      $found = $this->database->queryRange('SELECT [uid] FROM {users_field_data} WHERE [uid] <> :uid AND [name] = :name', 0, 1, [
        ':uid' => $uid,
        ':name' => $candidate,
      ])->fetchField();
      $i++;
    } while ($found !== FALSE);

    return $candidate;
  }

}
