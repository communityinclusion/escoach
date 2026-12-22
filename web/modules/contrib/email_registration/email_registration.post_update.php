<?php

/**
 * @file
 * Post update functions for Email Registration module.
 */

declare(strict_types=1);

/**
 * Do not add the removed "require_username_on_registration" config.
 */
function email_registration_post_update_require_username_on_registration(): void {
  // 8.x-1.2 added this post update to set the setting. 2.x removed the
  // setting, and email_registration_update_9001() and
  // email_registration_update_9002() remove it before post updates run.
  // Keep this empty function so that sites updating from 8.x-1.0 or 8.x-1.1
  // record it as run and never add the setting back.
}
