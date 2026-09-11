/**
 * Schema Builder Module
 * Handles realms and their components (AI subjects, WP categories/tags, image searches)
 */
const $ = window.jQuery;

export class SchemaBuilder {
    constructor(configManager, tierManager, notifier) {
        this.configManager = configManager;
        this.tierManager = tierManager;
        this.notifier = notifier;
    }

    // Realm management
    addRealm() {
        const name = $('#automuse-realm-name-input').val().trim();
        if (!name) return;

        const realms = this.configManager.realms;

        if (realms[name]) {
            this.notifier.error(`Realm "${name}" already exists`);
            return;
        }

        const realmCount = Object.keys(realms).length;
        if (!this.tierManager.canAddRealm(realmCount)) {
            this.notifier.error('Realm limit reached for your tier. Upgrade to add more realms.');
            return;
        }

        realms[name] = {
            ai: { subjects: [] },
            wp: { categories: [], tags: [] },
            image: { search: [] }
        };

        $('#automuse-realm-name-input').val('');
        this.render();
    }

    removeRealm(name) {
        if (confirm(`Delete realm "${name}"?`)) {
            delete this.configManager.realms[name];
            this.render();
            this.notifier.success(`Realm "${name}" deleted`);
        }
    }

    render() {
        const $container = $('#automuse-realms-container');
        $container.empty();

        const realms = this.configManager.realms;
        Object.keys(realms).forEach(realmName => {
            $container.append(this.createRealmCard(realmName, realms[realmName]));
        });

        // Update add button state
        const realmCount = Object.keys(realms).length;
        if (!this.tierManager.canAddRealm(realmCount)) {
            $('#automuse-add-realm-controls').hide();
        } else {
            $('#automuse-add-realm-controls').show();
            $('#automuse-add-realm').prop('disabled', false).text('+ Add Realm');
            $('#automuse-realm-name-input').prop('disabled', false);
        }
    }

    createRealmCard(name, realm) {
        const $card = $('<div class="automuse-realm-card">');

        // Header
        const $header = $('<div class="automuse-realm-header">');
        $header.append(`<h4>${name}</h4>`);
        const $deleteBtn = $('<button type="button" class="button">Delete Realm</button>');
        $deleteBtn.on('click', () => this.removeRealm(name));
        $header.append($deleteBtn);
        $card.append($header);

        // AI Subjects
        $card.append(this.createSection(
            'AI Subjects',
            realm.ai.subjects,
            'Enter AI topic',
            (value) => {
                if (realm.ai.subjects.indexOf(value) === -1) {
                    realm.ai.subjects.push(value);
                    this.render();
                }
            },
            (index) => {
                realm.ai.subjects.splice(index, 1);
                this.render();
            }
        ));

        // WordPress Categories
        $card.append(this.createSection(
            'WordPress Categories',
            realm.wp.categories,
            'Enter category',
            (value) => {
                if (realm.wp.categories.indexOf(value) === -1) {
                    realm.wp.categories.push(value);
                    this.render();
                }
            },
            (index) => {
                realm.wp.categories.splice(index, 1);
                this.render();
            }
        ));

        // WordPress Tags
        $card.append(this.createSection(
            'WordPress Tags',
            realm.wp.tags,
            'Enter tag',
            (value) => {
                if (realm.wp.tags.indexOf(value) === -1) {
                    realm.wp.tags.push(value);
                    this.render();
                }
            },
            (index) => {
                realm.wp.tags.splice(index, 1);
                this.render();
            }
        ));

        // Image Searches
        $card.append(this.createSection(
            'Image Searches',
            realm.image.search,
            'Enter search term',
            (value) => {
                if (realm.image.search.indexOf(value) === -1) {
                    realm.image.search.push(value);
                    this.render();
                }
            },
            (index) => {
                realm.image.search.splice(index, 1);
                this.render();
            }
        ));

        return $card;
    }

    createSection(label, items, placeholder, onAdd, onRemove) {
        const $section = $('<div class="automuse-realm-section">');
        $section.append(`<label>${label}</label>`);

        const $list = $('<div class="automuse-tag-list">');
        items.forEach((item, index) => {
            $list.append(this.createTag(item, () => onRemove(index)));
        });
        $section.append($list);

        const $inputDiv = $('<div style="display: flex; gap: 10px; margin-top: 8px;">');
        const $input = $('<input type="text" class="regular-text">').attr('placeholder', placeholder);
        const $button = $('<button type="button" class="button">+ Add</button>');

        $button.on('click', () => {
            const value = $input.val().trim();
            if (value) {
                onAdd(value);
                $input.val('');
            }
        });

        $input.on('keypress', (e) => {
            if (e.which === 13) {
                e.preventDefault();
                $button.click();
            }
        });

        $inputDiv.append($input, $button);
        $section.append($inputDiv);

        return $section;
    }

    createTag(text, onRemove) {
        const $tag = $('<span class="automuse-tag"></span>').text(text);
        const $remove = $('<button type="button" class="automuse-tag-remove">×</button>');
        $remove.on('click', onRemove);
        $tag.append($remove);
        return $tag;
    }

    bindEvents() {
        $('#automuse-add-realm').on('click', () => this.addRealm());
        $('#automuse-realm-name-input').on('keypress', (e) => {
            if (e.which === 13) {
                e.preventDefault();
                this.addRealm();
            }
        });
    }
}
