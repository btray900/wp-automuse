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

    private static $instance;

    public static function instance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        add_filter('cron_schedules', array($this, 'add_cron_intervals'));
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

            if (is_array($response)) {
                foreach ($response as $schedule) {
                    if (!empty($schedule['is_active'])) {
                        wp_schedule_event(time(), 'every_8_hours', self::COMMENT_CRON_HOOK);
                        break;
                    }
                }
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
        $api = new AUTOMUSE_API();
        $schedule_response = $api->get('/premium/comment-schedules');
        if (is_wp_error($schedule_response)) {
            return $this->report_comment_result($schedule_response);
        }
        if (!is_array($schedule_response)) {
            return $this->report_comment_result(new WP_Error('invalid_comment_schedules', 'Invalid comment schedule response.'));
        }

        $schedule = null;
        foreach ($schedule_response as $candidate) {
            if (!is_array($candidate)) {
                return $this->report_comment_result(new WP_Error('invalid_comment_schedule', 'Invalid comment schedule data.'));
            }
            if (empty($candidate['is_active'])) {
                continue;
            }
            $next_run = isset($candidate['next_run']) && is_string($candidate['next_run']) ? strtotime($candidate['next_run']) : false;
            if ($next_run === false || empty($candidate['id'])
                || !isset($candidate['comments_per_run']) || !is_numeric($candidate['comments_per_run'])
                || (int) $candidate['comments_per_run'] != $candidate['comments_per_run'] || $candidate['comments_per_run'] < 1) {
                return $this->report_comment_result(new WP_Error('invalid_comment_schedule', 'Active comment schedule has an invalid ID, next_run, or comments_per_run.'));
            }
            if ($next_run <= time()) {
                $schedule = $candidate;
                break;
            }
        }
        if (!$schedule) {
            return new WP_Error('no_due_comment_schedule', 'No active comment schedule is due.');
        }
        $comments = new AUTOMUSE_Comments();
        $result = $comments->generate((int) $schedule['comments_per_run'], 0, 'scheduled');
        if (is_wp_error($result) && $result->get_error_code() === 'comment_generation_busy') {
            return $this->report_comment_result($result);
        }

        // A due run consumes this schedule slot even when fewer/no articles qualify.
        // Failed generation is reported locally; never claim it created comments.
        $complete = $api->post("/premium/comment-schedules/{$schedule['id']}/complete", array());
        if (is_wp_error($complete) || !$complete) {
            $message = 'Could not complete the comment schedule: ' . (is_wp_error($complete) ? $complete->get_error_message() : 'empty API response.');
            if (is_wp_error($result)) {
                $result->add('comment_schedule_completion_failed', $message);
            } else {
                $result['errors'][] = $message;
                $result['message'] .= ' ' . $message;
            }
        }
        return $this->report_comment_result($result);
    }

    /**
     * Cron has no AJAX response; retain a report and log actionable failures.
     */
    private function report_comment_result($result)
    {
        $report = is_wp_error($result) ? array(
            'generated' => 0,
            'errors' => $result->get_error_messages(),
            'message' => implode(' ', $result->get_error_messages()),
        ) : $result;
        $report['timestamp'] = time();
        update_option('automuse_last_comment_run', $report, false);
        if (!empty($report['errors'])) {
            error_log('Automuse comments: ' . $report['message']);
        }
        return $result;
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
        $result = $this->run_comment_generation();
        return array(
            'success' => !is_wp_error($result) && empty($result['errors']),
            'message' => is_wp_error($result) ? implode(' ', $result->get_error_messages()) : $result['message'],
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
