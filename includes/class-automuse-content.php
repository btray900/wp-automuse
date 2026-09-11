<?php

/**
 * Content Management Class
 * Handles creating and updating WordPress content
 */

class AUTOMUSE_Content
{

    /**
     * Create a WordPress post from generated content
     */
    public static function create_post($content_data, $status = 'draft')
    {
        // Download and attach featured image
        $featured_image_id = 0;
        if (!empty($content_data['image_url'])) {
            $featured_image_id = self::download_and_attach_image(
                $content_data['image_url'],
                $content_data['title'],
                $content_data['image_attribution'] ?? array(),
                $content_data['tags']       ?? array(),
                $content_data['categories'] ?? array()
            );
        }

        // Get author ID based on subscription tier
        $author_id = self::get_author_for_post();

        // Prepare post data
        $post_data = array(
            'post_title'   => sanitize_text_field($content_data['title']),
            'post_content' => wp_kses_post($content_data['content']),
            'post_status'  => $status,
            'post_author'  => $author_id,
            'post_type'    => 'post',
        );

        // Insert the post
        $post_id = wp_insert_post($post_data);

        if (is_wp_error($post_id)) {
            return $post_id;
        }

        // Set featured image
        if ($featured_image_id > 0) {
            set_post_thumbnail($post_id, $featured_image_id);
        }

        // Add categories
        if (!empty($content_data['categories'])) {
            self::set_post_categories($post_id, $content_data['categories']);
        }

        // Add tags
        if (!empty($content_data['tags'])) {
            wp_set_post_tags($post_id, $content_data['tags'], false);
        }

        // Store metadata
        if (!empty($content_data['metadata'])) {
            foreach ($content_data['metadata'] as $key => $value) {
                update_post_meta($post_id, 'automuse_' . $key, sanitize_text_field($value));
            }
        }

        // Store generation timestamp
        update_post_meta($post_id, 'automuse_generated_at', current_time('mysql'));

        return $post_id;
    }

    /**
     * Set categories for a post (create if they don't exist)
     */
    private static function set_post_categories($post_id, $categories)
    {
        $category_ids = array();

        foreach ($categories as $category_name) {
            $term = term_exists($category_name, 'category');

            if (!$term) {
                // Create the category if it doesn't exist
                $term = wp_insert_term($category_name, 'category');
            }

            if (!is_wp_error($term)) {
                $category_ids[] = $term['term_id'];
            }
        }

        if (!empty($category_ids)) {
            wp_set_post_categories($post_id, $category_ids, false);
        }
    }

    /**
     * Download and attach an image to the media library
     */
    private static function download_and_attach_image($image_url, $title = '', $image_data = array(), $tags = array(), $categories = array())
    {
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        // Set a short timeout to avoid blocking
        add_filter('http_request_timeout', function () {
            return 10;
        });

        // Download the image
        $temp_file = download_url($image_url);

        // Remove timeout filter
        remove_filter('http_request_timeout', function () {
            return 10;
        });

        if (is_wp_error($temp_file)) {
            return 0;
        }

        // Build a meaningful filename from the post title
        $slug     = sanitize_title($title ?: 'post-image');
        $slug     = substr($slug, 0, 60); // keep filenames reasonable
        $rand     = rand(100, 999);
        $file_array = array(
            'name'     => $slug . '-' . $rand . '.jpg',
            'tmp_name' => $temp_file
        );

        // Upload to media library
        $attachment_id = media_handle_sideload($file_array, 0, $title);

        // Clean up temp file
        if (is_wp_error($attachment_id)) {
            @unlink($file_array['tmp_name']);
            return 0;
        }

        // Alt text: "Post Title – First Category or Tag"
        $context  = !empty($categories) ? $categories[0] : (!empty($tags) ? $tags[0] : '');
        $alt_text = $context ? "{$title} – {$context}" : $title;
        update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($alt_text));

        // Caption: photographer attribution (Pexels)
        $caption = '';
        if (!empty($image_data['photographer'])) {
            $caption = 'Photo by ' . $image_data['photographer'];
        }

        // Description: Pexels alt text + post context
        $pexels_alt  = !empty($image_data['alt']) ? $image_data['alt'] : '';
        $description = $pexels_alt ? "{$pexels_alt}. Featured image for: {$title}" : $title;

        wp_update_post(array(
            'ID'           => $attachment_id,
            'post_excerpt' => sanitize_text_field($caption),
            'post_content' => sanitize_textarea_field($description),
        ));

        return $attachment_id;
    }

    /**
     * Create categories and tags from schema
     */
    public static function create_terms_from_schema($schema)
    {
        $created = array(
            'categories' => array(),
            'tags' => array()
        );

        if (!empty($schema['realms'])) {
            foreach ($schema['realms'] as $realm_name => $realm_data) {
                // Create categories
                if (!empty($realm_data['wp']['categories'])) {
                    foreach ($realm_data['wp']['categories'] as $category) {
                        $term = term_exists($category, 'category');
                        if (!$term) {
                            $term = wp_insert_term($category, 'category');
                            if (!is_wp_error($term)) {
                                $created['categories'][] = $category;
                            }
                        }
                    }
                }

                // Create tags
                if (!empty($realm_data['wp']['tags'])) {
                    foreach ($realm_data['wp']['tags'] as $tag) {
                        $term = term_exists($tag, 'post_tag');
                        if (!$term) {
                            $term = wp_insert_term($tag, 'post_tag');
                            if (!is_wp_error($term)) {
                                $created['tags'][] = $tag;
                            }
                        }
                    }
                }
            }
        }

        return $created;
    }

    /**
     * Get author ID for post based on subscription tier and settings
     * Uses GeneratedUser table with role filtering
     */
    private static function get_author_for_post()
    {
        $author_mode = get_option('automuse_default_post_author', '1');

        // Handle legacy 'admin' value
        if ($author_mode === 'admin') {
            return 1;
        }

        // Random mode: get random author from API (filters by role='author')
        if ($author_mode === 'random') {
            $api         = new AUTOMUSE_API();
            $author_data = $api->get('/premium/users/random-author');

            if (is_wp_error($author_data) || !$author_data || empty($author_data['wp_user_id'])) {
                return 1;
            }

            return (int)$author_data['wp_user_id'];
        }

        // Specific user ID stored as numeric string
        if (is_numeric($author_mode)) {
            return (int)$author_mode;
        }

        return 1;
    }
}
