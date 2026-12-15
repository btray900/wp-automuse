<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shared targeting and insertion policy for every Automuse comment producer.
 */
class AUTOMUSE_Comments
{
    const CAP_META = '_automuse_comment_cap';
    const COOLDOWN_META = '_automuse_comment_next_at';
    const LOCK_OPTION = 'automuse_comment_generation_lock';

    public function get_cap($post_id)
    {
        if (!metadata_exists('post', $post_id, self::CAP_META)) {
            $roll = wp_rand(1, 100);
            $cap = $roll <= 70 ? wp_rand(3, 5) : ($roll <= 95 ? wp_rand(6, 10) : wp_rand(11, 15));
            add_post_meta($post_id, self::CAP_META, $cap, true);
        }

        $cap = get_post_meta($post_id, self::CAP_META, true);
        if (!is_numeric($cap) || (int) $cap != $cap || $cap < 3 || $cap > 15) {
            return new WP_Error('comment_cap_failed', "Cannot read or persist the Automuse comment cap for post {$post_id}.");
        }

        return (int) $cap;
    }

    public function generated_count($post_id)
    {
        return (int) get_comments(array(
            'post_id' => $post_id,
            'count' => true,
            'status' => array('approve', 'hold', 'spam', 'trash', 'post-trashed'),
            'meta_key' => 'automuse_generated',
            'meta_value' => '1',
        ));
    }

    public function check_eligibility($post_id, $bypass_cooldown = false)
    {
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'post' || $post->post_status !== 'publish' || !comments_open($post_id)) {
            return new WP_Error('ineligible_post', "Post {$post_id} must be a published article with comments enabled.");
        }

        $cap = $this->get_cap($post_id);
        if (is_wp_error($cap)) {
            return $cap;
        }
        if ($this->generated_count($post_id) >= $cap) {
            return new WP_Error('comment_cap_reached', "Post {$post_id} has reached its Automuse comment cap ({$cap}).");
        }
        if (!$bypass_cooldown && (int) get_post_meta($post_id, self::COOLDOWN_META, true) > time()) {
            return new WP_Error('comment_cooldown', "Post {$post_id} is in its Automuse comment cooldown.");
        }

        return true;
    }

    private function select_posts($count, $post_id)
    {
        if ($post_id) {
            $eligible = $this->check_eligibility($post_id, true);
            if (is_wp_error($eligible)) {
                return $eligible;
            }
            $remaining = $this->get_cap($post_id) - $this->generated_count($post_id);
            return array_fill(0, min($count, $remaining), get_post($post_id));
        }

        $ids = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'comment_status' => 'open',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'orderby' => 'rand',
        ));
        $posts = array();
        foreach ($ids as $id) {
            $eligible = $this->check_eligibility($id);
            if (is_wp_error($eligible)) {
                if ($eligible->get_error_code() === 'comment_cap_failed') {
                    return $eligible;
                }
                continue;
            }
            $posts[] = get_post($id);
            if (count($posts) >= $count) {
                break;
            }
        }

        if (!$posts) {
            return new WP_Error('no_eligible_posts', 'No eligible articles: posts must be published, have comments enabled, be below their Automuse cap, and be outside the 24–72 hour cooldown.');
        }
        return $posts;
    }

    /**
     * Explicit manual targets alone may bypass cooldown and receive multiple comments.
     * The option lock serializes cron, AJAX and legacy requests across API calls.
     *
     * @return array|WP_Error Counts and any partial-failure messages, or a failure.
     */
    public function generate($count, $post_id = 0, $source = 'manual')
    {
        $count = (int) $count;
        if ($count < 1 || !in_array($source, array('manual', 'scheduled'), true) || $post_id < 0 || ($source !== 'manual' && $post_id)) {
            return new WP_Error('invalid_comment_request', 'Invalid Automuse comment generation request.');
        }

        global $wpdb;

        $expires = time() + HOUR_IN_SECONDS;
        $cleared = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
            self::LOCK_OPTION,
            time()
        ));
        if ($cleared === false) {
            return new WP_Error('comment_lock_failed', 'Could not check the Automuse comment generation lock.');
        }
        // add_option() uses an upsert; INSERT IGNORE instead guarantees one owner.
        $locked = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            self::LOCK_OPTION,
            (string) $expires
        ));
        wp_cache_delete(self::LOCK_OPTION, 'options');
        wp_cache_delete('notoptions', 'options');
        if ($locked === false) {
            return new WP_Error('comment_lock_failed', 'Could not persist the Automuse comment generation lock.');
        }
        if ($locked !== 1) {
            return new WP_Error('comment_generation_busy', 'Automuse comment generation is already running. Please retry later.');
        }

        try {
            $posts = $this->select_posts($count, $post_id);
            if (is_wp_error($posts)) {
                return $posts;
            }

            $api = new AUTOMUSE_API();
            $created = 0;
            $post_ids = array();
            $errors = array();
            if (count($posts) < $count) {
                $errors[] = $post_id
                    ? 'The selected article has insufficient remaining Automuse comment capacity.'
                    : 'Insufficient eligible articles (closed comments, caps, or cooldowns); no posts were reused.';
            }

            foreach ($posts as $post) {
                $eligible = $this->check_eligibility($post->ID, (bool) $post_id);
                if (is_wp_error($eligible)) {
                    $errors[] = $eligible->get_error_message();
                    continue;
                }

                $response = $api->post('/premium/generate-single-comment', array(
                    'post_content' => $this->extract_first_paragraph($post->post_content),
                    'generation_source' => $source,
                ));
                if (is_wp_error($response)) {
                    $errors[] = "Post {$post->ID}: " . $response->get_error_message();
                    continue;
                }

                $comment = is_array($response) ? ($response['comment'] ?? null) : null;
                $inserted = $this->insert($post->ID, $comment, $source, (bool) $post_id);
                if (is_wp_error($inserted)) {
                    $errors[] = $inserted->get_error_message();
                    if ($post_id && $inserted->get_error_code() === 'duplicate_automuse_comment') {
                        break;
                    }
                    continue;
                }
                $created++;
                $post_ids[$post->ID] = true;
            }

            $message = "Created {$created} of {$count} requested Automuse comments on " . count($post_ids) . ' article(s).';
            if ($errors) {
                $message .= ' ' . implode(' ', array_unique($errors));
            }
            return array(
                'requested' => $count,
                'generated' => $created,
                'posts' => count($post_ids),
                'errors' => $errors,
                'message' => $message,
            );
        } finally {
            $this->release_lock($expires);
        }
    }

    private function release_lock($expires)
    {
        global $wpdb;

        // Compare-and-delete: an expired request must never delete a newer lock.
        $deleted = $wpdb->delete($wpdb->options, array(
            'option_name' => self::LOCK_OPTION,
            'option_value' => (string) $expires,
        ));
        if ($deleted) {
            wp_cache_delete(self::LOCK_OPTION, 'options');
            wp_cache_delete('notoptions', 'options');
        }
    }

    private function insert($post_id, $comment, $source, $bypass_cooldown)
    {
        $eligible = $this->check_eligibility($post_id, $bypass_cooldown);
        if (is_wp_error($eligible)) {
            return $eligible;
        }
        if (!is_array($comment) || !isset($comment['username'], $comment['email'], $comment['comment_text'], $comment['wp_user_id'])
            || !is_string($comment['username']) || trim($comment['username']) === ''
            || !is_string($comment['email']) || !is_email($comment['email'])
            || !is_string($comment['comment_text']) || trim($comment['comment_text']) === ''
            || !is_numeric($comment['wp_user_id']) || (int) $comment['wp_user_id'] < 1) {
            return new WP_Error('invalid_comment_response', "Post {$post_id}: API returned missing or invalid comment data.");
        }

        $normalized = $this->normalize_comment($comment['comment_text']);
        if ($normalized === '') {
            return new WP_Error('invalid_comment_response', "Post {$post_id}: API returned an empty comment.");
        }
        $existing = get_comments(array(
            'post_id' => $post_id,
            'status' => array('approve', 'hold', 'spam', 'trash', 'post-trashed'),
        ));
        foreach ($existing as $saved) {
            if ($this->normalize_comment($saved->comment_content) === $normalized) {
                return new WP_Error('duplicate_automuse_comment', "Post {$post_id}: duplicate comment skipped; no retry was attempted.");
            }
        }

        $comment_id = wp_insert_comment(array(
            'comment_post_ID' => $post_id,
            'comment_author' => $comment['username'],
            'comment_author_email' => $comment['email'],
            'comment_content' => $comment['comment_text'],
            'comment_type' => 'comment',
            'comment_approved' => 1,
            'user_id' => (int) $comment['wp_user_id'],
            'comment_date' => current_time('mysql'),
            'comment_date_gmt' => current_time('mysql', true),
        ));
        if (is_wp_error($comment_id) || !$comment_id) {
            return new WP_Error('comment_insert_failed', "Post {$post_id}: WordPress could not insert the generated comment.");
        }

        $metadata = array(
            'automuse_generated' => true,
            $source === 'manual' ? 'automuse_manual_generation' : 'automuse_scheduled' => true,
            'automuse_style' => $comment['comment_style'] ?? '',
        );
        foreach ($metadata as $key => $value) {
            if (!add_comment_meta($comment_id, $key, $value, true)) {
                return $this->rollback($comment_id, $post_id, 'persist comment metadata');
            }
        }

        $next_at = time() + wp_rand(24 * HOUR_IN_SECONDS, 72 * HOUR_IN_SECONDS);
        update_post_meta($post_id, self::COOLDOWN_META, $next_at);
        if ((int) get_post_meta($post_id, self::COOLDOWN_META, true) !== $next_at) {
            return $this->rollback($comment_id, $post_id, 'persist the comment cooldown');
        }
        return $comment_id;
    }

    private function rollback($comment_id, $post_id, $operation)
    {
        $removed = wp_delete_comment($comment_id, true);
        $message = "Post {$post_id}: could not {$operation}.";
        $message .= $removed ? ' The inserted comment was removed.' : " Could not remove comment {$comment_id}; manual cleanup is required.";
        return new WP_Error('comment_persistence_failed', $message);
    }

    private function normalize_comment($content)
    {
        $text = html_entity_decode(wp_strip_all_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/[\s\p{Z}]+/u', ' ', $text));
        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    private function extract_first_paragraph($content)
    {
        $text = strip_shortcodes(wp_strip_all_tags($content));
        foreach (preg_split('/\n\s*\n/', $text) as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph !== '') {
                return strlen($paragraph) > 500 ? substr($paragraph, 0, 500) . '...' : $paragraph;
            }
        }
        return '';
    }
}
