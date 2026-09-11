<?php

/**
 * Auto-updater for Automuse plugin
 *
 * Checks public GitHub Releases for plugin updates instead of WordPress.org.
 *
 * @package Automuse_Content
 */

if (!defined('ABSPATH')) {
    exit;
}

class Automuse_Auto_Updater
{

    private $plugin_slug;
    private $plugin_file;
    private $version;

    const RELEASES_API_URL = 'https://api.github.com/repos/btray900/wp-automuse/releases/latest';
    const PLUGIN_HOMEPAGE_URL = 'https://mobstacker.com/our-products/wp-auto-muse-pro/';
    const RELEASE_ASSET_PREFIX = 'wp-auto-muse-pro-';

    /**
     * Initialize the auto-updater
     */
    public function __construct($plugin_file, $version)
    {
        $this->plugin_slug = plugin_basename($plugin_file);
        $this->plugin_file = $plugin_file;
        $this->version = $version;

        // Hook into WordPress update system
        add_filter('pre_set_site_transient_update_plugins', array($this, 'check_for_update'));
        add_filter('plugins_api', array($this, 'plugin_info'), 10, 3);
    }

    /**
     * Check if an update is available
     */
    public function check_for_update($transient)
    {
        if (empty($transient->checked)) {
            return $transient;
        }

        $update_info = $this->get_update_info();

        if ($update_info && version_compare($this->version, $update_info->latest_version, '<')) {
            // Update available
            $plugin_data = array(
                'slug'        => dirname($this->plugin_slug),
                'plugin'      => $this->plugin_slug,
                'new_version' => $update_info->latest_version,
                'url'         => self::PLUGIN_HOMEPAGE_URL,
                'package'     => $update_info->download_url,
                'tested'      => $update_info->requires_wordpress,
                'requires_php' => $update_info->requires_php,
            );

            $transient->response[$this->plugin_slug] = (object) $plugin_data;
        }

        return $transient;
    }

    /**
     * Provide plugin information for the update screen
     */
    public function plugin_info($false, $action, $args)
    {
        if ($action !== 'plugin_information') {
            return $false;
        }

        if ($args->slug !== dirname($this->plugin_slug)) {
            return $false;
        }

        $update_info = $this->get_update_info();

        if (!$update_info) {
            return $false;
        }

        $info = new stdClass();
        $info->name = 'WP Auto Muse Pro';
        $info->slug = dirname($this->plugin_slug);
        $info->version = $update_info->latest_version;
        $plugin_url = self::PLUGIN_HOMEPAGE_URL;
        $info->author = '<a href="' . esc_url($plugin_url) . '">Mobstacker</a>';
        $info->homepage = $plugin_url;
        $info->requires = $update_info->requires_wordpress;
        $info->requires_php = $update_info->requires_php;
        $info->tested = $update_info->requires_wordpress;
        $info->download_link = $update_info->download_url;
        $info->sections = array(
            'description' => 'AI-powered content generation for WordPress',
            'changelog' => $update_info->changelog ?: 'See full changelog at mobstacker.com'
        );

        return $info;
    }

    /**
     * Get update information from the latest public GitHub Release.
     */
    private function get_update_info()
    {
        // Check if we're in dev environment (skip update checks)
        if ($this->is_dev_environment()) {
            return false;
        }

        // Cache the update check (12 hours)
        $cache_key = 'automuse_update_check';
        $cached = get_transient($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $response = wp_remote_get(self::RELEASES_API_URL, array(
            'headers' => array(
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'WP-Auto-Muse-Pro/' . $this->version,
            ),
            'timeout' => 10,
        ));

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return false;
        }

        $release = json_decode(wp_remote_retrieve_body($response));
        if (empty($release->tag_name) || empty($release->assets)) {
            return false;
        }

        $latest_version = ltrim($release->tag_name, 'v');
        $asset_name = self::RELEASE_ASSET_PREFIX . $latest_version . '.zip';
        $download_url = '';
        foreach ($release->assets as $asset) {
            if (!empty($asset->name) && $asset->name === $asset_name) {
                $download_url = $asset->browser_download_url;
                break;
            }
        }

        if (empty($download_url)) {
            return false;
        }

        $update_info = (object) array(
            'latest_version' => $latest_version,
            'download_url' => $download_url,
            'requires_php' => '7.4',
            'requires_wordpress' => '5.8',
            'changelog' => !empty($release->body) ? $release->body : '',
        );

        // Cache for 12 hours
        set_transient($cache_key, $update_info, 12 * HOUR_IN_SECONDS);

        return $update_info;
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
     * Force check for updates (clears cache)
     */
    public function force_check()
    {
        delete_transient('automuse_update_check');
        return $this->get_update_info();
    }
}
