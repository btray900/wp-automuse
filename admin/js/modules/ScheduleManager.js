/**
 * Schedule Manager Module
 * Handles post scheduling (weekly and daily schedules)
 */
const $ = window.jQuery;

export class ScheduleManager {
    constructor(apiClient, tierManager, notifier) {
        this.api = apiClient;
        this.tierManager = tierManager;
        this.notifier = notifier;
        this.weeklyScheduleId = null;
        this.dailyScheduleId = null;
        this.availableConfigs = [];
    }

    async load() {
        try {
            const response = await this.api.getSchedules();

            if (!response || !response.schedules) {
                throw new Error('Invalid schedule data structure');
            }

            const weeklySchedule = response.schedules.weekly || {};
            const dailySchedule = response.schedules.daily || {};
            this.availableConfigs = response.available_configs || [];

            this.weeklyScheduleId = weeklySchedule.id;
            this.dailyScheduleId = dailySchedule.id;

            this.populateConfigDropdowns();
            this.updateUI('weekly', weeklySchedule);
            this.updateUI('daily', dailySchedule);
            this.handleTierLocking();

            return response;
        } catch (error) {
            console.error('Failed to load schedules:', error);
            this.notifier.error('Failed to load schedules');
            throw error;
        }
    }

    populateConfigDropdowns() {
        const selectors = [
            '#automuse-weekly-config',
            '#automuse-daily-config',
            '#automuse-single-config',
            '#automuse-bulk-config'
        ];

        selectors.forEach(selector => {
            const $select = $(selector);
            $select.empty();
            $select.append('<option value="">Select a configuration...</option>');

            this.availableConfigs.forEach(cfg => {
                const displayName = cfg.name + (cfg.is_default ? ' (Default)' : '');
                $select.append(`<option value="${cfg.id}">${displayName}</option>`);
            });
        });

        // Initially disable manual generation (unified form)
        $('#automuse-manual-generate').prop('disabled', true);
        $('#automuse-manual-no-config-notice').show();
    }

    updateUI(frequency, schedule = {}) {
        const prefix = frequency === 'weekly' ? 'automuse-weekly' : 'automuse-daily';

        // Update toggle
        $(`#${prefix}-toggle`).prop('checked', schedule.is_enabled || false);

        // Update config selection
        if (schedule.config_id) {
            $(`#${prefix}-config`).val(schedule.config_id);
        }

        // Update posts per day (daily only)
        if (frequency === 'daily' && schedule.posts_per_day) {
            $('#automuse-daily-posts').val(schedule.posts_per_day);
        }

        // Update status
        this.updateStatus(frequency, schedule);

        // Enable/disable toggle based on config
        setTimeout(() => {
            const hasConfig = $(`#${prefix}-config`).val();
            $(`#${prefix}-toggle`).prop('disabled', !hasConfig);

            if (!hasConfig) {
                const $status = $(`#${prefix}-status`);
                $status.removeClass('enabled').addClass('disabled');
                $status.html('<strong>Status:</strong> Disabled - Select a configuration to enable');
            }
        }, 100);
    }

    updateStatus(frequency, schedule) {
        const prefix = frequency === 'weekly' ? 'automuse-weekly' : 'automuse-daily';
        const $status = $(`#${prefix}-status`);
        const $help = $(`#${prefix}-help`);
        if (schedule.is_enabled) {
            $status.removeClass('disabled').addClass('enabled');
            $help.hide();

            const nextRun = schedule.next_run ?
                new Date(schedule.next_run).toLocaleString() :
                'Calculating...';

            let statusHtml = '<strong>Status:</strong> Enabled';
            if (schedule.first_enabled_at) {
                statusHtml += `<span class="automuse-next-run">Next run: ${nextRun}</span>`;
            } else {
                statusHtml += '<span class="automuse-next-run">Will run immediately when you save</span>';
            }

            $status.html(statusHtml);
        } else {
            $status.removeClass('enabled').addClass('disabled');
            $status.html('<strong>Status:</strong> Disabled');
            $help.show();
        }
    }

    handleTierLocking() {
        const features = this.tierManager.getFeatures();
        if (!features) return;

        // Daily schedule (free tier can't enable)
        if (!features.can_enable_daily) {
            $('#automuse-daily-locked').show();
            $('#automuse-daily-content').hide();
            $('#automuse-daily-toggle').prop('disabled', true);
            $('#automuse-daily-config').prop('disabled', true);
            $('#automuse-daily-posts').prop('disabled', true);
        } else {
            $('#automuse-daily-locked').hide();
            $('#automuse-daily-content').show();
        }

        // Posts per day (premium = up to max_posts_per_schedule)
        const tier = this.tierManager.tierInfo?.subscription_tier;
        const maxPostsPerSchedule = features.max_posts_per_schedule || 1;
        if (tier === 'premium') {
            $('#automuse-daily-posts').prop('disabled', false);
            // Remove options exceeding tier limit
            $('#automuse-daily-posts option').each(function() {
                if (parseInt($(this).val()) > maxPostsPerSchedule) {
                    $(this).remove();
                }
            });
        }

        // Single post generation
        this.updateManualGeneration('single', features.can_manual_generate_posts);

        // Bulk generation
        this.updateManualGeneration('bulk', features.can_bulk_generate);
    }

    updateManualGeneration(type, canGenerate) {
        const configSelector = `#automuse-${type}-config`;
        const buttonSelector = `#automuse-${type}-generate`;
        const noticeSelector = `#automuse-${type}-no-config-notice`;

        if (!canGenerate) {
            $(buttonSelector).prop('disabled', true);
            $(noticeSelector).hide();
        } else {
            const hasConfig = $(configSelector).val();
            $(buttonSelector).prop('disabled', !hasConfig);
            $(noticeSelector).toggle(!hasConfig);
        }
    }

    async toggleSchedule(frequency, enabled) {
        const prefix = `automuse-${frequency}`;
        const configId = $(`#${prefix}-config`).val();

        if (enabled && !configId) {
            this.notifier.error('Please select a configuration first');
            $(`#${prefix}-toggle`).prop('checked', false);
            return;
        }

        const data = {
            is_enabled: enabled
        };

        // Always send config_id if one is selected
        if (configId) {
            data.config_id = parseInt(configId);
        }

        if (frequency === 'daily') {
            data.posts_per_day = parseInt($('#automuse-daily-posts').val()) || 1;
        } else {
            data.posts_per_day = 1;
        }

        await this.update(frequency, data);
    }

    async updateConfig(frequency, configId) {
        const isEnabled = $(`#automuse-${frequency}-toggle`).prop('checked');

        const data = {
            is_enabled: isEnabled,
            config_id: configId
        };

        if (frequency === 'daily') {
            data.posts_per_day = parseInt($('#automuse-daily-posts').val()) || 1;
        } else {
            data.posts_per_day = 1;
        }

        await this.update(frequency, data);
    }

    async updatePostsPerDay(frequency, postsPerDay) {
        const isEnabled = $(`#automuse-${frequency}-toggle`).prop('checked');
        const configId = $(`#automuse-${frequency}-config`).val();
        await this.update(frequency, {
            is_enabled: isEnabled,
            config_id: configId ? parseInt(configId) : null,
            posts_per_day: postsPerDay
        });
    }

    async update(frequency, data) {
        const scheduleId = frequency === 'weekly' ? this.weeklyScheduleId : this.dailyScheduleId;

        if (!scheduleId) {
            this.notifier.error('Schedule not found');
            return;
        }

        const inlineStatus = `#automuse-${frequency}-inline-status`;

        try {
            const response = await this.api.updateSchedule(frequency, data);

            this.updateUI(frequency, response);

            // If first time enabling, show inline progress and trigger immediate generation
            if (response.trigger_immediate_generation && response.config_id) {
                this.notifier.clearInline(inlineStatus);
                this.notifier.showInline(inlineStatus, '<span class="automuse-spinner"></span> Generating your first post now&hellip; this may take up to 30 seconds.', 'info', false);
                try {
                    const genResponse = await this.api.request('POST', '/premium/bulk-generate', {
                        config_id: response.config_id,
                        count: 1
                    });
                    const result = genResponse.results?.[0];
                    if (result?.success) {
                        this.notifier.showInline(
                            inlineStatus,
                            `✓ First post created! <a href="${result.post_url}" target="_blank">View Post</a>`,
                            'success',
                            false
                        );
                    } else {
                        this.notifier.showInline(
                            inlineStatus,
                            'Failed to generate first post: ' + (result?.error || 'Unknown error'),
                            'error'
                        );
                    }
                } catch (genError) {
                    const msg = genError.responseJSON?.detail || 'Failed to generate first post';
                    this.notifier.showInline(inlineStatus, msg, 'error');
                }
                // Reload to get updated state
                await this.load();
            } else {
                this.notifier.showInline(inlineStatus, 'Schedule updated successfully', 'success');
            }
        } catch (error) {
            console.error(`Failed to update ${frequency} schedule:`, error);
            let msg = 'Failed to update schedule';
            const detail = error.responseJSON?.detail;
            if (detail) {
                if (Array.isArray(detail)) {
                    msg += ': ' + detail.map(e => e.msg || JSON.stringify(e)).join(', ');
                } else if (typeof detail === 'string') {
                    msg += ': ' + detail;
                }
            }
            this.notifier.showInline(inlineStatus, msg, 'error');
        }
    }

    bindEvents() {
        // Weekly toggle
        $('#automuse-weekly-toggle').off('change').on('change', (e) => {
            this.toggleSchedule('weekly', $(e.currentTarget).prop('checked'));
        });

        // Daily toggle
        $('#automuse-daily-toggle').off('change').on('change', (e) => {
            this.toggleSchedule('daily', $(e.currentTarget).prop('checked'));
        });

        // Config changes
        $('#automuse-weekly-config').off('change').on('change', (e) => {
            const configId = $(e.currentTarget).val();
            if (configId) {
                $('#automuse-weekly-toggle').prop('disabled', false);
                this.updateConfig('weekly', parseInt(configId));
            } else {
                $('#automuse-weekly-toggle').prop('disabled', true);
                const $status = $('#automuse-weekly-status');
                $status.removeClass('enabled').addClass('disabled');
                $status.html('<strong>Status:</strong> Disabled - Select a configuration to enable');
            }
        });

        $('#automuse-daily-config').off('change').on('change', (e) => {
            const configId = $(e.currentTarget).val();
            if (configId) {
                $('#automuse-daily-toggle').prop('disabled', false);
                this.updateConfig('daily', parseInt(configId));
            } else {
                $('#automuse-daily-toggle').prop('disabled', true);
                const $status = $('#automuse-daily-status');
                $status.removeClass('enabled').addClass('disabled');
                $status.html('<strong>Status:</strong> Disabled - Select a configuration to enable');
            }
        });

        // Posts per day
        $('#automuse-daily-posts').off('change').on('change', (e) => {
            const postsPerDay = parseInt($(e.currentTarget).val());
            this.updatePostsPerDay('daily', postsPerDay);
        });

    }
}
