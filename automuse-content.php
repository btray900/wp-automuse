<?php

/**
 * Plugin Name: WP Auto Muse Pro
 * Plugin URI: https://mobstacker.com
 * Description: Automagically stage or supplement your content with AI-powered posts, users, and comments.
 * Version: 2.6.7
 * Author: Mobstacker, LLC
 * Author URI: https://mobstacker.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: automuse-content
 * Domain Path: /languages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

define('AUTOMUSE_VERSION', '2.6.7');
define('AUTOMUSE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AUTOMUSE_PLUGIN_URL', plugin_dir_url(__FILE__));

// Debug mode - shows testing buttons on Schedules tab
// Set to false before pushing to WordPress repository
define('AUTOMUSE_DEBUG_MODE', false);

// Global Constants - API & Database Field Names
define('AUTOMUSE_HEADER_SITE_ID', 'X-Site-ID');
define('AUTOMUSE_HEADER_API_SECRET', 'X-API-Secret');
define('AUTOMUSE_FIELD_SITE_ID', 'site_id');
define('AUTOMUSE_FIELD_API_SECRET', 'api_secret');
define('AUTOMUSE_DEFAULT_SECRET_MESSAGE', 'Register for free to get your API secret');

// WordPress Option Names
define('AUTOMUSE_OPTION_SITE_ID', 'automuse_site_id');
define('AUTOMUSE_OPTION_API_SECRET', 'automuse_api_secret');
define('AUTOMUSE_OPTION_POST_STATUS', 'automuse_default_post_status');
define('AUTOMUSE_OPTION_POST_AUTHOR', 'automuse_default_post_author');
define('AUTOMUSE_OPTION_REGISTERED', 'automuse_registered'); // Tracks if user completed registration

// API URL - Defaults to production, can be overridden in wp-config.php or mu-plugins
// Dev environment: Mount a mu-plugin that defines AUTOMUSE_API_URL before this loads
// Production: Uses default https URL below
if (!defined('AUTOMUSE_API_URL')) {
    define('AUTOMUSE_API_URL', 'https://automuse-api.mobstacker.com');
}

/**
 * Plugin activation hook
 */
function automuse_activate()
{
    // Validate license on activation — clears stale credentials if invalid,
    // never blocks activation (new users always land on free-tier UI).
    require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-license-validator.php';
    $license_validator = new Automuse_License_Validator();
    $license_validator->validate_on_activation();

    // Set default options if not set
    // Leave site_id and api_secret empty - they'll be populated via welcome screen registration
    if (get_option(AUTOMUSE_OPTION_SITE_ID) === false) {
        update_option(AUTOMUSE_OPTION_SITE_ID, '');
    }

    if (get_option(AUTOMUSE_OPTION_API_SECRET) === false) {
        update_option(AUTOMUSE_OPTION_API_SECRET, '');
    }

    if (get_option(AUTOMUSE_OPTION_REGISTERED) === false) {
        update_option(AUTOMUSE_OPTION_REGISTERED, false);
    }

    if (get_option(AUTOMUSE_OPTION_POST_STATUS) === false) {
        update_option(AUTOMUSE_OPTION_POST_STATUS, 'draft');
    }

    if (get_option(AUTOMUSE_OPTION_POST_AUTHOR) === false) {
        update_option(AUTOMUSE_OPTION_POST_AUTHOR, 'admin');
    }
}
register_activation_hook(__FILE__, 'automuse_activate');

/**
 * Plugin deactivation hook
 */
function automuse_deactivate()
{
    // Clean up scheduled events if any
}
register_deactivation_hook(__FILE__, 'automuse_deactivate');

// Include required files
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-api.php';
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-content.php';
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-comments.php';
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-scheduler.php';
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-user-sync.php';
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-rest-api.php';
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-license-validator.php';
require_once AUTOMUSE_PLUGIN_DIR . 'includes/class-automuse-auto-updater.php';
require_once AUTOMUSE_PLUGIN_DIR . 'admin/class-automuse-admin.php';
require_once AUTOMUSE_PLUGIN_DIR . 'admin/class-automuse-settings.php';

// Initialize auto-updater
new Automuse_Auto_Updater(__FILE__, AUTOMUSE_VERSION);

/**
 * Initialize the plugin
 */
function automuse_init()
{
    // Initialize scheduler (always runs)
    AUTOMUSE_Scheduler::instance();

    // Initialize REST API
    new AUTOMUSE_Rest_API();

    // Initialize admin interface
    if (is_admin()) {
        new AUTOMUSE_Admin();
        new AUTOMUSE_Settings();
    }
}
add_action('plugins_loaded', 'automuse_init');
