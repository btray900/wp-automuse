/**
 * Manual Generation Manager Module
 * Handles single and bulk post generation
 */
const $ = window.jQuery;

export class ManualGenerationManager {
    constructor(apiClient, tierManager, notifier, config) {
        this.api = apiClient;
        this.tierManager = tierManager;
        this.notifier = notifier;
        this.config = config;
        this.availableConfigs = [];
        this.availableCategories = config.availableCategories || [];
        this.availableTags = config.availableTags || [];
    }

    async loadConfigs() {
        try {
            const configs = await this.api.getConfigs();
            this.availableConfigs = configs;
            this.populateConfigDropdowns();
        } catch (error) {
            console.error('Failed to load configs for manual generation:', error);
            // Still populate term selectors even if config load fails
            this.populateCustomArticleTermOptions();
        }
    }

    populateConfigDropdowns() {
        const $select = $('#automuse-manual-config');

        // Clear existing options except first
        $select.find('option:not(:first)').remove();

        // Add configs
        this.availableConfigs.forEach(config => {
            const option = `<option value="${config.id}">${config.name}</option>`;
            $select.append(option);
        });

        // Handle tier locking
        this.handleTierLocking();
        this.populateCustomArticleTermOptions();

        // Trigger change to update button states
        $select.trigger('change');
    }

    populateCustomArticleTermOptions() {
        this.populateTermSelect('#automuse-custom-categories', this.availableCategories, 'No categories found');
        this.populateTermSelect('#automuse-custom-tags', this.availableTags, 'No tags found');
    }

    populateTermSelect(selector, options, emptyLabel) {
        const $select = $(selector);
        if (!$select.length) return;

        $select.empty();

        if (!options.length) {
            $select.append($('<option>').val('').text(emptyLabel));
            return;
        }

        options.forEach((option) => {
            $select.append($('<option>').val(option.name).text(option.name));
        });
    }

    handleTierLocking() {
        const features = this.tierManager.getFeatures();
        if (!features) return;

        // Manual generation (Premium)
        if (!features.can_manual_generate_posts) {
            $('#automuse-generate-locked').show();
            $('#automuse-generate-content').hide();
        } else {
            $('#automuse-generate-locked').hide();
            $('#automuse-generate-content').show();

            // Show/hide bulk count field based on Premium tier
            if (features.can_bulk_generate) {
                $('#automuse-bulk-count-wrapper').show();
                $('#automuse-generate-description').text('Generate one or multiple posts on-demand using your saved configurations. Posts count toward your billing cycle usage limit.');

                // Cap the max to daily remaining posts
                const dailyUsed = features.daily_posts_generated || 0;
                const dailyLimit = features.max_daily_posts || 15;
                const dailyRemaining = Math.max(1, dailyLimit - dailyUsed);
                const maxBulk = Math.min(dailyRemaining, 10);
                $('#automuse-manual-count').attr('max', maxBulk).val(Math.min(parseInt($('#automuse-manual-count').val()) || 1, maxBulk));
            } else {
                $('#automuse-bulk-count-wrapper').hide();
                $('#automuse-generate-description').text('Generate a single post on-demand using your saved configurations. Posts count toward your billing cycle usage limit.');
            }
        }

        if (features.can_custom_articles) {
            $('#automuse-custom-article-locked').hide();
            $('#automuse-custom-article-content').show();
        } else {
            $('#automuse-custom-article-locked').show();
            $('#automuse-custom-article-content').hide();
        }
    }

    getSelectedValues(selector) {
        return ($(selector).val() || []).filter(Boolean);
    }

    async manualGenerate() {
        const configId = $('#automuse-manual-config').val();
        const countInput = $('#automuse-manual-count');
        const count = countInput.is(':visible') ? parseInt(countInput.val()) || 1 : 1;

        if (!configId) {
            this.notifier.showInline('#automuse-manual-gen-status', 'Please select a configuration', 'error');
            return;
        }

        const features = this.tierManager.getFeatures();
        const dailyUsed = features ? (features.daily_posts_generated || 0) : 0;
        const dailyLimit = features ? (features.max_daily_posts || 15) : 15;
        const dailyRemaining = Math.max(0, dailyLimit - dailyUsed);
        const maxAllowed = Math.min(dailyRemaining, 10);

        if (count < 1 || count > maxAllowed) {
            this.notifier.showInline('#automuse-manual-gen-status', `Please enter a valid count (1-${maxAllowed}). You have ${dailyRemaining} daily posts remaining.`, 'error');
            return;
        }

        const $btn = $('#automuse-manual-generate');
        const originalText = $btn.text();
        const statusEl = '#automuse-manual-gen-status';
        $btn.prop('disabled', true).text('Generating...');
        this.notifier.clearInline(statusEl);
        this.notifier.showInline(statusEl, 'Generating content — this may take up to 60 seconds while we write, research, and add hyperlinks. Please wait...', 'info');

        try {
            const data = {
                config_id: parseInt(configId),
                count: count
            };

            const response = await this.api.request('POST', '/premium/bulk-generate', data);

            if (response.status === 'completed' && response.results) {
                const successful = response.successful || 0;
                const failed = response.failed || 0;

                if (count === 1 && successful === 1) {
                    const result = response.results[0];
                    this.notifier.showInline(statusEl, `✓ Post generated successfully! <a href="${result.post_url}" target="_blank">View Post</a>`, 'success');
                } else {
                    let message = `Generated ${successful} of ${count} posts successfully`;
                    if (failed > 0) {
                        message += ` (${failed} failed)`;
                    }

                    if (successful > 0) {
                        this.notifier.showInline(statusEl, `✓ ${message}`, 'success');
                    } else {
                        this.notifier.showInline(statusEl, 'All posts failed to generate', 'error');
                    }
                }

                // Show individual errors if any
                response.results.forEach((result, idx) => {
                    if (!result.success) {
                        console.error(`Post ${idx + 1} failed:`, result.error);
                    }
                });
            } else if (response.status === 'queued') {
                this.notifier.showInline(statusEl, `✓ Queued ${response.count} posts for generation! ${response.message || ''}`, 'success');
            } else {
                this.notifier.showInline(statusEl, 'Failed to generate posts: ' + (response.message || 'Unknown error'), 'error');
            }

            // Reload tier info to update usage limits
            await this.tierManager.load();
        } catch (error) {
            console.error('Manual generation error:', error);
            const msg = error.responseJSON?.detail || 'Failed to generate posts';
            this.notifier.showInline(statusEl, msg, 'error');
        } finally {
            $btn.prop('disabled', false).text(originalText);
        }
    }

    async generateScheduledPost() {
        // This is called by ScheduleManager for "Generate Now" test button
        const configId = $('#automuse-generate-test-config').val();

        if (!configId) {
            this.notifier.error('Please select a configuration');
            return;
        }

        const $btn = $('#automuse-generate-test-btn');
        $btn.prop('disabled', true).text('Generating...');
        this.notifier.info('Generating test post — this may take up to 60 seconds. Please wait...');

        try {
            const data = {
                config_id: parseInt(configId),
                count: 1
            };

            const response = await this.api.request('POST', '/premium/bulk-generate', data);
            const result = response.results[0];

            if (result.success) {
                this.notifier.success(`Test post generated! <a href="${result.post_url}" target="_blank">View Post</a>`);
            } else {
                this.notifier.error('Failed to generate test post: ' + (result.error || 'Unknown error'));
            }
        } catch (error) {
            console.error('Test generation error:', error);
            const msg = error.responseJSON?.detail || 'Failed to generate test post';
            this.notifier.error(msg);
        } finally {
            $btn.prop('disabled', false).text('🧪 Generate Test Post');
        }
    }

    async generateCustomArticle() {
        const systemRole = $('#automuse-custom-system-role').val().trim();
        const userRole = $('#automuse-custom-user-role').val().trim();
        const categories = this.getSelectedValues('#automuse-custom-categories');
        const tags = this.getSelectedValues('#automuse-custom-tags');
        const statusEl = '#automuse-custom-article-status';
        const $btn = $('#automuse-custom-article-generate');
        const originalText = $btn.text();

        if (!systemRole) {
            this.notifier.showInline(statusEl, 'Add an AI system role before generating.', 'error');
            return;
        }

        if (!userRole) {
            this.notifier.showInline(statusEl, 'Add a user role with the article brief before generating.', 'error');
            return;
        }

        $btn.prop('disabled', true).text('Generating...');
        this.notifier.clearInline(statusEl);
        this.notifier.showInline(statusEl, 'Generating article — this may take up to 60 seconds while we write, research, and add hyperlinks. Please wait...', 'info');

        try {
            const content = await this.api.generateCustomArticle({
                system_role: systemRole,
                user_role: userRole,
                categories,
                tags,
                generation_source: 'manual'
            });

            const postResponse = await this.api.createWordPressPost(content);
            const viewUrl = postResponse.data?.view_url || '#';
            const editUrl = postResponse.data?.edit_url || '#';

            this.notifier.showInline(
                statusEl,
                `✓ Custom article created successfully! <a href="${viewUrl}" target="_blank">View Post</a> or <a href="${editUrl}" target="_blank">Edit Post</a>.`,
                'success'
            );

            await this.tierManager.load();
        } catch (error) {
            console.error('Custom article generation error:', error);
            const msg = error.responseJSON?.detail || error.message || 'Failed to generate custom article';
            this.notifier.showInline(statusEl, msg, 'error');
        } finally {
            $btn.prop('disabled', false).text(originalText);
        }
    }

    bindEvents() {
        // Config selection change handler
        $('#automuse-manual-config').off('change').on('change', () => {
            const configId = $('#automuse-manual-config').val();
            if (configId && configId !== '') {
                $('#automuse-manual-no-config-notice').hide();
                $('#automuse-manual-generate').prop('disabled', false);
            } else {
                $('#automuse-manual-no-config-notice').show();
                $('#automuse-manual-generate').prop('disabled', true);
            }
        });

        // Manual post generation
        $('#automuse-manual-generate').off('click').on('click', () => {
            this.manualGenerate();
        });

        $('#automuse-custom-article-generate').off('click').on('click', () => {
            this.generateCustomArticle();
        });

        // Test generation (if exists on Schedules tab)
        $('#automuse-generate-test-btn').off('click').on('click', () => {
            this.generateScheduledPost();
        });
    }
}
