/**
 * Config Manager
 * Handles CRUD operations for saved configurations
 */
const $ = window.jQuery;

export class ConfigManager {
    constructor(apiClient, notifier) {
        this.api = apiClient;
        this.notifier = notifier;
        this.currentConfigId = null;
        this.adverbs = [];
        this.nouns = [];
        this.realms = {};
    }

    async loadAll() {
        try {
            const configs = await this.api.getConfigs();
            this.populateDropdown(configs);

            // Show/hide welcome message
            if (configs.length === 0) {
                $('#automuse-no-configs-message').show();
            } else {
                $('#automuse-no-configs-message').hide();
            }

            return configs;
        } catch (error) {
            console.error('Failed to load configs:', error);
            this.notifier.error('Failed to load configurations');
        }
    }

    populateDropdown(configs) {
        const $select = $('#automuse-config-select');
        $select.empty();
        $select.append('<option value="">-- Select Configuration --</option>');

        configs.forEach(config => {
            const $option = $('<option>')
                .val(config.id)
                .text(config.name + (config.is_default ? ' (Default)' : ''))
                .data('config', config);
            $select.append($option);
        });
    }

    loadSelected() {
        const $option = $('#automuse-config-select option:selected');
        const configData = $option.data('config');

        if (!configData) {
            this.notifier.error('Please select a configuration');
            return;
        }

        this.adverbs = configData.adverbs || [];
        this.nouns = configData.nouns || [];
        this.realms = configData.realms || {};
        this.currentConfigId = configData.id;

        $('#automuse-config-name').val(configData.name);
        $('#automuse-config-desc').val(configData.description || '');
        $('#automuse-config-default').prop('checked', configData.is_default);

        this.notifier.success(`Configuration loaded: ${configData.name}`);

        return configData;
    }

    loadSample() {
        this.adverbs = [
            'innovative', 'comprehensive', 'essential', 'practical', 'effective'
        ];
        this.nouns = [
            'strategies', 'solutions', 'techniques', 'approaches', 'methods'
        ];
        this.realms = {
            'technology': {
                'ai': {
                    'subjects': ['artificial intelligence', 'machine learning', 'automation', 'cloud computing']
                },
                'wp': {
                    'categories': ['Technology', 'Innovation', 'Digital Trends'],
                    'tags': ['AI', 'tech', 'automation', 'digital transformation', 'innovation']
                },
                'image': {
                    'search': ['technology', 'innovation', 'digital']
                }
            }
        };
        this.currentConfigId = null;

        $('#automuse-config-name').val('Sample Configuration');
        $('#automuse-config-desc').val('Example configuration to get you started');
        $('#automuse-config-default').prop('checked', false);

        this.notifier.success('Sample configuration loaded! Edit and save it to get started.');

        // Scroll to the content area
        $('html, body').animate({
            scrollTop: $('#automuse-config-form').offset().top - 100
        }, 500);
    }

    loadFromJson(json) {
        // Validate and load JSON configuration
        this.adverbs = Array.isArray(json.adverbs) ? json.adverbs : [];
        this.nouns = Array.isArray(json.nouns) ? json.nouns : [];
        this.realms = json.realms && typeof json.realms === 'object' ? json.realms : {};
        this.currentConfigId = null; // Always create new config from JSON

        // Set form values if provided
        $('#automuse-config-name').val(json.name || 'Uploaded Configuration');
        $('#automuse-config-desc').val(json.description || 'Configuration uploaded from JSON');
        $('#automuse-config-default').prop('checked', json.is_default || false);

        // Scroll to the content area
        $('html, body').animate({
            scrollTop: $('#automuse-config-form').offset().top - 100
        }, 500);
    }

    new() {
        this.currentConfigId = null;
        this.adverbs = [];
        this.nouns = [];
        this.realms = {};

        $('#automuse-config-select').val('');
        $('#automuse-config-name').val('');
        $('#automuse-config-desc').val('');
        $('#automuse-config-default').prop('checked', false);

        this.notifier.success('Ready to create a new configuration');
        $('#automuse-config-name').focus();
    }

    async save() {
        const name = $('#automuse-config-name').val().trim();
        if (!name) {
            this.notifier.error('Please enter a configuration name');
            return;
        }


        if (this.adverbs.length === 0) {
            this.notifier.error('Please add at least one adverb');
            return;
        }

        if (this.nouns.length === 0) {
            this.notifier.error('Please add at least one noun');
            return;
        }

        if (Object.keys(this.realms).length === 0) {
            this.notifier.error('Please add at least one realm');
            return;
        }

        const $saveBtn = $('#automuse-save-config');
        if ($saveBtn.prop('disabled')) {
            return;
        }
        $saveBtn.prop('disabled', true).text('Saving...');

        const data = {
            name: name,
            description: $('#automuse-config-desc').val().trim(),
            adverbs: this.adverbs,
            nouns: this.nouns,
            realms: this.realms,
            is_default: $('#automuse-config-default').is(':checked')
        };

        try {
            let response;
            if (this.currentConfigId) {
                response = await this.api.updateConfig(this.currentConfigId, data);
            } else {
                response = await this.api.createConfig(data);
            }

            this.notifier.success('Configuration saved successfully!');
            this.currentConfigId = response.id;

            await this.loadAll();
            $('#automuse-config-select').val(response.id);

            return response;
        } catch (error) {
            console.error('Save config failed:', error);
            let msg = 'Failed to save configuration';
            if (error.responseJSON && error.responseJSON.detail) {
                msg += ': ' + error.responseJSON.detail;
            } else if (error.status === 403) {
                msg += ': You may have reached your tier limit. Try clicking "New" before saving to create a new config.';
            }
            this.notifier.error(msg);
        } finally {
            $saveBtn.prop('disabled', false).text('Save');
        }
    }

    async delete() {
        if (!this.currentConfigId) {
            this.notifier.error('No configuration selected');
            return;
        }

        if (!confirm('Are you sure you want to delete this configuration?')) {
            return;
        }

        try {
            await this.api.deleteConfig(this.currentConfigId);
            this.notifier.success('Configuration deleted');

            this.currentConfigId = null;
            $('#automuse-config-select').val('');
            $('#automuse-config-name').val('');
            $('#automuse-config-desc').val('');
            this.adverbs = [];
            this.nouns = [];
            this.realms = {};

            await this.loadAll();
        } catch (error) {
            let msg = 'Failed to delete configuration';
            if (error.responseJSON && error.responseJSON.detail) {
                msg += ': ' + error.responseJSON.detail;
            }
            this.notifier.error(msg);
        }
    }

    getData() {
        return {
            currentConfigId: this.currentConfigId,
            adverbs: this.adverbs,
            nouns: this.nouns,
            realms: this.realms
        };
    }
}
