<?php

/**
 * API Communication Class
 * Handles all communication with the backend API
 */

class AUTOMUSE_API
{

    private $site_id;
    private $api_secret;
    private $api_url;

    public function __construct()
    {
        $this->site_id = get_option(AUTOMUSE_OPTION_SITE_ID, '');
        $this->api_secret = get_option(AUTOMUSE_OPTION_API_SECRET, '');
        $this->api_url = AUTOMUSE_API_URL . '/api/v1';
    }

    /**
     * Verify API credentials
     */
    public function verify_credentials()
    {
        if (empty($this->site_id) || empty($this->api_secret)) {
            return new WP_Error('missing_credentials', 'Site ID and API Secret are required');
        }

        $url = $this->api_url . '/auth/verify';

        $response = wp_remote_get($url, array(
            'timeout' => 15,
            'headers' => array(
                AUTOMUSE_HEADER_SITE_ID => $this->site_id,
                AUTOMUSE_HEADER_API_SECRET => $this->api_secret,
            ),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (wp_remote_retrieve_response_code($response) !== 200) {
            return new WP_Error('api_error', $data['detail'] ?? 'API verification failed');
        }

        return $data;
    }

    /**
     * Generate content using the API
     *
     * @param array $schema The content generation schema
     * @param string $generation_source 'manual' or 'scheduled' - defaults to 'manual'
     */
    public function generate_content($schema, $generation_source = 'manual')
    {
        if (empty($this->site_id) || empty($this->api_secret)) {
            return new WP_Error('missing_credentials', 'Site ID and API Secret are required');
        }

        $url = $this->api_url . '/content/generate';

        // Add generation_source to schema if not already set
        if (!isset($schema['generation_source'])) {
            $schema['generation_source'] = $generation_source;
        }

        $response = wp_remote_post($url, array(
            'timeout' => 90,
            'headers' => array(
                'Content-Type' => 'application/json',
                AUTOMUSE_HEADER_SITE_ID => $this->site_id,
                AUTOMUSE_HEADER_API_SECRET => $this->api_secret,
            ),
            'body' => json_encode($schema),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            $error_msg = $data['detail'] ?? 'Content generation failed';
            return new WP_Error('api_error', $error_msg);
        }

        return $data;
    }

    /**
     * Make a generic GET request to the API
     */
    public function get($endpoint)
    {
        if (empty($this->site_id) || empty($this->api_secret)) {
            return new WP_Error('missing_credentials', 'Site ID and API Secret are required');
        }

        $url = $this->api_url . $endpoint;

        $response = wp_remote_get($url, array(
            'timeout' => 15,
            'headers' => array(
                AUTOMUSE_HEADER_SITE_ID => $this->site_id,
                AUTOMUSE_HEADER_API_SECRET => $this->api_secret,
            ),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            $error_msg = $data['detail'] ?? 'API request failed';
            return new WP_Error('api_error', $error_msg);
        }

        return $data;
    }

    /**
     * Make a generic POST request to the API
     */
    public function post($endpoint, $data = array())
    {
        if (empty($this->site_id) || empty($this->api_secret)) {
            return new WP_Error('missing_credentials', 'Site ID and API Secret are required');
        }

        $url = $this->api_url . $endpoint;

        $response = wp_remote_post($url, array(
            'timeout' => 90,
            'headers' => array(
                'Content-Type' => 'application/json',
                AUTOMUSE_HEADER_SITE_ID => $this->site_id,
                AUTOMUSE_HEADER_API_SECRET => $this->api_secret,
            ),
            'body' => json_encode($data),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200 && $status_code !== 201) {
            $error_msg = $data['detail'] ?? 'API request failed';
            return new WP_Error('api_error', $error_msg);
        }

        return $data;
    }

    /**
     * Make a generic PUT request to the API
     */
    public function put($endpoint, $data = array())
    {
        if (empty($this->site_id) || empty($this->api_secret)) {
            return new WP_Error('missing_credentials', 'Site ID and API Secret are required');
        }

        $url = $this->api_url . $endpoint;

        $response = wp_remote_request($url, array(
            'method' => 'PUT',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                AUTOMUSE_HEADER_SITE_ID => $this->site_id,
                AUTOMUSE_HEADER_API_SECRET => $this->api_secret,
            ),
            'body' => json_encode($data),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code < 200 || $status_code >= 300) {
            $error_msg = $data['detail'] ?? 'API request failed';
            return new WP_Error('api_error', $error_msg);
        }

        return $data;
    }

    /**
     * Make a generic PATCH request to the API
     */
    public function patch($endpoint, $data = array())
    {
        if (empty($this->site_id) || empty($this->api_secret)) {
            return new WP_Error('missing_credentials', 'Site ID and API Secret are required');
        }

        $url = $this->api_url . $endpoint;

        $response = wp_remote_request($url, array(
            'method' => 'PATCH',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                AUTOMUSE_HEADER_SITE_ID => $this->site_id,
                AUTOMUSE_HEADER_API_SECRET => $this->api_secret,
            ),
            'body' => json_encode($data),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code < 200 || $status_code >= 300) {
            $error_msg = $data['detail'] ?? 'API request failed';
            return new WP_Error('api_error', $error_msg);
        }

        return $data;
    }

    /**
     * Make a generic DELETE request to the API
     */
    public function delete($endpoint)
    {
        if (empty($this->site_id) || empty($this->api_secret)) {
            return new WP_Error('missing_credentials', 'Site ID and API Secret are required');
        }

        $url = $this->api_url . $endpoint;

        $response = wp_remote_request($url, array(
            'method' => 'DELETE',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                AUTOMUSE_HEADER_SITE_ID => $this->site_id,
                AUTOMUSE_HEADER_API_SECRET => $this->api_secret,
            ),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code < 200 || $status_code >= 300) {
            $error_msg = $data['detail'] ?? 'API request failed';
            return new WP_Error('api_error', $error_msg);
        }

        return $data;
    }
}
