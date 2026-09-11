<?php

/**
 * WP Auto Muse Pro REST API
 * Handles REST API endpoints for post generation
 *
 * @package WP_AutoMuse_Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

class AUTOMUSE_Rest_API
{
    /**
     * Constructor
     */
    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    /**
     * Register REST API routes
     */
    public function register_routes()
    {
        register_rest_route('automuse/v1', '/generate-post', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'generate_post'),
            'permission_callback' => array($this, 'verify_api_secret'),
        ));
    }

    /**
     * Verify API secret from header
     * Accepts both plain text and SHA-256 hashed secrets
     */
    public function verify_api_secret($request)
    {
        $api_secret = $request->get_header('X-API-Secret');

        if (empty($api_secret)) {
            return new WP_Error(
                'missing_api_secret',
                'API secret is required',
                array('status' => 401)
            );
        }

        // Get stored plain text API secret from options
        $stored_secret = get_option(AUTOMUSE_OPTION_API_SECRET);

        // Check if provided secret matches plain text OR hashed version
        // (FastAPI sends hashed, WordPress plugins send plain text)
        $hashed_secret = hash('sha256', $stored_secret);

        if ($api_secret !== $stored_secret && $api_secret !== $hashed_secret) {
            return new WP_Error(
                'invalid_api_secret',
                'Invalid API secret',
                array('status' => 401)
            );
        }

        return true;
    }

    /**
     * Generate a post via REST API
     */
    public function generate_post($request)
    {
        $params = $request->get_json_params();
        $config_id = isset($params['config_id']) ? intval($params['config_id']) : 0;
        $is_manual = isset($params['is_manual']) ? (bool)$params['is_manual'] : false;

        if (!$config_id) {
            return new WP_Error(
                'missing_config_id',
                'Configuration ID is required',
                array('status' => 400)
            );
        }

        $api = new AUTOMUSE_API();
        $content_handler = new AUTOMUSE_Content();

        // Get the saved config
        $config_response = $api->get("/premium/configs/{$config_id}");

        if (is_wp_error($config_response)) {
            return new WP_Error(
                'config_fetch_failed',
                'Failed to fetch configuration: ' . $config_response->get_error_message(),
                array('status' => 500)
            );
        }

        if (!$config_response) {
            return new WP_Error(
                'config_not_found',
                'Configuration not found',
                array('status' => 404)
            );
        }

        // Build request data from config
        $request_data = array(
            'adverbs' => $config_response['adverbs'] ?? array(),
            'nouns' => $config_response['nouns'] ?? array(),
            'realms' => $config_response['realms'] ?? array(),
            'generation_source' => $is_manual ? 'manual' : 'scheduled',
        );

        // Generate content
        $response = $api->post('/content/generate', $request_data);

        // Check for API error
        if (is_wp_error($response)) {
            return new WP_Error(
                'generation_failed',
                'Failed to generate content: ' . $response->get_error_message(),
                array('status' => 500)
            );
        }

        if (!$response || empty($response['title'])) {
            return new WP_Error(
                'invalid_response',
                'Invalid response from content generation',
                array('status' => 500)
            );
        }

        // Get post status from settings
        $status = get_option(AUTOMUSE_OPTION_POST_STATUS, 'draft');

        // Create the post
        $post_id = $content_handler->create_post($response, $status);

        if (!$post_id) {
            return new WP_Error(
                'post_creation_failed',
                'Failed to create post in WordPress',
                array('status' => 500)
            );
        }

        // Mark as manual post if applicable
        if ($is_manual) {
            add_post_meta($post_id, 'automuse_manual', true);
        }
        add_post_meta($post_id, 'automuse_config_id', $config_id);

        // Return success response
        return new WP_REST_Response(array(
            'success' => true,
            'post_id' => $post_id,
            'post_url' => get_permalink($post_id),
            'title' => $response['title'],
            'status' => $status,
        ), 200);
    }
}
