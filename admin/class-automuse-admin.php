<?php

/**
 * Admin Interface Class
 */

class AUTOMUSE_Admin
{

    public function __construct()
    {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // AJAX handlers
        add_action('wp_ajax_automuse_trigger_comments', array($this, 'ajax_trigger_comments'));
        add_action('wp_ajax_automuse_manual_generate_comments', array($this, 'ajax_manual_generate_comments'));
        add_action('wp_ajax_automuse_get_published_posts', array($this, 'ajax_get_published_posts'));
        add_action('wp_ajax_automuse_create_users', array($this, 'ajax_create_users'));
        add_action('wp_ajax_automuse_save_credentials', array($this, 'ajax_save_credentials'));
        add_action('wp_ajax_automuse_verify_user_sync', array($this, 'ajax_verify_user_sync'));
        add_action('wp_ajax_automuse_get_subscription', array($this, 'ajax_get_subscription'));
        add_action('wp_ajax_automuse_create_checkout', array($this, 'ajax_create_checkout'));
        add_action('wp_ajax_automuse_create_portal', array($this, 'ajax_create_portal'));
    }

    /**
     * Add admin menu pages
     */
    public function add_admin_menu()
    {
        // SVG icon: colorful feather quill pen drawing a squiggly line
        $icon_svg = 'data:image/svg+xml;base64,' . base64_encode('
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
                <defs>
                    <linearGradient id="featherGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" style="stop-color:#8B5CF6;stop-opacity:1" />
                        <stop offset="100%" style="stop-color:#6366F1;stop-opacity:1" />
                    </linearGradient>
                </defs>
                <!-- Feather quill -->
                <path d="M20.24 12.24a6 6 0 0 0-8.49-8.49L5 10.5V19h8.5z" fill="url(#featherGrad)" stroke="#4F46E5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                <line x1="16" y1="8" x2="2" y2="22" stroke="#4F46E5" stroke-width="1.5" stroke-linecap="round"/>
                <!-- Squiggly line being drawn -->
                <path d="M3 20 Q 4 19, 5 20 T 7 20" stroke="#F59E0B" stroke-width="1.5" fill="none" stroke-linecap="round"/>
            </svg>
        ');

        add_menu_page(
            'WP Auto Muse Pro',
            'Auto Muse',
            'manage_options',
            'automuse-dashboard',
            array($this, 'render_dashboard_page'),
            $icon_svg,
            81  // Below Settings (80)
        );

        add_submenu_page(
            'automuse-dashboard',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'automuse-dashboard',
            array($this, 'render_dashboard_page')
        );

        add_submenu_page(
            'automuse-dashboard',
            'Generate Content',
            'Generate Content',
            'manage_options',
            'automuse-content',
            array($this, 'render_generator_page')
        );

        add_submenu_page(
            'automuse-dashboard',
            'Settings',
            'Settings',
            'manage_options',
            'automuse-settings',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_assets($hook)
    {
        if (strpos($hook, 'automuse-') === false) {
            return;
        }

        wp_enqueue_style(
            'automuse-admin-css',
            AUTOMUSE_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            AUTOMUSE_VERSION
        );

        // Enqueue config builder for generator page (only if user is registered)
        if ($hook === 'toplevel_page_automuse-dashboard' || $hook === 'auto-muse_page_automuse-content') {
            $registered = get_option(AUTOMUSE_OPTION_REGISTERED, false);

            // Only load config builder JS if user has completed registration
            // This prevents the welcome screen from triggering API calls
            if ($registered) {
                // Load modular ES6 version
                wp_enqueue_script(
                    'automuse-config-builder',
                    AUTOMUSE_PLUGIN_URL . 'admin/js/config-builder-v2.js',
                    array('jquery'),
                    AUTOMUSE_VERSION,
                    true
                );

                // Add type="module" attribute for ES6 modules
                add_filter('script_loader_tag', function ($tag, $handle) {
                    if ('automuse-config-builder' === $handle) {
                        return str_replace('<script ', '<script type="module" ', $tag);
                    }
                    return $tag;
                }, 10, 2);

                // Get API credentials from settings
                $site_id = get_option(AUTOMUSE_OPTION_SITE_ID, '');
                $api_secret = get_option(AUTOMUSE_OPTION_API_SECRET, '');
                $muse_default_post_status = get_option(AUTOMUSE_OPTION_POST_STATUS, 'draft');
                $muse_default_post_author = get_option(AUTOMUSE_OPTION_POST_AUTHOR, 'admin');
                $categories = get_terms(array(
                    'taxonomy' => 'category',
                    'hide_empty' => false,
                ));
                $tags = get_terms(array(
                    'taxonomy' => 'post_tag',
                    'hide_empty' => false,
                ));

                $category_options = array();
                if (!is_wp_error($categories)) {
                    foreach ($categories as $category) {
                        $category_options[] = array(
                            'id' => $category->term_id,
                            'name' => esc_html($category->name),
                        );
                    }
                }

                $tag_options = array();
                if (!is_wp_error($tags)) {
                    foreach ($tags as $tag) {
                        $tag_options[] = array(
                            'id' => $tag->term_id,
                            'name' => esc_html($tag->name),
                        );
                    }
                }

                wp_localize_script('automuse-config-builder', 'automuseConfigData', array(
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('automuse_nonce'),
                    'site_id' => $site_id,
                    'api_secret' => $api_secret,
                    'muse_default_post_status' => $muse_default_post_status,
                    'muse_default_post_author' => $muse_default_post_author,
                    'availableCategories' => $category_options,
                    'availableTags' => $tag_options,
                ));
            }
        }

        wp_enqueue_script(
            'automuse-admin-js',
            AUTOMUSE_PLUGIN_URL . 'admin/js/admin.js',
            array('jquery'),
            AUTOMUSE_VERSION,
            true
        );

        wp_localize_script('automuse-admin-js', 'automuseData', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('automuse_nonce'),
            'apiUrl' => AUTOMUSE_API_URL,
        ));

        // Enqueue billing JavaScript on dashboard page
        if ($hook === 'toplevel_page_automuse-dashboard') {
            wp_enqueue_script(
                'automuse-billing-js',
                AUTOMUSE_PLUGIN_URL . 'admin/js/billing.js',
                array('jquery', 'automuse-admin-js'),  // Depend on admin.js so automuseData is available
                AUTOMUSE_VERSION,
                true
            );
        }
    }

    /**
     * Render the dashboard page
     */
    public function render_dashboard_page()
    {
        // Check if credentials exist and are valid
        $site_id = get_option(AUTOMUSE_OPTION_SITE_ID, '');
        $api_secret = get_option(AUTOMUSE_OPTION_API_SECRET, '');
        $registered = get_option(AUTOMUSE_OPTION_REGISTERED, false);

        // Show welcome screen if not registered
        if (empty($site_id) || empty($api_secret) || !$registered) {
            require_once AUTOMUSE_PLUGIN_DIR . 'admin/views/welcome-page.php';
            return;
        }

        require_once AUTOMUSE_PLUGIN_DIR . 'admin/views/dashboard-page.php';
    }

    /**
     * Render the content generator page
     */
    public function render_generator_page()
    {
        // Check if credentials exist and are valid
        $site_id = get_option(AUTOMUSE_OPTION_SITE_ID, '');
        $api_secret = get_option(AUTOMUSE_OPTION_API_SECRET, '');
        $registered = get_option(AUTOMUSE_OPTION_REGISTERED, false);

        // Show welcome screen if:
        // 1. Credentials are missing, OR
        // 2. User never completed registration (even if they manually entered fake creds)
        if (empty($site_id) || empty($api_secret) || !$registered) {
            require_once AUTOMUSE_PLUGIN_DIR . 'admin/views/welcome-page.php';
            return;
        }

        require_once AUTOMUSE_PLUGIN_DIR . 'admin/views/generator-page.php';
    }

    /**
     * Render the settings page
     */
    public function render_settings_page()
    {
        require_once AUTOMUSE_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    /**
     * AJAX handler: Trigger comment generation
     */
    public function ajax_trigger_comments()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        // Check if there are any published posts
        $post_count = wp_count_posts('post');
        $published_count = isset($post_count->publish) ? intval($post_count->publish) : 0;

        if ($published_count === 0) {
            wp_send_json_error('Cannot generate comments: No published posts found. Please publish at least one post first.');
            return;
        }

        // Get API instance
        $api = new AUTOMUSE_API();

        // Call the generate-comments endpoint
        $response = $api->post('/premium/generate-comments', array());

        if (!$response || $response['status'] !== 'success') {
            $message = 'No schedule active or generation failed';
            if ($response && isset($response['message'])) {
                $message = $response['message'];
            }
            wp_send_json_error($message);
            return;
        }

        $comments = $response['comments'] ?? array();

        if (empty($comments)) {
            wp_send_json_error('No comments generated');
            return;
        }

        // Get random posts to comment on
        $posts = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => count($comments),
            'orderby' => 'rand',
        ));

        if (empty($posts)) {
            wp_send_json_error('No published posts found');
            return;
        }

        $created_count = 0;
        $post_ids = array();

        // Create comments
        foreach ($comments as $index => $comment_data) {
            // Use modulo to handle more comments than posts
            $post = $posts[$index % count($posts)];
            $post_ids[$post->ID] = true;

            $comment_args = array(
                'comment_post_ID' => $post->ID,
                'comment_author' => $comment_data['username'],
                'comment_author_email' => $comment_data['email'],
                'comment_content' => $comment_data['comment_text'],
                'comment_type' => 'comment',
                'comment_approved' => 1,
                'user_id' => $comment_data['wp_user_id'],
            );

            $comment_id = wp_insert_comment($comment_args);

            if ($comment_id) {
                $created_count++;

                // Add metadata
                add_comment_meta($comment_id, 'automuse_generated', true);
                add_comment_meta($comment_id, 'automuse_style', $comment_data['comment_style'] ?? '');
            }
        }

        wp_send_json_success(array(
            'count' => $created_count,
            'posts' => count($post_ids),
            'schedule' => $response['schedule'] ?? null,
        ));
    }

    /**
     * AJAX handler: Get published posts for dropdown
     */
    public function ajax_get_published_posts()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        // Get all published posts
        $posts = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => 100,
            'orderby' => 'date',
            'order' => 'DESC',
        ));

        $post_list = array();
        foreach ($posts as $post) {
            $post_list[] = array(
                'id' => $post->ID,
                'title' => $post->post_title ? $post->post_title : '(No title)',
            );
        }

        wp_send_json_success(array(
            'posts' => $post_list,
        ));
    }

    /**
     * AJAX handler: Manual comment generation (Premium only, 10/day limit)
     */
    public function ajax_manual_generate_comments()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $count = isset($_POST['count']) ? intval($_POST['count']) : 3;
        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : null;

        // Validate count (1-10)
        if ($count < 1 || $count > 10) {
            wp_send_json_error('Comment count must be between 1 and 10');
            return;
        }

        // If specific post ID provided, verify it exists and is published
        if ($post_id) {
            $post = get_post($post_id);
            if (!$post || $post->post_status !== 'publish' || $post->post_type !== 'post') {
                wp_send_json_error('Invalid or non-published post ID');
                return;
            }
        } else {
            // Check if there are any published posts
            $post_count = wp_count_posts('post');
            $published_count = isset($post_count->publish) ? intval($post_count->publish) : 0;

            if ($published_count === 0) {
                wp_send_json_error('Cannot generate comments: No published posts found. Please publish at least one post first.');
                return;
            }
        }

        // TODO: Check daily usage limit (10 comments per day for manual generation)
        // This would be tracked in the API or WordPress transients

        // Get API instance
        $api = new AUTOMUSE_API();

        // Get posts to comment on (one per comment requested)
        if ($post_id) {
            // Use the specific post for all comments
            $posts = array(get_post($post_id));
            // If requesting more comments than posts, repeat the posts
            while (count($posts) < $count) {
                $posts[] = get_post($post_id);
            }
        } else {
            // Get random posts (one per comment)
            $posts = get_posts(array(
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => $count,
                'orderby' => 'rand',
            ));
        }

        if (empty($posts)) {
            wp_send_json_error('No published posts found');
            return;
        }

        $created_count = 0;
        $post_ids = array();

        // Generate one comment per post
        foreach ($posts as $post) {
            // Get first paragraph of this post's content
            $post_content = $this->extract_first_paragraph($post->post_content);

            // Call API to generate a single comment for this specific post
            $response = $api->post('/premium/generate-single-comment', array(
                'post_content' => $post_content,
                'generation_source' => 'manual'
            ));

            if (!$response || !isset($response['comment'])) {
                continue;
            }

            $comment_data = $response['comment'];
            $post_ids[$post->ID] = true;

            $comment_args = array(
                'comment_post_ID' => $post->ID,
                'comment_author' => $comment_data['username'],
                'comment_author_email' => $comment_data['email'],
                'comment_content' => $comment_data['comment_text'],
                'comment_type' => 'comment',
                'comment_approved' => 1,
                'user_id' => $comment_data['wp_user_id'],
            );

            $comment_id = wp_insert_comment($comment_args);

            if ($comment_id) {
                $created_count++;

                // Add metadata
                add_comment_meta($comment_id, 'automuse_generated', true);
                add_comment_meta($comment_id, 'automuse_manual_generation', true);
                add_comment_meta($comment_id, 'automuse_style', $comment_data['comment_style'] ?? '');
            }
        }

        wp_send_json_success(array(
            'generated' => $created_count,
            'posts' => count($post_ids),
        ));
    }

    /**
     * AJAX handler: Create WordPress users via WP-CLI
     */
    public function ajax_create_users()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $usernames = json_decode(stripslashes($_POST['usernames']), true);
        $role = sanitize_text_field($_POST['role']);
        $domain = sanitize_text_field($_POST['domain']);

        if (empty($usernames) || !is_array($usernames)) {
            wp_send_json_error('Invalid usernames');
            return;
        }

        $created_users = array();
        $errors = array();

        foreach ($usernames as $username) {
            $username = sanitize_user($username);
            $email = $username . '@' . $domain;

            // Check if user already exists
            if (username_exists($username)) {
                $errors[] = "Username '$username' already exists";
                continue;
            }

            // Create user
            $user_id = wp_create_user($username, wp_generate_password(), $email);

            if (is_wp_error($user_id)) {
                $errors[] = "Failed to create '$username': " . $user_id->get_error_message();
                continue;
            }

            // Set role
            $user = new WP_User($user_id);
            $user->set_role($role);

            // Update display name
            wp_update_user(array(
                'ID' => $user_id,
                'display_name' => $username,
            ));

            // Add to created users array
            $created_users[] = array(
                'username' => $username,
                'wp_user_id' => $user_id,
                'email' => $email,
                'display_name' => $username,
                'role' => $role,
            );

            // Add metadata
            update_user_meta($user_id, 'automuse_generated', true);
        }

        if (empty($created_users)) {
            wp_send_json_error('No users created. Errors: ' . implode(', ', $errors));
            return;
        }

        wp_send_json_success(array(
            'users' => $created_users,
            'count' => count($created_users),
            'errors' => $errors,
        ));
    }

    /**
     * AJAX handler: Save API credentials during registration
     */
    public function ajax_save_credentials()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $site_id = isset($_POST[AUTOMUSE_FIELD_SITE_ID]) ? sanitize_text_field($_POST[AUTOMUSE_FIELD_SITE_ID]) : '';
        $api_secret = isset($_POST[AUTOMUSE_FIELD_API_SECRET]) ? sanitize_text_field($_POST[AUTOMUSE_FIELD_API_SECRET]) : '';

        if (empty($site_id) || empty($api_secret)) {
            wp_send_json_error('Missing credentials');
            return;
        }

        update_option(AUTOMUSE_OPTION_SITE_ID, $site_id);
        update_option(AUTOMUSE_OPTION_API_SECRET, $api_secret);
        update_option(AUTOMUSE_OPTION_REGISTERED, true); // Mark as registered via welcome screen

        wp_send_json_success(array(
            'message' => 'Credentials saved successfully'
        ));
    }

    /**
     * AJAX handler: Verify user sync status
     * Checks if WordPress users are in sync with API
     */
    public function ajax_verify_user_sync()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        // Run sync verification
        $result = AUTOMUSE_User_Sync::verify_sync_status();

        if ($result['status'] === 'success') {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * Extract first paragraph from post content
     * Strips HTML and limits to 500 characters
     */
    private function extract_first_paragraph($content)
    {
        // Strip HTML tags
        $text = wp_strip_all_tags($content);

        // Remove shortcodes
        $text = strip_shortcodes($text);

        // Split by double newlines to get paragraphs
        $paragraphs = preg_split('/\n\s*\n/', $text);

        // Get first non-empty paragraph
        $first_paragraph = '';
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if (!empty($paragraph)) {
                $first_paragraph = $paragraph;
                break;
            }
        }

        // Limit to 500 characters to save tokens
        if (strlen($first_paragraph) > 500) {
            $first_paragraph = substr($first_paragraph, 0, 500) . '...';
        }

        return $first_paragraph;
    }

    /**
     * AJAX handler: Get subscription status
     */
    public function ajax_get_subscription()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $api = new AUTOMUSE_API();
        $response = $api->get('/billing/subscription');

        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
            return;
        }

        wp_send_json_success($response);
    }

    /**
     * AJAX handler: Create Stripe checkout session
     */
    public function ajax_create_checkout()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $price_id = isset($_POST['price_id']) ? sanitize_text_field($_POST['price_id']) : '';

        if (empty($price_id)) {
            wp_send_json_error('Price ID is required');
            return;
        }

        $api = new AUTOMUSE_API();

        // Build success/cancel URLs
        $success_url = admin_url('admin.php?page=automuse-dashboard&payment=success');
        $cancel_url = admin_url('admin.php?page=automuse-dashboard&payment=cancel');

        $response = $api->post('/billing/create-checkout-session', array(
            'price_id' => $price_id,
            'success_url' => $success_url,
            'cancel_url' => $cancel_url,
        ));

        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
            return;
        }

        wp_send_json_success($response);
    }

    /**
     * AJAX handler: Create Stripe portal session
     */
    public function ajax_create_portal()
    {
        check_ajax_referer('automuse_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $api = new AUTOMUSE_API();

        $return_url = admin_url('admin.php?page=automuse-dashboard');

        $response = $api->post('/billing/create-portal-session', array(
            'return_url' => $return_url,
        ));

        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
            return;
        }

        wp_send_json_success($response);
    }
}
