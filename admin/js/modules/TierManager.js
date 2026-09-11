/**
 * Tier Manager
 * Handles tier information, feature limits, and UI updates
 */
const $ = window.jQuery;

export class TierManager {
    constructor(apiClient) {
        this.api = apiClient;
        this.tierInfo = null;
        this.features = null;
    }

    async load() {
        try {
            const data = await this.api.getTierInfo();
            this.tierInfo = data;
            this.features = data.features;
            this.updateUI(data);
            return data;
        } catch (error) {
            console.error('Failed to load tier info:', error);
            this.showError('Could not load tier information. Please refresh the page.');
            throw error;
        }
    }

    updateUI(tierInfo) {
        const tier = tierInfo.subscription_tier;
        const features = this.features;

        // Update tier name
        $('#automuse-tier-name').text(tier.toUpperCase());

        // Storage & Limits - Configs (X of Y format)
        $('#automuse-config-count').text(
            `${features.current_saved_configs} of ${features.max_saved_configs}`
        );

        // Schedules - show Daily and Weekly instead of count
        const scheduleText = [];
        const allowedFreqs = features.allowed_frequencies || [];
        if (allowedFreqs.includes('daily')) scheduleText.push('Daily');
        if (allowedFreqs.includes('weekly')) scheduleText.push('Weekly');
        if (scheduleText.length > 0) {
            $('#automuse-schedule-count').text(scheduleText.join(' and '));
        } else {
            $('#automuse-schedule-count').html('<span style="color: #d63638;">None available</span>');
        }

        // AI Authors
        if (features.can_generate_users) {
            const maxAuthors = features.max_generated_users;
            const currentAuthors = features.current_generated_users || 0;
            $('#automuse-author-info').text(`${currentAuthors} of ${maxAuthors}`);
        } else {
            $('#automuse-author-info').html('<span style="color: #d63638;">Upgrade to enable</span>');
        }

        // Realms - show "No Limit" for unlimited, not "Max null"
        if (features.max_realms === -1 || features.max_realms === null) {
            $('#automuse-realm-limit').text('No Limit');
        } else {
            $('#automuse-realm-limit').text(`Max ${features.max_realms}`);
        }

        // Generation Limits - Manual Posts
        const maxManual = features.max_monthly_manual_posts;
        if (maxManual > 0) {
            $('#automuse-manual-posts-limit').text(`${maxManual} per billing cycle`);
        } else {
            $('#automuse-manual-posts-limit').html('<span style="color: #d63638;">Not available</span>');
        }

        // Daily Scheduled Posts - show if available, with post count
        const maxPostsPerSchedule = features.max_posts_per_schedule;
        if (allowedFreqs.includes('daily')) {
            if (maxPostsPerSchedule === 1) {
                $('#automuse-daily-scheduled-limit').text('1 post per day');
            } else {
                $('#automuse-daily-scheduled-limit').text(`1-${maxPostsPerSchedule} posts per day`);
            }
        } else {
            $('#automuse-daily-scheduled-limit').html('<span style="color: #d63638;">Not available</span>');
        }

        // Weekly Scheduled Posts - always 1 post per week (fixed)
        if (allowedFreqs.includes('weekly')) {
            $('#automuse-weekly-scheduled-limit').text('1 post per week (fixed)');
        } else {
            $('#automuse-weekly-scheduled-limit').html('<span style="color: #d63638;">Not available</span>');
        }

        // Bulk Generation
        if (features.can_bulk_generate) {
            $('#automuse-bulk-status').html('<span style="color: #2271b1;">✓ Enabled</span>');
        } else {
            $('#automuse-bulk-status').html('<span style="color: #d63638;">✗ Upgrade to enable</span>');
        }

        // Post Frequencies - Show each frequency as enabled/disabled
        if (allowedFreqs.includes('daily')) {
            $('#automuse-freq-daily').html('<span style="color: #2271b1;">✓ Enabled</span>');
        } else {
            $('#automuse-freq-daily').html('<span style="color: #d63638;">✗ Disabled</span>');
        }

        if (allowedFreqs.includes('weekly')) {
            $('#automuse-freq-weekly').html('<span style="color: #2271b1;">✓ Enabled</span>');
        } else {
            $('#automuse-freq-weekly').html('<span style="color: #d63638;">✗ Disabled</span>');
        }

        // Comment Schedule Status
        if (features.can_automate_comments) {
            $('#automuse-comment-schedule-status').html('<span style="color: #2271b1;">✓ Available (every 8 hours)</span>');
        } else {
            $('#automuse-comment-schedule-status').html('<span style="color: #d63638;">✗ Upgrade to enable</span>');
        }

        // Features
        $('#automuse-feature-manual-posts').html(
            features.can_manual_generate_posts
                ? '<span style="color: #2271b1;">✓ Manual post generation</span>'
                : '<span style="color: #d63638;">✗ Manual post generation</span>'
        );

        $('#automuse-feature-daily-schedule').html(
            features.can_enable_daily
                ? '<span style="color: #2271b1;">✓ Daily scheduled posts</span>'
                : '<span style="color: #d63638;">✗ Daily scheduled posts</span>'
        );

        $('#automuse-feature-user-generation').html(
            features.can_generate_users
                ? '<span style="color: #2271b1;">✓ AI author generation</span>'
                : '<span style="color: #d63638;">✗ AI author generation</span>'
        );

        $('#automuse-feature-comment-automation').html(
            features.can_automate_comments
                ? '<span style="color: #2271b1;">✓ Comment automation</span>'
                : '<span style="color: #d63638;">✗ Comment automation</span>'
        );

        // Update quick stats if on dashboard page
        if ($('#stat-manual-posts').length) {
            // Load usage stats for detailed billing period tracking
            this.loadUsageStats();
        }

        // Show tier-specific notices (keep existing logic below)

        let configMsg = '';
        if (tier === 'free') {
            configMsg = '<strong>Free Tier:</strong> 1 saved configuration, 1 realm maximum';
        } else if (tier === 'premium') {
            configMsg = `<strong>Premium Tier:</strong> Up to ${features.max_saved_configs} saved configurations, unlimited realms`;
        } else {
            configMsg = '<strong>Enterprise Tier:</strong> 20 saved configurations, unlimited realms';
        }
        $('#automuse-config-tier-notice').html(configMsg).removeClass('warning locked').addClass('');

        // Show instructions for premium tier users (multiple configs)
        if (features.max_saved_configs > 1) {
            $('#automuse-config-instructions').show();
        } else {
            $('#automuse-config-instructions').hide();
        }

        // Realm limit enforcement
        if (features.max_realms === 1) {
            $('#automuse-realm-tier-notice')
                .html('<strong>Free Tier Limit:</strong> You can only create 1 realm. Upgrade to add more.')
                .removeClass('locked').addClass('warning').show();
        } else {
            $('#automuse-realm-tier-notice').hide();
        }

        this.updateFeatureUI(features);
    }

    updateFeatureUI(features) {
        // Manual post generation
        if (!features.can_manual_generate_posts) {
            $('#automuse-generate-locked').show();
            $('#automuse-generate-content').hide();
        } else {
            $('#automuse-generate-locked').hide();
            $('#automuse-generate-content').show();
        }

        if (!features.can_custom_articles) {
            $('#automuse-custom-article-locked').show();
            $('#automuse-custom-article-content').hide();
        } else {
            $('#automuse-custom-article-locked').hide();
            $('#automuse-custom-article-content').show();
        }

        // Bulk generation
        if (!features.can_bulk_generate) {
            $('#automuse-bulk-locked').show();
            $('#automuse-bulk-content').hide();
        } else {
            $('#automuse-bulk-locked').hide();
            $('#automuse-bulk-content').show();
        }

        // User generation
        if (!features.can_generate_users) {
            $('#automuse-users-locked').show();
            $('#automuse-users-content').hide();
        } else {
            $('#automuse-users-locked').hide();
            $('#automuse-users-content').show();
        }

        // Comment features
        if (!features.can_manual_generate_comments) {
            $('#automuse-manual-comments-locked').show();
            $('#automuse-manual-comments-content').hide();
        } else {
            $('#automuse-manual-comments-locked').hide();
            $('#automuse-manual-comments-content').show();
        }

        if (!features.can_automate_comments) {
            $('#automuse-comments-locked').show();
            $('#automuse-comments-content').hide();
        } else {
            $('#automuse-comments-locked').hide();
            $('#automuse-comments-content').show();
        }
    }

    canAddRealm(currentCount) {
        if (!this.features) return false;
        const maxRealms = this.features.max_realms;
        return maxRealms === null || currentCount < maxRealms;
    }

    getFeatures() {
        return this.features;
    }

    async loadUsageStats() {
        try {
            const stats = await this.api.getUsageStats();
            this.updateUsageStatsUI(stats);
        } catch (error) {
            console.error('Failed to load usage stats:', error);
            // Fall back to basic display
            $('#stat-daily-posts').text('-');
            $('#stat-manual-posts').text('-');
        }
    }

    updateUsageStatsUI(stats) {
        // Billing period info
        if (stats.billing_period && stats.billing_period.start) {
            const startDate = new Date(stats.billing_period.start);
            const endDate = new Date(stats.billing_period.end);
            const options = { month: 'short', day: 'numeric' };

            $('#automuse-billing-period').text(
                `(${startDate.toLocaleDateString('en-US', options)} - ${endDate.toLocaleDateString('en-US', options)})`
            );

            // Show billing period progress bar (for paid tiers)
            if (stats.tier !== 'free') {
                $('#automuse-period-progress').show();
                $('#automuse-period-bar').css('width', `${stats.billing_period.progress_percent || 0}%`);
                $('#automuse-days-remaining').text(
                    `${stats.billing_period.days_remaining} days remaining`
                );
            }
        } else {
            $('#automuse-billing-period').text('');
            $('#automuse-period-progress').hide();
        }

        // Manual posts
        const manualUsed = stats.manual_posts.used || 0;
        const manualLimit = stats.manual_posts.limit || 0;

        if (manualLimit > 0) {
            $('#stat-manual-posts').text(`${manualUsed} / ${manualLimit}`);
            const manualPercent = Math.min(100, (manualUsed / manualLimit) * 100);
            $('#manual-posts-progress-container').show();
            $('#manual-posts-progress').css('width', `${manualPercent}%`);

            // Color coding
            if (manualPercent >= 90) {
                $('#manual-posts-progress').addClass('danger').removeClass('warning');
            } else if (manualPercent >= 70) {
                $('#manual-posts-progress').addClass('warning').removeClass('danger');
            } else {
                $('#manual-posts-progress').removeClass('warning danger');
            }

            $('#manual-posts-remaining').text(`${stats.manual_posts.remaining} remaining this billing cycle`);
        } else {
            $('#stat-manual-posts').html('<span style="color: #646970;">N/A</span>');
            $('#manual-posts-progress-container').hide();
        }

        // Scheduled posts
        const scheduledGen = stats.scheduled_posts.generated || 0;
        const scheduledExpected = stats.scheduled_posts.expected || 0;

        $('#stat-scheduled-posts').text(scheduledGen);
        if (scheduledExpected > 0) {
            $('#stat-scheduled-expected').text(`Expected: ~${scheduledExpected} this billing cycle`);
        } else {
            $('#stat-scheduled-expected').text('No schedules enabled');
        }

        // Comments
        $('#stat-comments').text(stats.comments.generated || 0);

        // Daily posts
        const dailyUsed = stats.daily_posts.used || 0;
        const dailyLimit = stats.daily_posts.limit || 50;

        $('#stat-daily-posts').text(`${dailyUsed} / ${dailyLimit}`);
        const dailyPercent = Math.min(100, (dailyUsed / dailyLimit) * 100);
        $('#daily-posts-progress').css('width', `${dailyPercent}%`);

        if (dailyPercent >= 90) {
            $('#daily-posts-progress').addClass('danger').removeClass('warning');
        } else if (dailyPercent >= 70) {
            $('#daily-posts-progress').addClass('warning').removeClass('danger');
        } else {
            $('#daily-posts-progress').removeClass('warning danger');
        }

        $('#daily-posts-remaining').text(`${stats.daily_posts.remaining} remaining today`);
    }

    showError(message) {
        // Implement notification system
        console.error(message);
    }
}
