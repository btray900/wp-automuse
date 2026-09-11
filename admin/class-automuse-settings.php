<?php

/**
 * Settings Class
 */

class AUTOMUSE_Settings
{

    public function __construct()
    {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'add_settings_notices'));
        add_action('admin_init', array($this, 'mark_as_registered_if_credentials_saved'));
        add_action('wp_ajax_automuse_verify_credentials', array($this, 'ajax_verify_credentials'));
        add_action('wp_ajax_automuse_api_proxy', array($this, 'ajax_api_proxy'));
        add_action('wp_ajax_automuse_generate_content', array($this, 'ajax_generate_content'));
        add_action('wp_ajax_automuse_create_post', array($this, 'ajax_create_post'));
    }

    /**
     * Register plugin settings
     */
    public function register_settings()
    {
        register_setting('automuse_settings', AUTOMUSE_OPTION_SITE_ID);
        register_setting('automuse_settings', AUTOMUSE_OPTION_API_SECRET);
        register_setting('automuse_settings', AUTOMUSE_OPTION_POST_STATUS);
        register_setting('automuse_settings', AUTOMUSE_OPTION_POST_AUTHOR);
    }

    /**
     * Add success/failure notices when settings are saved
     */
    public function add_settings_notices()
    {
        // Check if settings were just updated
        if (isset($_GET['settings-updated']) && $_GET['settings-updated']) {
            // Add our custom success message
            add_settings_error(
                'automuse_settings',
                'automuse_message',
                __('Settings saved successfully!', 'automuse-content'),
                'success'
            );
        }
    }

    /**
     * Mark user as registered when they manually save valid credentials
     */
    public function mark_as_registered_if_credentials_saved()
    {
        // Only run when settings page form is submitted
        if (isset($_POST['option_page']) && $_POST['option_page'] === 'automuse_settings') {
            $site_id = get_option(AUTOMUSE_OPTION_SITE_ID, '');
            $api_secret = get_option(AUTOMUSE_OPTION_API_SECRET, '');

            // If both credentials are non-empty, mark as registered
            // This allows users who got credentials externally to bypass the welcome screen
            if (!empty($site_id) && !empty($api_secret)) {
                update_option(AUTOMUSE_OPTION_REGISTERED, true);
            }
        }
    }

    /**
     * AJAX: Verify API credentials
     */
    public function ajax_verify_credentials()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }

        $api = new AUTOMUSE_API();
        $result = $api->verify_credentials();

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success($result);
    }

    /**
     * AJAX: Secure API proxy
     * Allows making API calls without exposing credentials to client-side JavaScript
     */
    public function ajax_api_proxy()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        // Get request parameters
        $endpoint = isset($_POST['endpoint']) ? sanitize_text_field($_POST['endpoint']) : '';
        $method = isset($_POST['method']) ? strtoupper(sanitize_text_field($_POST['method'])) : 'GET';
        $data = isset($_POST['data']) ? $_POST['data'] : null;

        // Validate endpoint
        if (empty($endpoint)) {
            wp_send_json_error('Endpoint is required');
            return;
        }

        // Whitelist allowed methods
        $allowed_methods = array('GET', 'POST', 'PUT', 'PATCH', 'DELETE');
        if (!in_array($method, $allowed_methods)) {
            wp_send_json_error('Invalid HTTP method');
            return;
        }

        // Make API request
        $api = new AUTOMUSE_API();

        if ($method === 'GET') {
            $result = $api->get($endpoint);
        } elseif ($method === 'POST') {
            $result = $api->post($endpoint, $data);
        } elseif ($method === 'PUT') {
            $result = $api->put($endpoint, $data);
        } elseif ($method === 'PATCH') {
            $result = $api->patch($endpoint, $data);
        } elseif ($method === 'DELETE') {
            $result = $api->delete($endpoint);
        }

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
            return;
        }

        wp_send_json_success($result);
        wp_die(); // Ensure no further output
    }

    /**
     * AJAX: Generate content
     */
    public function ajax_generate_content()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
        }

        $schema = isset($_POST['schema']) ? json_decode(stripslashes($_POST['schema']), true) : null;

        if (!$schema) {
            wp_send_json_error('Invalid schema');
        }

        $api = new AUTOMUSE_API();
        $result = $api->generate_content($schema);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success($result);
    }

    /**
     * AJAX: Create WordPress post from generated content
     */
    public function ajax_create_post()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
        }

        $content_data = isset($_POST['content']) ? json_decode(stripslashes($_POST['content']), true) : null;
        // Use the configured post status from settings, fallback to 'draft'
        $default_status = get_option(AUTOMUSE_OPTION_POST_STATUS, 'draft');
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : $default_status;

        if (!$content_data) {
            wp_send_json_error('Invalid content data');
        }

        $post_id = AUTOMUSE_Content::create_post($content_data, $status);

        if (is_wp_error($post_id)) {
            wp_send_json_error($post_id->get_error_message());
        }

        wp_send_json_success(array(
            'post_id' => $post_id,
            'edit_url' => get_edit_post_link($post_id, 'raw'),
            'view_url' => get_permalink($post_id),
        ));
    }
}
