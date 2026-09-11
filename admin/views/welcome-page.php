<?php

/**
 * Welcome/Registration Screen
 * Shown when user first activates plugin and has no valid credentials
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap automuse-welcome">
    <h1>Welcome to WP Auto Muse Pro! 🎉</h1>

    <div class="automuse-welcome-card">
        <h2>Get Started in 30 Seconds</h2>
        <p>Enter your email to create your free account and start generating AI content.</p>

        <div id="automuse-registration-form">
            <label for="automuse-reg-email">Email Address:</label>
            <input type="email" id="automuse-reg-email" class="regular-text"
                placeholder="you@example.com" required />

            <p class="description">
                ✓ Start with <strong>free tier</strong> - no credit card required<br>
                ✓ 100 posts per month included<br>
                ✓ Upgrade anytime for advanced features
            </p>

            <button type="button" id="automuse-register-btn" class="button button-primary button-hero">
                Create Free Account
            </button>

            <div id="automuse-reg-result"></div>
        </div>

        <p class="automuse-existing-user">
            Already have credentials?
            <a href="?page=automuse-settings">Enter them manually in Settings</a>
        </p>

        <p class="automuse-skip-note">
            <em>Note: You must either register here or enter valid credentials in Settings to use the plugin.</em>
        </p>
    </div>

    <!-- Features Preview -->
    <div class="automuse-features">
        <h3>What You'll Get</h3>
        <div class="feature-grid">
            <div class="feature">
                <span class="dashicons dashicons-edit-large"></span>
                <h4>AI Content Generation</h4>
                <p>Generate unique blog posts with custom schemas</p>
            </div>
            <div class="feature">
                <span class="dashicons dashicons-calendar-alt"></span>
                <h4>Automated Scheduling</h4>
                <p>Set up weekly, daily, or hourly post schedules</p>
            </div>
            <div class="feature">
                <span class="dashicons dashicons-groups"></span>
                <h4>User Generation (Premium)</h4>
                <p>Create realistic user profiles automatically</p>
            </div>
            <div class="feature">
                <span class="dashicons dashicons-admin-comments"></span>
                <h4>Comment Automation (Premium)</h4>
                <p>Generate authentic comments on your posts</p>
            </div>
        </div>
    </div>
</div>

<style>
    .automuse-welcome {
        max-width: 900px;
        margin: 40px auto;
    }

    .automuse-welcome h1 {
        font-size: 32px;
        margin-bottom: 20px;
    }

    .automuse-welcome-card {
        background: #fff;
        padding: 40px;
        border: 1px solid #ccd0d4;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
        margin: 20px 0;
    }

    .automuse-welcome-card h2 {
        margin-top: 0;
        font-size: 24px;
    }

    .automuse-welcome-card>p {
        font-size: 16px;
        color: #50575e;
    }

    #automuse-registration-form {
        max-width: 500px;
        margin: 30px 0;
    }

    #automuse-registration-form label {
        display: block;
        font-weight: 600;
        margin-bottom: 8px;
        font-size: 14px;
    }

    #automuse-registration-form input[type="email"] {
        width: 100%;
        margin-bottom: 15px;
        padding: 8px 12px;
        font-size: 16px;
    }

    #automuse-registration-form .description {
        background: #f0f6fc;
        border-left: 4px solid #0073aa;
        padding: 12px 16px;
        margin: 20px 0;
        font-size: 14px;
        line-height: 1.6;
    }

    #automuse-registration-form .button-hero {
        padding: 12px 36px;
        height: auto;
        font-size: 16px;
    }

    #automuse-reg-result {
        margin-top: 15px;
    }

    #automuse-reg-result p {
        padding: 12px 16px;
        border-radius: 4px;
        margin: 0;
    }

    #automuse-reg-result .success {
        background: #d5f4e6;
        border-left: 4px solid #00a32a;
        color: #00471d;
        font-weight: 600;
    }

    #automuse-reg-result .error {
        background: #fce8e8;
        border-left: 4px solid #d63638;
        color: #8a0000;
    }

    .automuse-existing-user {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #dcdcde;
        text-align: center;
        color: #646970;
        font-size: 14px;
    }

    .automuse-existing-user a {
        font-weight: 600;
    }

    .automuse-skip-note {
        text-align: center;
        color: #646970;
        font-size: 13px;
        margin-top: 15px;
    }

    .automuse-features {
        background: #f0f6fc;
        padding: 30px;
        border-left: 4px solid #0073aa;
    }

    .automuse-features h3 {
        margin-top: 0;
        font-size: 20px;
    }

    .feature-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .feature {
        text-align: center;
        padding: 20px;
        background: #fff;
        border-radius: 4px;
    }

    .feature .dashicons {
        font-size: 48px;
        width: 48px;
        height: 48px;
        color: #0073aa;
    }

    .feature h4 {
        margin: 10px 0;
        font-size: 16px;
    }

    .feature p {
        margin: 0;
        color: #646970;
        font-size: 14px;
    }
</style>

<script>
    jQuery(document).ready(function($) {
        $('#automuse-register-btn').on('click', function() {
            var $btn = $(this);
            var $result = $('#automuse-reg-result');
            var email = $('#automuse-reg-email').val().trim();

            if (!email) {
                $result.html('<p class="error">Please enter your email address</p>');
                return;
            }

            // Basic email validation
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                $result.html('<p class="error">Please enter a valid email address</p>');
                return;
            }

            $btn.prop('disabled', true).text('Creating account...');
            $result.html('');

            // Get site URL for site_id
            var siteUrl = '<?php echo esc_js(get_site_url()); ?>';

            $.ajax({
                url: '<?php echo esc_url(AUTOMUSE_API_URL); ?>/api/v1/auth/register',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    email: email,
                    site_id: siteUrl
                }),
                success: function(response) {
                    // Save credentials to WordPress
                    $.post(ajaxurl, {
                        action: 'automuse_save_credentials',
                        nonce: '<?php echo wp_create_nonce("automuse_nonce"); ?>',
                        site_id: response.site_id,
                        api_secret: response.api_secret
                    }, function(saveResponse) {
                        if (saveResponse.success) {
                            $result.html('<p class="success">✓ Account created successfully! Redirecting...</p>');
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);
                        } else {
                            $result.html('<p class="error">Failed to save credentials. Please try again.</p>');
                            $btn.prop('disabled', false).text('Create Free Account');
                        }
                    });
                },
                error: function(xhr) {
                    console.error('Registration failed:', xhr);

                    var errorMsg = 'Registration failed. Please try again.';

                    if (xhr.responseJSON && xhr.responseJSON.detail) {
                        errorMsg = xhr.responseJSON.detail;
                    } else if (xhr.status === 0) {
                        errorMsg = 'Cannot connect to API server. Please check your connection.';
                    } else if (xhr.status === 400) {
                        errorMsg = 'Invalid email or site already registered.';
                    } else if (xhr.status === 500) {
                        errorMsg = 'Server error. Please try again later.';
                    }

                    $result.html('<p class="error">' + errorMsg + '</p>');
                    $btn.prop('disabled', false).text('Create Free Account');
                }
            });
        });

        // Allow Enter key to submit
        $('#automuse-reg-email').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#automuse-register-btn').click();
            }
        });
    });
</script>