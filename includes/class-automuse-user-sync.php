<?php

/**
 * AutoMuse User Sync Manager
 * Handles two-way synchronization between WordPress and API for generated users
 *
 * Sync Flow:
 * 1. WordPress creates user → API notified via /users/sync
 * 2. WordPress deletes user → API notified via /users/deactivate-by-wp-id (this file)
 * 3. WordPress updates user → API notified via /users/update-by-wp-id (future)
 */

class AUTOMUSE_User_Sync
{
    /**
     * Register WordPress hooks for user sync
     */
    public static function init()
    {
        // Hook into WordPress user deletion
        // Fires BEFORE user is deleted, allowing us to get user data
        add_action('delete_user', array(__CLASS__, 'on_user_delete'), 10, 2);

        // Hook into user profile updates (for future two-way sync)
        add_action('profile_update', array(__CLASS__, 'on_user_update'), 10, 2);
    }

    /**
     * Handle WordPress user deletion
     * Notify API to deactivate the user record
     *
     * @param int $user_id WordPress user ID being deleted
     * @param int $reassign User ID to reassign posts to (if any)
     */
    public static function on_user_delete($user_id, $reassign)
    {
        // Check if this is an AutoMuse generated user
        $is_generated = get_user_meta($user_id, 'automuse_generated', true);

        if (!$is_generated) {
            // Not a generated user, skip API notification
            return;
        }

        // Get API instance
        $api = new AUTOMUSE_API();

        // Notify API to deactivate this user
        // API will mark the GeneratedUser record as is_active=false
        $api->post('/premium/users/deactivate-by-wp-id', array(
            'wp_user_id' => $user_id,
        ));
    }

    /**
     * Handle WordPress user profile updates
     * Sync changes back to API (display name, email, etc.)
     *
     * @param int $user_id User ID
     * @param WP_User $old_user_data WP_User object before update
     */
    public static function on_user_update($user_id, $old_user_data)
    {
        // Check if this is an AutoMuse generated user
        $is_generated = get_user_meta($user_id, 'automuse_generated', true);

        if (!$is_generated) {
            // Not a generated user, skip
            return;
        }

        // Get updated user data
        $user = get_userdata($user_id);

        if (!$user) {
            return;
        }

        // Check what changed
        $changes = array();

        if ($user->display_name !== $old_user_data->display_name) {
            $changes['display_name'] = $user->display_name;
        }

        if ($user->user_email !== $old_user_data->user_email) {
            $changes['email'] = $user->user_email;
        }

        // If nothing relevant changed, skip API call
        if (empty($changes)) {
            return;
        }

        // Get API instance
        $api = new AUTOMUSE_API();

        // Notify API of user changes
        $response = $api->post('/premium/users/update-by-wp-id', array(
            'wp_user_id' => $user_id,
            'changes' => $changes,
        ));
    }

    /**
     * Check if WordPress user still exists
     * Used by periodic sync job to detect deleted users
     *
     * @param int $wp_user_id WordPress user ID
     * @return bool True if user exists, false if deleted
     */
    public static function user_exists($wp_user_id)
    {
        $user = get_userdata($wp_user_id);
        return ($user !== false);
    }

    /**
     * Verify sync status for all generated users
     * Called by admin AJAX or WP-Cron to ensure consistency
     * Returns list of users that are out of sync
     */
    public static function verify_sync_status()
    {
        $api = new AUTOMUSE_API();

        // Fetch all pages of generated users from API (max per_page is 100)
        $all_users  = array();
        $page       = 1;
        do {
            $response = $api->get("/premium/users?per_page=100&page={$page}");
            if (!$response || empty($response['users'])) {
                break;
            }
            $all_users = array_merge($all_users, $response['users']);
            $has_next   = !empty($response['pagination']['has_next']);
            $page++;
        } while ($has_next);

        if (empty($all_users)) {
            return array(
                'status'  => 'error',
                'message' => 'Failed to fetch users from API',
            );
        }

        $out_of_sync = array();
        $synced = 0;
        $deactivated = 0;

        foreach ($all_users as $api_user) {
            $wp_user_id = $api_user['wp_user_id'];
            $is_active = $api_user['is_active'] ?? true; // default true if field not returned

            // Skip users not yet created in WordPress
            if (!$wp_user_id || $wp_user_id <= 0) {
                continue;
            }

            // Check if user exists in WordPress
            $exists_in_wp = self::user_exists($wp_user_id);

            // Case 1: User deleted in WordPress but still active in API
            if (!$exists_in_wp && $is_active) {
                $out_of_sync[] = array(
                    'wp_user_id' => $wp_user_id,
                    'username' => $api_user['username'],
                    'issue' => 'deleted_in_wordpress_but_active_in_api',
                );

                // Auto-fix: deactivate in API
                $api->post('/premium/users/deactivate-by-wp-id', array(
                    'wp_user_id' => $wp_user_id,
                ));
                $deactivated++;
            }
            // Case 2: User exists in both systems (in sync)
            elseif ($exists_in_wp && $is_active) {
                $synced++;
            }
            // Case 3: User deleted in both (also in sync, just inactive)
            // No action needed
        }

        return array(
            'status' => 'success',
            'synced' => $synced,
            'deactivated' => $deactivated,
            'out_of_sync' => $out_of_sync,
            'message' => "Verified sync status: $synced in sync, $deactivated deactivated",
        );
    }
}

// Initialize hooks
AUTOMUSE_User_Sync::init();
