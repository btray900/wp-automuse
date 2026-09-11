<style>
    .automuse-refresh-secret-section {
        background: #fff3cd;
        border-left: 4px solid #ffc107;
        padding: 15px 20px;
        margin: 20px 0;
        border-radius: 4px;
    }

    .automuse-refresh-secret-section h3 {
        margin-top: 0;
        color: #856404;
    }

    .automuse-refresh-secret-section .description {
        color: #856404;
        margin-bottom: 10px;
    }

    #automuse-refresh-result,
    #automuse-verify-result {
        margin-left: 10px;
        font-weight: 600;
    }
</style>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <?php settings_errors(); ?>

    <div class="automuse-settings-container">
        <form method="post" action="options.php">
            <?php
            settings_fields('automuse_settings');
            ?>

            <h2>API Configuration</h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="<?php echo AUTOMUSE_OPTION_SITE_ID; ?>">Site ID</label>
                    </th>
                    <td>
                        <input type="text"
                            id="<?php echo AUTOMUSE_OPTION_SITE_ID; ?>"
                            name="<?php echo AUTOMUSE_OPTION_SITE_ID; ?>"
                            value="<?php echo esc_attr(get_option(AUTOMUSE_OPTION_SITE_ID)); ?>"
                            class="regular-text" />
                        <p class="description">Your unique site identifier. This needs to match your site.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="<?php echo AUTOMUSE_OPTION_API_SECRET; ?>">API Secret</label>
                    </th>
                    <td>
                        <input type="text"
                            id="<?php echo AUTOMUSE_OPTION_API_SECRET; ?>"
                            name="<?php echo AUTOMUSE_OPTION_API_SECRET; ?>"
                            value="<?php echo esc_attr(get_option(AUTOMUSE_OPTION_API_SECRET)); ?>"
                            class="regular-text" />
                        <p class="description">Your API secret key (keep this secure!)</p>
                    </td>
                </tr>
            </table>

            <p>
                <button type="button" id="automuse-verify-btn" class="button button-secondary">
                    Verify Credentials
                </button>
                <span id="automuse-verify-result"></span>
            </p>

            <?php
            // Show "Refresh Secret" button only if user is registered
            $registered = get_option(AUTOMUSE_OPTION_REGISTERED, false);
            if ($registered):
            ?>
                <div class="automuse-refresh-secret-section">
                    <h3>Security</h3>
                    <p class="description">
                        If your API secret has been compromised, you can generate a new one.
                        <strong>Warning:</strong> Your old secret will stop working immediately.
                    </p>
                    <p>
                        <button type="button" id="automuse-refresh-secret-btn" class="button button-secondary">
                            🔄 Refresh API Secret
                        </button>
                        <span id="automuse-refresh-result"></span>
                    </p>
                </div>
            <?php endif; ?>

            <h2>Post Configuration</h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="<?php echo AUTOMUSE_OPTION_POST_STATUS; ?>">Status</label>
                    </th>
                    <td>
                        <select id="<?php echo AUTOMUSE_OPTION_POST_STATUS; ?>" name="<?php echo AUTOMUSE_OPTION_POST_STATUS; ?>">
                            <option value="draft" <?php selected(get_option(AUTOMUSE_OPTION_POST_STATUS, 'draft'), 'draft'); ?>>Draft</option>
                            <option value="publish" <?php selected(get_option(AUTOMUSE_OPTION_POST_STATUS, 'publish'), 'publish'); ?>>Publish</option>
                        </select>
                        <p class="description">Default status for generated posts.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Author</th>
                    <td>
                        <?php
                        $api              = new AUTOMUSE_API();
                        $tier_info        = $api->get('/premium/tier');
                        $can_random       = false;
                        $has_synced_users = false;
                        $saved_author     = get_option(AUTOMUSE_OPTION_POST_AUTHOR, '1');

                        // Normalize legacy 'admin' value to user ID 1
                        if ($saved_author === 'admin') {
                            $saved_author = '1';
                            update_option(AUTOMUSE_OPTION_POST_AUTHOR, '1');
                        }

                        if (!is_wp_error($tier_info) && !empty($tier_info['features']['can_generate_users'])) {
                            $can_random = true;
                            $users_response = $api->get('/premium/users');
                            if (!is_wp_error($users_response) && !empty($users_response['users'])) {
                                foreach ($users_response['users'] as $user) {
                                    if (!empty($user['wp_user_id'])) {
                                        $has_synced_users = true;
                                        break;
                                    }
                                }
                            }
                        }

                        $show_random  = $can_random && $has_synced_users;
                        $all_wp_users = get_users(array('orderby' => 'display_name', 'order' => 'ASC'));
                        $is_random    = ($saved_author === 'random');
                        $specific_val = (!$is_random && is_numeric($saved_author))
                            ? $saved_author
                            : (!empty($all_wp_users) ? (string)$all_wp_users[0]->ID : '1');
                        ?>

                        <?php if ($show_random): ?>
                            <input type="hidden"
                                name="<?php echo AUTOMUSE_OPTION_POST_AUTHOR; ?>"
                                id="automuse_author_value"
                                value="<?php echo esc_attr($saved_author); ?>" />

                            <fieldset style="border:none;padding:0;margin:0;">
                                <label style="display:block;margin-bottom:8px;">
                                    <input type="radio"
                                        name="automuse_author_mode"
                                        id="author_mode_random"
                                        value="random"
                                        <?php checked($is_random); ?> />
                                    <strong>Random Author</strong>
                                    <span class="description"> &mdash; picks from your synced generated users</span>
                                </label>
                                <label style="display:block;margin-top:4px;">
                                    <input type="radio"
                                        name="automuse_author_mode"
                                        id="author_mode_specific"
                                        value="specific"
                                        <?php checked(!$is_random); ?> />
                                    <strong>Specific User:</strong>
                                </label>
                                <div style="margin-left:24px;margin-top:6px;">
                                    <select id="automuse_specific_author_select"
                                        <?php echo $is_random ? 'disabled' : ''; ?>>
                                        <?php foreach ($all_wp_users as $u): ?>
                                            <option value="<?php echo esc_attr($u->ID); ?>"
                                                <?php selected($specific_val, (string)$u->ID); ?>>
                                                <?php echo esc_html($u->display_name . ' (' . $u->user_login . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </fieldset>
                            <p class="description" style="margin-top:8px;">Random Author picks from synced generated users on every post.</p>

                        <?php else: ?>
                            <select name="<?php echo AUTOMUSE_OPTION_POST_AUTHOR; ?>"
                                id="<?php echo AUTOMUSE_OPTION_POST_AUTHOR; ?>">
                                <?php foreach ($all_wp_users as $u): ?>
                                    <option value="<?php echo esc_attr($u->ID); ?>"
                                        <?php selected($saved_author, (string)$u->ID); ?>>
                                        <?php echo esc_html($u->display_name . ' (' . $u->user_login . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($can_random && !$has_synced_users): ?>
                                <p class="description">Random Author available once you generate and sync users from the Generator tab.</p>
                            <?php else: ?>
                                <p class="description">Upgrade to Premium to enable Random Author attribution.</p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>
    </div>
</div>

<script>
    jQuery(document).ready(function($) {
        // Hide WordPress default "Settings saved" message (keep only our custom one)
        $('#setting-error-settings_updated').hide();

        // Auto-fade our custom success notice after 4 seconds
        setTimeout(function() {
            $('#setting-error-automuse_message').fadeOut(500, function() {
                $(this).remove();
            });
        }, 4000);

        $('#automuse-verify-btn').on('click', function() {
            var $button = $(this);
            var $result = $('#automuse-verify-result');

            $button.prop('disabled', true).text('Verifying...');
            $result.html('');

            $.ajax({
                url: automuseData.ajax_url,
                type: 'POST',
                data: {
                    action: 'automuse_verify_credentials',
                    nonce: automuseData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $result.html('<span style="color: green;">✓ Credentials verified!</span>');
                    } else {
                        $result.html('<span style="color: red;">✗ ' + response.data + '</span>');
                    }
                },
                error: function() {
                    $result.html('<span style="color: red;">✗ Connection error</span>');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Verify Credentials');
                }
            });
        });

        // Author mode: radio buttons sync to hidden field (premium tier only)
        function syncAuthorValue() {
            var mode = $('input[name="automuse_author_mode"]:checked').val();
            if (mode === 'random') {
                $('#automuse_author_value').val('random');
                $('#automuse_specific_author_select').prop('disabled', true);
            } else {
                $('#automuse_author_value').val($('#automuse_specific_author_select').val());
                $('#automuse_specific_author_select').prop('disabled', false);
            }
        }
        $('input[name="automuse_author_mode"]').on('change', syncAuthorValue);
        $('#automuse_specific_author_select').on('change', function() {
            if ($('#author_mode_specific').is(':checked')) {
                $('#automuse_author_value').val($(this).val());
            }
        });

        $('#automuse-refresh-secret-btn').on('click', function() {
            var $button = $(this);
            var $result = $('#automuse-refresh-result');

            if (!confirm('Are you sure you want to generate a new API secret?\n\nYour current secret will stop working immediately!')) {
                return;
            }

            $button.prop('disabled', true).text('Refreshing...');
            $result.html('');

            var siteId = $('#<?php echo AUTOMUSE_OPTION_SITE_ID; ?>').val();
            var currentSecret = $('#<?php echo AUTOMUSE_OPTION_API_SECRET; ?>').val();

            if (!siteId || !currentSecret) {
                $result.html('<span style="color: red;">✗ Please save your current credentials first</span>');
                $button.prop('disabled', false).text('🔄 Refresh API Secret');
                return;
            }

            $.ajax({
                url: '<?php echo esc_url(AUTOMUSE_API_URL); ?>/api/v1/auth/refresh-secret',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    site_id: siteId,
                    current_api_secret: currentSecret
                }),
                success: function(response) {
                    // Update the secret field with new value
                    $('#<?php echo AUTOMUSE_OPTION_API_SECRET; ?>').val(response.api_secret);

                    // Auto-save the new secret
                    $.post(automuseData.ajax_url, {
                        action: 'automuse_save_credentials',
                        nonce: automuseData.nonce,
                        <?php echo AUTOMUSE_FIELD_SITE_ID; ?>: response.site_id,
                        <?php echo AUTOMUSE_FIELD_API_SECRET; ?>: response.api_secret
                    }, function(saveResponse) {
                        if (saveResponse.success) {
                            $result.html('<span style="color: green;">✓ New secret generated and saved!</span>');
                            setTimeout(function() {
                                $result.fadeOut();
                            }, 5000);
                        } else {
                            $result.html('<span style="color: orange;">⚠ New secret generated but not saved. Please click Save Changes!</span>');
                        }
                    });
                },
                error: function(xhr) {
                    console.error('Secret refresh failed:', xhr);

                    var errorMsg = 'Failed to refresh secret';
                    if (xhr.responseJSON && xhr.responseJSON.detail) {
                        errorMsg = xhr.responseJSON.detail;
                    } else if (xhr.status === 401) {
                        errorMsg = 'Invalid credentials';
                    } else if (xhr.status === 0) {
                        errorMsg = 'Cannot connect to API server';
                    }

                    $result.html('<span style="color: red;">✗ ' + errorMsg + '</span>');
                },
                complete: function() {
                    $button.prop('disabled', false).text('🔄 Refresh API Secret');
                }
            });
        });
    });
</script>