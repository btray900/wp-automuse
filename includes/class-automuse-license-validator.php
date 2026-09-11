<?php

/**
 * License validation for Automuse plugin
 *
 * Validates that the site is authorized to use the plugin license
 *
 * @package Automuse_Content
 */

if (!defined('ABSPATH')) {
    exit;
}

class Automuse_License_Validator
{

    private $api_handler;

    public function __construct()
    {
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-automuse-api.php';
        $this->api_handler = new Automuse_API();
    }

    /**
     * Validate license on plugin activation.
     *
     * Never blocks activation. If stale/invalid credentials are found they are
     * cleared so the user lands on the free-tier / registration UI instead of
     * hitting a fatal error.
     */
    public function validate_on_activation()
    {
        $site_id = get_option('automuse_site_id');
        $api_secret = get_option('automuse_api_secret');

        // Fresh install — no credentials yet, nothing to validate.
        if (empty($site_id) || empty($api_secret)) {
            return true;
        }

        // Dev environment — always allow.
        if ($this->is_dev_environment()) {
            return true;
        }

        // Attempt to validate existing credentials. If they are stale or
        // invalid (e.g. left over from a previous install), clear them so the
        // user starts with the free-tier registration flow rather than being
        // blocked from activating the plugin at all.
        $validation = $this->validate_license();

        if (!$validation || !$validation['valid']) {
            update_option('automuse_site_id', '');
            update_option('automuse_api_secret', '');
            update_option('automuse_registered', false);
            delete_transient('automuse_license_validation');
        }

        return true;
    }

    /**
     * Validate license with API
     */
    public function validate_license()
    {
        $site_id = get_option('automuse_site_id');
        $api_secret = get_option('automuse_api_secret');

        if (empty($site_id) || empty($api_secret)) {
            return array(
                'valid' => false,
                'message' => 'API credentials not configured'
            );
        }

        // Dev environment bypass
        if ($this->is_dev_environment()) {
            return array(
                'valid' => true,
                'message' => 'Development environment - validation bypassed',
                'tier' => 'dev'
            );
        }

        // Check cache first (1 hour)
        $cache_key = 'automuse_license_validation';
        $cached = get_transient($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        // Call license validation endpoint
        $endpoint = AUTOMUSE_API_URL . '/api/v1/license/validate';

        $response = wp_remote_post($endpoint, array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-Site-ID' => $site_id,
                'X-API-Secret' => $api_secret
            ),
            'body' => json_encode(array(
                'site_url' => get_site_url(),
                'plugin_version' => AUTOMUSE_VERSION
            )),
            'timeout' => 10
        ));

        if (is_wp_error($response)) {
            return array(
                'valid' => false,
                'message' => 'Could not connect to license server: ' . $response->get_error_message()
            );
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code !== 200) {
            return array(
                'valid' => false,
                'message' => isset($body['detail']) ? $body['detail'] : 'License validation failed'
            );
        }

        // Cache successful validation for 1 hour
        if (!empty($body['valid'])) {
            set_transient($cache_key, $body, HOUR_IN_SECONDS);
        }

        return $body;
    }

    /**
     * Check if license is valid
     */
    public function is_valid()
    {
        $validation = $this->validate_license();
        return !empty($validation['valid']);
    }

    /**
     * Get license tier
     */
    public function get_tier()
    {
        $validation = $this->validate_license();
        return isset($validation['tier']) ? $validation['tier'] : 'free';
    }

    /**
     * Display license status in admin
     */
    public function display_license_status()
    {
        $validation = $this->validate_license();

        if (empty($validation['valid'])) {
            echo '<div class="notice notice-error">';
            echo '<p><strong>Automuse License Error:</strong> ' . esc_html($validation['message']) . '</p>';
            echo '</div>';
        } else {
            $tier = isset($validation['tier']) ? $validation['tier'] : 'unknown';
            $expires = isset($validation['expires']) ? $validation['expires'] : null;

            echo '<div class="notice notice-success">';
            echo '<p><strong>Automuse License:</strong> Active (' . esc_html(ucfirst($tier)) . ' tier)';

            if ($expires) {
                echo ' - Expires: ' . esc_html(date('Y-m-d', strtotime($expires)));
            }

            echo '</p></div>';
        }
    }

    /**
     * Check if running in development environment
     */
    private function is_dev_environment()
    {
        $site_url = get_site_url();

        $dev_indicators = array(
            'localhost',
            '127.0.0.1',
            '172.16.',
            '172.17.',
            '172.18.',
            '192.168.',
            '10.',
            '.local',
            '.test',
            '.dev'
        );

        foreach ($dev_indicators as $indicator) {
            if (stripos($site_url, $indicator) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clear license cache
     */
    public function clear_cache()
    {
        delete_transient('automuse_license_validation');
    }
}
