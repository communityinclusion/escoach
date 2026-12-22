<?php

/**
 * @file
 * Post update functions for Geofield.
 */

/**
 * Rebuild the container to register the new geofield.service service.
 */
function geofield_post_update_register_geofield_service(): void {
  // Empty post update: running it rebuilds the container, so that the views
  // handlers can use the geofield.service service.
}
