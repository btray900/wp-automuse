/**
 * AutoMuse Config Builder - Main Entry Point
 * Modern ES6 modular architecture
 */

import { ApiClient } from './modules/ApiClient.js';
import { PerformanceTracker } from './modules/PerformanceTracker.js';
import { TierManager } from './modules/TierManager.js';
import { ConfigManager } from './modules/ConfigManager.js';
import { SchemaBuilder } from './modules/SchemaBuilder.js';
import { ScheduleManager } from './modules/ScheduleManager.js';
import { UserManager } from './modules/UserManager.js';
import { CommentManager } from './modules/CommentManager.js';
import { ManualGenerationManager } from './modules/ManualGenerationManager.js';
import { Notifier } from './utils/Notifier.js';

const $ = window.jQuery;

class AutoMuseApp {
    constructor() {
        // Get config from WordPress
        this.config = window.automuseConfigData;

        // Initialize modules
        this.notifier = new Notifier();
        this.api = new ApiClient(this.config);
        this.performance = new PerformanceTracker(this.api);
        this.tierManager = new TierManager(this.api);
        this.configManager = new ConfigManager(this.api, this.notifier);
        this.schemaBuilder = new SchemaBuilder(this.configManager, this.tierManager, this.notifier);
        this.scheduleManager = new ScheduleManager(this.api, this.tierManager, this.notifier);
        this.userManager = new UserManager(this.api, this.tierManager, this.notifier, this.config);
        this.commentManager = new CommentManager(this.api, this.tierManager, this.notifier, this.config);
        this.manualGen = new ManualGenerationManager(this.api, this.tierManager, this.notifier, this.config);

        // State
        this.currentTab = 'config';
    }

    async init() {
        // Collect performance metrics
        setTimeout(() => this.performance.collect(), 100);

        // Initialize UI
        this.initTabs();
        this.bindEvents();

        // Load initial data
        try {
            await this.tierManager.load();
            await this.configManager.loadAll();
            await this.scheduleManager.load();
            await this.manualGen.loadConfigs();

            // Only load premium features if tier has access
            const features = this.tierManager.getFeatures();
            if (features.can_generate_users) {
                await this.userManager.loadUsers();
            }
            if (features.can_automate_comments) {
                await this.commentManager.loadSchedule();
            }
        } catch (error) {
            console.error('Failed to initialize app:', error);
            this.notifier.error('Failed to load initial data. Please refresh the page.');
        }
    }

    initTabs() {
        $('.automuse-tab').on('click', (e) => {
            const tabName = $(e.currentTarget).data('tab');
            $('.automuse-tab').removeClass('active');
            $('.automuse-tab-content').removeClass('active');
            $(e.currentTarget).addClass('active');
            $(`#automuse-tab-${tabName}`).addClass('active');
            this.currentTab = tabName;
        });
    }

    bindEvents() {
        // Tier info
        $('#automuse-refresh-tier').on('click', () => this.tierManager.load());

        // Config management - auto-load when selected from dropdown
        $('#automuse-config-select').off('change').on('change', () => {
            const selectedValue = $('#automuse-config-select').val();
            if (selectedValue) {
                this.configManager.loadSelected();
                this.renderAll();
            }
        });

        $('#automuse-new-config').off('click').on('click', () => {
            // Check if user already has configs and is at their tier limit
            const features = this.tierManager.getFeatures();
            if (features && features.max_saved_configs === 1 && features.current_saved_configs >= 1) {
                const tierName = this.tierManager.tierInfo.subscription_tier.toUpperCase();
                if (!confirm(
                    `You are on the ${tierName} tier which allows only 1 saved configuration.\n\n` +
                    `You already have a configuration saved. If you create a new one, you won't be able to save it without first deleting your existing configuration.\n\n` +
                    `Continue anyway?`
                )) {
                    return;
                }
            }
            this.configManager.new();
            this.renderAll();
        });

        $('#automuse-save-config').off('click').on('click', async () => {
            await this.configManager.save();
            await this.tierManager.load();
            await this.scheduleManager.load(); // Reload schedules to update config dropdowns
            await this.manualGen.loadConfigs(); // Reload manual generation config dropdowns
        });

        $('#automuse-delete-config').off('click').on('click', async () => {
            await this.configManager.delete();
            await this.tierManager.load();
            await this.scheduleManager.load(); // Reload schedules after deletion
            await this.manualGen.loadConfigs(); // Reload manual generation config dropdowns
            this.renderAll();
        });

        $('#automuse-load-sample').off('click').on('click', () => {
            this.configManager.loadSample();
            this.renderAll();
        });

        // JSON Upload
        $('#automuse-upload-json').off('click').on('click', () => {
            $('#automuse-json-file-input').click();
        });

        $('#automuse-json-file-input').off('change').on('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;

            // Check file size (500KB limit)
            if (file.size > 500000) {
                this.notifier.error(`File too large (${Math.round(file.size / 1024)}KB). Maximum size is 500KB. Please reduce the configuration size.`);
                e.target.value = ''; // Reset input
                return;
            }

            try {
                const text = await file.text();
                const json = JSON.parse(text);

                // Validate structure
                if (!json.adverbs || !json.nouns || !json.realms) {
                    this.notifier.error('Invalid JSON structure. Must contain adverbs, nouns, and realms.');
                    e.target.value = '';
                    return;
                }

                // Check tier limits before loading
                const features = this.tierManager.getFeatures();
                const realmCount = Object.keys(json.realms).length;

                if (features.max_realms !== null && realmCount > features.max_realms) {
                    this.notifier.error(
                        `Too many realms (${realmCount}). Your ${this.tierManager.tierInfo.subscription_tier.toUpperCase()} tier allows ${features.max_realms} realm(s). ` +
                        `Please remove ${realmCount - features.max_realms} realm(s) from the JSON or upgrade your plan.`
                    );
                    e.target.value = '';
                    return;
                }

                // Load JSON into config
                this.configManager.loadFromJson(json);
                this.renderAll();
                this.notifier.success('JSON configuration loaded successfully!');

            } catch (error) {
                console.error('JSON upload error:', error);
                this.notifier.error('Failed to parse JSON file. Please check the file format.');
            }

            e.target.value = ''; // Reset input for next upload
        });

        // Adverbs
        $('#automuse-add-adverb').on('click', () => this.addAdverb());
        $('#automuse-adverb-input').on('keypress', (e) => {
            if (e.which === 13) {
                e.preventDefault();
                this.addAdverb();
            }
        });

        // Nouns
        $('#automuse-add-noun').on('click', () => this.addNoun());
        $('#automuse-noun-input').on('keypress', (e) => {
            if (e.which === 13) {
                e.preventDefault();
                this.addNoun();
            }
        });

        // Schema Builder (realms)
        this.schemaBuilder.bindEvents();

        // Schedule Manager
        this.scheduleManager.bindEvents();

        // User Manager
        this.userManager.bindEvents();

        // Comment Manager
        this.commentManager.bindEvents();

        // Manual Generation Manager
        this.manualGen.bindEvents();
    }

    // Adverbs management
    addAdverb() {
        const value = $('#automuse-adverb-input').val().trim();

        if (value && this.configManager.adverbs.indexOf(value) === -1) {
            this.configManager.adverbs.push(value);
            $('#automuse-adverb-input').val('');
            this.renderAdverbs();
        }
    }

    removeAdverb(index) {
        this.configManager.adverbs.splice(index, 1);
        this.renderAdverbs();
    }

    renderAdverbs() {
        const $list = $('#automuse-adverbs-list');
        $list.empty();
        this.configManager.adverbs.forEach((adverb, index) => {
            $list.append(this.createTag(adverb, () => this.removeAdverb(index)));
        });
    }

    // Nouns management
    addNoun() {
        const value = $('#automuse-noun-input').val().trim();
        if (value && this.configManager.nouns.indexOf(value) === -1) {
            this.configManager.nouns.push(value);
            $('#automuse-noun-input').val('');
            this.renderNouns();
        }
    }

    removeNoun(index) {
        this.configManager.nouns.splice(index, 1);
        this.renderNouns();
    }

    renderNouns() {
        const $list = $('#automuse-nouns-list');
        $list.empty();
        this.configManager.nouns.forEach((noun, index) => {
            $list.append(this.createTag(noun, () => this.removeNoun(index)));
        });
    }

    // Helper to create tag elements
    createTag(text, onRemove) {
        const $tag = $('<span class="automuse-tag"></span>').text(text);
        const $remove = $('<button type="button" class="automuse-tag-remove">×</button>');
        $remove.on('click', onRemove);
        $tag.append($remove);
        return $tag;
    }

    // Render all UI elements
    renderAll() {
        this.renderAdverbs();
        this.renderNouns();
        this.schemaBuilder.render();
    }
}

// Initialize app when DOM and jQuery are ready
function initAutoMuse() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(() => {
            window.automuseApp = new AutoMuseApp();
            window.automuseApp.init();
        });
    } else {
        // Wait for jQuery to load
        setTimeout(initAutoMuse, 50);
    }
}

initAutoMuse();
