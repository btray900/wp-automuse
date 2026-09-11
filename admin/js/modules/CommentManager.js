/**
 * Comment Manager Module
 * Handles comment automation scheduling and manual comment generation
 */
const $ = window.jQuery;

export class CommentManager {
    constructor(apiClient, tierManager, notifier, config) {
        this.api = apiClient;
        this.tierManager = tierManager;
        this.notifier = notifier;
        this.config = config;
        this.scheduleId = null;
    }

    async loadSchedule() {
        try {
            const response = await this.api.getCommentSchedule();

            // Response is an array of schedules
            if (Array.isArray(response) && response.length > 0) {
                const schedule = response[0]; // Use first schedule
                this.scheduleId = schedule.id;

                // Map API fields to UI — is_active reflects real enabled state
                const uiSchedule = {
                    id: schedule.id,
                    is_enabled: schedule.is_active || false,
                    comments_per_run: schedule.comments_per_run || 3
                };

                this.updateUI(uiSchedule);
                return uiSchedule;
            } else {
                // Truly no schedule exists — create a default disabled one
                await this.createDefaultSchedule();
            }
        } catch (error) {
            // Don't show error for 403 (tier restriction) - user already knows this feature is locked
            if (error.status !== 403 && error.responseJSON?.status_code !== 403) {
                // Try to create default schedule if loading failed
                try {
                    await this.createDefaultSchedule();
                } catch (createError) {
                    this.notifier.error('Failed to load comment schedule');
                }
            }
        }
    }

    async createDefaultSchedule() {
        try {
            const defaultData = {
                comments_per_run: 3,
                runs_per_day: 3
            };

            const response = await this.api.updateCommentSchedule(defaultData);

            this.scheduleId = response.id;

            // Map to UI format
            const uiSchedule = {
                id: response.id,
                is_enabled: false,
                comments_per_run: response.comments_per_run || 3
            };

            this.updateUI(uiSchedule);
            return response;
        } catch (error) {
            console.error('Failed to create default schedule:', error);
            throw error;
        }
    }

    updateUI(schedule) {
        // Update toggle
        const isEnabled = schedule.is_enabled || false;
        $('#automuse-comments-toggle').prop('checked', isEnabled);

        // Update comments per run — dropdown follows toggle state
        $('#automuse-comments-per-run').val(schedule.comments_per_run || 3);
        $('#automuse-comments-per-run').prop('disabled', !isEnabled);

        // Update status
        const $status = $('#automuse-comments-status');
        const $card = $('#automuse-comments-card');

        if (schedule.is_enabled) {
            $card.removeClass('disabled');
            $status.removeClass('disabled').addClass('enabled');
            $status.html('<strong>Status:</strong> Enabled - Comments will be generated for new posts');
        } else {
            $card.addClass('disabled');
            $status.removeClass('enabled').addClass('disabled');
            $status.html('<strong>Status:</strong> Disabled');
        }

        // Handle tier locking
        this.handleTierLocking();
    }

    handleTierLocking() {
        const features = this.tierManager.getFeatures();
        if (!features) return;

        // Comment automation (premium only)
        if (!features.can_automate_comments) {
            $('#automuse-comments-locked').show();
            $('#automuse-comments-toggle').prop('disabled', true);
            $('#automuse-comments-per-run').prop('disabled', true);
        } else {
            $('#automuse-comments-locked').hide();
        }

        // Manual comment generation (premium only)
        if (!features.can_manual_generate_comments) {
            $('#automuse-manual-comments-locked').show();
            $('#automuse-manual-generate-comments').prop('disabled', true);
        } else {
            $('#automuse-manual-comments-locked').hide();
        }
    }

    async toggleSchedule(enabled) {
        try {
            if (enabled) {
                // Enabling - activate schedule if it exists, otherwise create it
                if (!this.scheduleId) {
                    try {
                        await this.createDefaultSchedule();
                    } catch (createError) {
                        const detail = createError.responseJSON?.detail || '';
                        if (detail.includes('already exists')) {
                            // DB has a schedule JS doesn't know about — reload to pick it up
                            await this.loadSchedule();
                            if (!this.scheduleId) throw createError;
                        } else {
                            throw createError;
                        }
                    }
                }
                // Now activate it
                await this.activateSchedule();
                this.notifier.success('Comment automation enabled');
            } else {
                // Disabling - deactivate the schedule (don't delete it)
                if (!this.scheduleId) {
                    this.notifier.error('No schedule to disable');
                    return;
                }

                await this.deactivateSchedule();
                this.notifier.success('Comment automation disabled');
            }
        } catch (error) {
            console.error('Failed to toggle comment schedule:', error);
            const msg = error.responseJSON?.detail || 'Failed to update comment schedule';
            this.notifier.error(msg);

            // Revert toggle
            $('#automuse-comments-toggle').prop('checked', !enabled);
        }
    }

    async activateSchedule() {
        if (!this.scheduleId) {
            throw new Error('No schedule to activate');
        }

        try {
            const response = await this.api.activateCommentSchedule(this.scheduleId);

            const $status = $('#automuse-comments-status');
            const $card = $('#automuse-comments-card');

            $card.removeClass('disabled');
            $status.removeClass('disabled').addClass('enabled');
            $status.html('<strong>Status:</strong> Enabled - Comments will be generated for new posts');
            $('#automuse-comments-toggle').prop('checked', true);

            return response;
        } catch (error) {
            console.error('Failed to activate schedule:', error);
            throw error;
        }
    }

    async deactivateSchedule() {
        if (!this.scheduleId) {
            throw new Error('No schedule to deactivate');
        }

        try {
            const response = await this.api.deactivateCommentSchedule(this.scheduleId);

            const $status = $('#automuse-comments-status');
            const $card = $('#automuse-comments-card');

            $card.addClass('disabled');
            $status.removeClass('enabled').addClass('disabled');
            $status.html('<strong>Status:</strong> Disabled');
            $('#automuse-comments-toggle').prop('checked', false);

            return response;
        } catch (error) {
            console.error('Failed to deactivate schedule:', error);
            throw error;
        }
    }

    async deleteSchedule() {
        if (!this.scheduleId) {
            throw new Error('No schedule to delete');
        }

        try {
            await this.api.deleteCommentSchedule(this.scheduleId);
            this.scheduleId = null;
        } catch (error) {
            console.error('Failed to delete schedule:', error);
            throw error;
        }
    }

    async updateSettings() {
        const commentsPerRun = parseInt($('#automuse-comments-per-run').val());

        if (commentsPerRun < 1 || commentsPerRun > 10) {
            this.notifier.error('Invalid comment count. Must be between 1 and 10.');
            return;
        }

        if (!this.scheduleId) {
            return; // Nothing to update
        }

        try {
            await this.api.patchCommentSchedule(this.scheduleId, {
                comments_per_run: commentsPerRun,
                runs_per_day: 3
            });
            this.notifier.success('Comment settings updated');
        } catch (error) {
            const msg = error.responseJSON?.detail || 'Failed to update settings';
            this.notifier.error(msg);
        }
    }

    async manualGenerateComments() {
        const count = parseInt($('#automuse-manual-comments-count').val());
        const targetType = $('input[name="automuse-comment-target"]:checked').val();
        const statusEl = '#automuse-comment-gen-status';
        let postId = null;

        if (targetType === 'specific') {
            postId = parseInt($('#automuse-manual-comments-post').val());
            if (!postId) {
                this.notifier.showInline(statusEl, 'Please select a specific post', 'error');
                return;
            }
        }

        if (count < 1 || count > 10) {
            this.notifier.showInline(statusEl, 'Please enter a valid count (1-10)', 'error');
            return;
        }

        const $btn = $('#automuse-manual-generate-comments');
        $btn.prop('disabled', true).text('Generating...');
        this.notifier.clearInline(statusEl);
        this.notifier.showInline(statusEl, 'Generating comments, please wait...', 'info');

        try {
            const response = await $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'automuse_manual_generate_comments',
                    nonce: this.config.nonce,
                    count: count,
                    post_id: postId
                }
            });

            if (response.success) {
                const data = response.data;
                let message = `✓ Generated ${data.generated} comments successfully!`;
                if (data.remaining !== undefined) {
                    message += ` (${data.remaining} remaining today)`;
                }
                this.notifier.showInline(statusEl, message, 'success');

                // Reload tier info to update daily limit
                await this.tierManager.load();
            } else {
                this.notifier.showInline(statusEl, response.data || 'Failed to generate comments', 'error');
            }
        } catch (error) {
            console.error('Manual comment generation error:', error);
            this.notifier.showInline(statusEl, 'Failed to generate comments: ' + error.statusText, 'error');
        } finally {
            $btn.prop('disabled', false).text('Generate Comments');
        }
    }

    async triggerComments() {
        const $btn = $('#automuse-trigger-comments-btn');
        $btn.prop('disabled', true).text('Triggering...');

        try {
            const response = await $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'automuse_trigger_comments',
                    nonce: this.config.nonce
                }
            });

            if (response.success) {
                const data = response.data;
                this.notifier.success(`Comment generation triggered! ${data.message}`);
            } else {
                this.notifier.error(response.data || 'Failed to trigger comments');
            }
        } catch (error) {
            console.error('Trigger comments error:', error);
            this.notifier.error('Failed to trigger comments: ' + error.statusText);
        } finally {
            $btn.prop('disabled', false).text('🚀 Trigger Comment Generation Now');
        }
    }

    bindEvents() {
        // Comment schedule toggle — synchronously controls dropdown state
        $('#automuse-comments-toggle').off('change').on('change', (e) => {
            const enabled = $(e.currentTarget).prop('checked');
            $('#automuse-comments-per-run').prop('disabled', !enabled);
            this.toggleSchedule(enabled);
        });

        // Comments per run — only update if schedule is enabled, never re-enable the schedule
        $('#automuse-comments-per-run').off('change').on('change', () => {
            if ($('#automuse-comments-toggle').prop('checked')) {
                this.updateSettings();
            }
        });

        // Manual comment generation
        $('#automuse-manual-generate-comments').off('click').on('click', () => {
            this.manualGenerateComments();
        });

        // Trigger comments now (testing)
        $('#automuse-trigger-comments-btn').off('click').on('click', () => {
            this.triggerComments();
        });

        // Radio button toggle for target post selection
        $('input[name="automuse-comment-target"]').off('change').on('change', (e) => {
            const targetType = $(e.currentTarget).val();
            if (targetType === 'specific') {
                $('#automuse-manual-comments-post').show();
                $('#automuse-comment-specific-desc').show();
                this.loadPublishedPosts();
            } else {
                $('#automuse-manual-comments-post').hide().val('');
                $('#automuse-comment-specific-desc').hide();
            }
        });
    }

    async loadPublishedPosts() {
        const $select = $('#automuse-manual-comments-post');

        try {
            const response = await $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'automuse_get_published_posts',
                    nonce: this.config.nonce
                }
            });

            if (response.success && response.data.posts) {
                $select.html('<option value="">Select a post...</option>');
                response.data.posts.forEach(post => {
                    $select.append(`<option value="${post.id}">${post.title}</option>`);
                });
            }
        } catch (error) {
            console.error('Failed to load published posts:', error);
            this.notifier.error('Failed to load published posts');
        }
    }
}
