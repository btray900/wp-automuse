<?php

/**
 * WP Auto Muse Pro Scheduler
 * Handles WordPress cron jobs for scheduled content generation
 *
 * @package WP_AutoMuse
 */

if (!defined('ABSPATH')) {
    exit;
}

class AUTOMUSE_Scheduler
{

    /**
     * Cron hook names
     */
    const COMMENT_CRON_HOOK = 'automuse_generate_comments';
    const POST_CRON_HOOK = 'automuse_generate_scheduled_post';

    /**
     * Constructor
     */
    public function __construct()
    {
        // Register cron hooks
        add_action(self::COMMENT_CRON_HOOK, array($this, 'run_comment_generation'));
        add_action(self::POST_CRON_HOOK, array($this, 'run_post_generation'));

        // Setup schedules on init
        add_action('init', array($this, 'setup_schedules'));

        // Clean up on plugin deactivation
        register_deactivation_hook(AUTOMUSE_PLUGIN_DIR . 'automuse-content.php', array($this, 'clear_schedules'));
    }

    /**
     * Setup WordPress cron schedules
     */
    public function setup_schedules()
    {
        // Check if comment schedule should be active
        $this->maybe_schedule_comments();

        // Check if post schedule should be active
        $this->maybe_schedule_posts();
    }

    /**
     * Add custom cron intervals
     */
    public function add_cron_intervals($schedules)
    {
        // Every 10 minutes - matches cron-worker interval
        $schedules['every_10_minutes'] = array(
            'interval' => 10 * MINUTE_IN_SECONDS,
            'display'  => __('Every 10 Minutes', 'automuse-content')
        );

        // Every 8 hours for comments
        $schedules['every_8_hours'] = array(
            'interval' => 8 * HOUR_IN_SECONDS,
            'display'  => __('Every 8 Hours', 'automuse-content')
        );

        // Every 2 hours for enterprise posts
        $schedules['every_2_hours'] = array(
            'interval' => 2 * HOUR_IN_SECONDS,
            'display'  => __('Every 2 Hours', 'automuse-content')
        );

        return $schedules;
    }

    /**
     * Maybe schedule comment generation cron
     */
    private function maybe_schedule_comments()
    {
        // Check if already scheduled
        if (!wp_next_scheduled(self::COMMENT_CRON_HOOK)) {
            // Check with API if we have an active schedule
            $api = new AUTOMUSE_API();
            $response = $api->get('/premium/comment-schedules');

            // Check for API error
            if (is_wp_error($response)) {
                return;
            }

            if ($response && !empty($response)) {
                // Schedule the cron
                wp_schedule_event(time(), 'every_8_hours', self::COMMENT_CRON_HOOK);
            }
        }
    }

    /**
     * Maybe schedule post generation cron
     */
    private function maybe_schedule_posts()
    {
        // Check if already scheduled
        $next_scheduled = wp_next_scheduled(self::POST_CRON_HOOK);
        if ($next_scheduled) {
            return;
        }

        // Schedule the cron to run hourly
        // The cron-worker will trigger wp-cron.php every hour to check for due events
        wp_schedule_event(time(), 'hourly', self::POST_CRON_HOOK);
    }

    /**
     * Run post generation
     * Called by WordPress cron based on schedule frequency
     */
    public function run_post_generation()
    {
        // Get scheduled posts from API
        $api = new AUTOMUSE_API();
        $response = $api->get('/premium/schedules');

        if (!$response || empty($response)) {
            return;
        }

        // API returns {"schedules": {"daily": {...}, "weekly": {...}}}
        // Extract the actual schedules array
        if (!isset($response['schedules'])) {
            return;
        }

        $schedules = $response['schedules'];

        // Find posts that are due to run
        foreach ($schedules as $frequency => $schedule) {

            // Skip if schedule is not enabled
            if (empty($schedule['is_enabled'])) {
                continue;
            }

            if (!isset($schedule['next_run'])) {
                continue;
            }

            $next_run = strtotime($schedule['next_run']);
            $now = time();

            // Check if this schedule is due
            // Allow overdue schedules (e.g., for testing or after downtime)
            if ($next_run <= $now) {
                $time_diff = $now - $next_run;

                // Generate the configured number of posts
                $posts_to_generate = isset($schedule['posts_per_day']) ? intval($schedule['posts_per_day']) : 1;

                for ($i = 0; $i < $posts_to_generate; $i++) {
                    $post_num = $i + 1;

                    $success = $this->generate_scheduled_post($schedule, $post_num, $posts_to_generate);

                    if (!$success) {
                        break;
                    }

                    // Small delay between posts to avoid overwhelming the API
                    if ($i < $posts_to_generate - 1) {
                        sleep(2);
                    }
                }

                // Update schedule execution status after all posts are generated
                $api->post("/premium/schedules/{$schedule['id']}/complete", array());
            }
        }
    }

    /**
     * Generate a single scheduled post
     *
     * @param array $schedule Schedule configuration
     * @param int $post_num Current post number in batch (for logging)
     * @param int $total_posts Total posts in batch (for logging)
     * @return bool Success status
     */
    private function generate_scheduled_post($schedule, $post_num = 1, $total_posts = 1)
    {
        $api = new AUTOMUSE_API();
        $content_handler = new AUTOMUSE_Content();

        // Get the saved config if specified
        $config = null;
        if (!empty($schedule['config_id'])) {
            $config_response = $api->get("/premium/configs/{$schedule['config_id']}");
            if ($config_response) {
                $config = $config_response;
            }
        }

        // Build request data from config
        $request_data = array();
        if ($config) {
            $request_data = array(
                'adverbs' => $config['adverbs'] ?? array(),
                'nouns' => $config['nouns'] ?? array(),
                'realms' => $config['realms'] ?? array(),
                'generation_source' => 'scheduled',
            );
        }

        // Generate content
        $response = $api->post('/content/generate', $request_data);

        // Check for API error
        if (is_wp_error($response)) {
            return false;
        }

        if (!$response || empty($response['title'])) {
            return false;
        }

        // Get post status from settings
        $status = get_option(AUTOMUSE_OPTION_POST_STATUS, 'draft');

        // Create the post
        $post_id = $content_handler->create_post($response, $status);

        if ($post_id) {
            // Mark as scheduled post
            add_post_meta($post_id, 'automuse_scheduled', true);
            add_post_meta($post_id, 'automuse_schedule_id', $schedule['id']);
            add_post_meta($post_id, 'automuse_batch_position', "{$post_num}/{$total_posts}");

            return true;
        }

        return false;
    }

    /**
     * Run comment generation
     * Called by WordPress cron every 8 hours
     * Now checks next_run timestamp for staggered execution per customer
     */
    public function run_comment_generation()
    {
        // Get API instance
        $api = new AUTOMUSE_API();

        // Get comment schedules from API
        $schedule_response = $api->get('/premium/comment-schedules');

        if (!$schedule_response || empty($schedule_response)) {
            return false;
        }

        // Get first active schedule
        $schedule = $schedule_response[0];

        // Check if schedule has next_run and if it's due
        if (!isset($schedule['next_run'])) {
            return false;
        }

        $next_run = strtotime($schedule['next_run']);
        $now = time();

        // Only run if schedule is due
        if ($next_run > $now) {
            $minutes_until = round(($next_run - $now) / 60);
            return false;
        }

        $comments_to_generate = $schedule['comments_per_run'] ?? 3;

        // Get recent published posts (one per comment)
        $posts = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => $comments_to_generate,
            'orderby' => 'date',
            'order' => 'DESC',
        ));

        if (empty($posts)) {
            return false;
        }

        $created_count = 0;

        // Generate one comment per post
        foreach ($posts as $post) {
            // Get first paragraph of post content
            $post_content = $this->extract_first_paragraph($post->post_content);

            // Call API to generate a single comment for this specific post
            $response = $api->post('/premium/generate-single-comment', array(
                'post_content' => $post_content
            ));

            // Check for API error
            if (is_wp_error($response)) {
                continue;
            }

            if (!$response || empty($response['comment'])) {
                continue;
            }

            $comment_data = $response['comment'];

            // Create the comment on this specific post
            $comment_args = array(
                'comment_post_ID' => $post->ID,
                'comment_author' => $comment_data['username'],
                'comment_author_email' => $comment_data['email'],
                'comment_content' => $comment_data['comment_text'],
                'comment_type' => 'comment',
                'comment_approved' => 1,
                'user_id' => $comment_data['wp_user_id'],
                'comment_date' => current_time('mysql'),
                'comment_date_gmt' => current_time('mysql', 1),
            );

            $comment_id = wp_insert_comment($comment_args);

            if ($comment_id) {
                $created_count++;

                // Add metadata
                add_comment_meta($comment_id, 'automuse_generated', true);
                add_comment_meta($comment_id, 'automuse_scheduled', true);
                add_comment_meta($comment_id, 'automuse_style', $comment_data['comment_style'] ?? '');
            }
        }

        // Mark schedule as complete and update next_run
        $api->post("/premium/comment-schedules/{$schedule['id']}/complete", array());

        return true;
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
     * Clear all scheduled cron jobs
     */
    public function clear_schedules()
    {
        wp_clear_scheduled_hook(self::COMMENT_CRON_HOOK);
        wp_clear_scheduled_hook(self::POST_CRON_HOOK);
    }

    /**
     * Manually trigger comment generation (for testing)
     */
    public function manual_comment_generation()
    {
        $this->run_comment_generation();
        return array(
            'success' => true,
            'message' => 'Comment generation triggered manually'
        );
    }

    /**
     * Get cron status
     */
    public function get_cron_status()
    {
        return array(
            'comment_next_run' => wp_next_scheduled(self::COMMENT_CRON_HOOK),
            'post_next_run' => wp_next_scheduled(self::POST_CRON_HOOK),
            'comment_scheduled' => (bool) wp_next_scheduled(self::COMMENT_CRON_HOOK),
            'post_scheduled' => (bool) wp_next_scheduled(self::POST_CRON_HOOK),
        );
    }
}

// Initialize
add_filter('cron_schedules', array(new AUTOMUSE_Scheduler(), 'add_cron_intervals'));
