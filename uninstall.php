<?php

/**
 * Runs when the plugin is deleted from the WordPress Plugins screen.
 * Cleans up all options so a fresh install starts with a blank slate.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('automuse_site_id');
delete_option('automuse_api_secret');
delete_option('automuse_default_post_status');
delete_option('automuse_default_post_author');
delete_option('automuse_registered');

delete_transient('automuse_license_validation');
