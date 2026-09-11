/**
 * User Manager Module
 * Handles generated user creation, listing, and deletion
 */
const $ = window.jQuery;

export class UserManager {
    constructor(apiClient, tierManager, notifier, config) {
        this.api = apiClient;
        this.tierManager = tierManager;
        this.notifier = notifier;
        this.config = config;
        this.tableState = {
            page: 1,
            perPage: 10,
            search: '',
            sortBy: 'created_at',
            sortOrder: 'desc'
        };
    }

    async loadUsers() {
        try {
            const params = new URLSearchParams(this.tableState).toString();
            const response = await this.api.request('GET', `/premium/users?${params}`);

            this.renderTable(response.users, response.pagination);
            this.handleTierLocking();
            return response;
        } catch (error) {
            console.error('Failed to load users:', error);
            // Don't show error for 403 (tier restriction) - user already knows this feature is locked
            if (error.status !== 403 && error.responseJSON?.status_code !== 403) {
                this.notifier.error('Failed to load users');
            }
        }
    }

    renderTable(users, pagination) {
        const $tbody = $('#automuse-users-table tbody');
        $tbody.empty();

        if (users.length === 0) {
            $tbody.append(`
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px;">
                        <p style="color: #666; font-size: 16px;">No users generated yet.</p>
                        <p style="color: #999;">Click "Generate Users" to create AI-generated users for your content.</p>
                    </td>
                </tr>
            `);
            $('#automuse-users-pagination').hide();
            return;
        }

        users.forEach(user => {
            const $row = $('<tr>');

            // Username
            $row.append(`<td><strong>${this.escapeHtml(user.username)}</strong></td>`);

            // Display Name
            $row.append(`<td>${this.escapeHtml(user.display_name)}</td>`);

            // Email
            $row.append(`<td>${this.escapeHtml(user.email)}</td>`);

            // Role
            $row.append(`<td><span class="automuse-role-badge">${this.escapeHtml(user.role)}</span></td>`);

            // WP User ID
            const wpUserId = user.wp_user_id ?
                `<a href="user-edit.php?user_id=${user.wp_user_id}" target="_blank">#${user.wp_user_id}</a>` :
                '<span style="color: #999;">Not synced</span>';
            $row.append(`<td>${wpUserId}</td>`);

            // Created
            $row.append(`<td>${this.formatDateTime(user.created_at)}</td>`);

            // Actions
            const $actions = $('<td>');
            const $deleteBtn = $('<button type="button" class="button button-small" style="color: #b32d2e;">Delete</button>');
            $deleteBtn.on('click', () => this.deleteUser(user.id));
            $actions.append($deleteBtn);
            $row.append($actions);

            $tbody.append($row);
        });

        this.renderPagination(pagination);
        $('#automuse-users-pagination').show();
    }

    renderPagination(pagination) {
        const $pagination = $('#automuse-users-pagination');
        $pagination.empty();

        if (pagination.total_pages <= 1) {
            $pagination.hide();
            return;
        }

        $pagination.show();

        const $links = $('<div class="tablenav-pages">');
        $links.append(`<span class="displaying-num">${pagination.total} items</span>`);

        // First page
        if (pagination.has_prev) {
            const $first = $('<a class="first-page button" href="#">«</a>');
            $first.on('click', (e) => {
                e.preventDefault();
                this.tableState.page = 1;
                this.loadUsers();
            });
            $links.append($first);
        } else {
            $links.append('<span class="tablenav-pages-navspan button disabled">«</span>');
        }

        // Previous page
        if (pagination.has_prev) {
            const $prev = $('<a class="prev-page button" href="#">‹</a>');
            $prev.on('click', (e) => {
                e.preventDefault();
                this.tableState.page--;
                this.loadUsers();
            });
            $links.append($prev);
        } else {
            $links.append('<span class="tablenav-pages-navspan button disabled">‹</span>');
        }

        // Page info
        $links.append(`
            <span class="paging-input">
                <span class="tablenav-paging-text">
                    ${pagination.page} of <span class="total-pages">${pagination.total_pages}</span>
                </span>
            </span>
        `);

        // Next page
        if (pagination.has_next) {
            const $next = $('<a class="next-page button" href="#">›</a>');
            $next.on('click', (e) => {
                e.preventDefault();
                this.tableState.page++;
                this.loadUsers();
            });
            $links.append($next);
        } else {
            $links.append('<span class="tablenav-pages-navspan button disabled">›</span>');
        }

        // Last page
        if (pagination.has_next) {
            const $last = $('<a class="last-page button" href="#">»</a>');
            $last.on('click', (e) => {
                e.preventDefault();
                this.tableState.page = pagination.total_pages;
                this.loadUsers();
            });
            $links.append($last);
        } else {
            $links.append('<span class="tablenav-pages-navspan button disabled">»</span>');
        }

        $pagination.append($links);
    }

    async generateUsers() {
        const count = parseInt($('#automuse-user-count').val());
        const role = $('#automuse-user-role').val();

        if (count < 1 || count > 25) {
            this.notifier.showInline('#automuse-user-gen-status', 'Please enter a valid count (1-25)', 'error');
            return;
        }

        if (!confirm(`Generate ${count} users? This will create actual WordPress users.`)) {
            return;
        }

        const $btn = $('#automuse-generate-user-btn');
        const originalText = $btn.text();
        const statusEl = '#automuse-user-gen-status';
        $btn.prop('disabled', true).text('Generating usernames...');
        this.notifier.clearInline(statusEl);
        this.notifier.showInline(statusEl, 'Step 1 of 3: Generating usernames with AI...', 'info');

        try {
            // Step 1: Generate usernames with AI
            const response = await this.api.request('POST', '/premium/users/generate-usernames', {
                count: count,
                role: role
            });

            if (response.status === 'success' && response.usernames) {
                $btn.text('Creating WP users...');
                this.notifier.showInline(statusEl, `Step 2 of 3: Creating ${response.usernames.length} WordPress users...`, 'info');

                // Step 2: Create WordPress users
                await this.createWordPressUsers(response.usernames, role, response.site_domain);
            } else {
                this.notifier.showInline(statusEl, 'Failed to generate usernames', 'error');
                $btn.prop('disabled', false).text(originalText);
            }
        } catch (error) {
            console.error('Failed to generate users:', error);
            const msg = error.responseJSON?.detail || error.message || 'Failed to generate usernames';
            this.notifier.showInline(statusEl, msg, 'error');
            $btn.prop('disabled', false).text(originalText);
        }
    }

    async createWordPressUsers(usernames, role, siteDomain) {
        try {
            const response = await $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'automuse_create_users',
                    nonce: this.config.nonce,
                    usernames: JSON.stringify(usernames),
                    role: role,
                    domain: siteDomain
                }
            });

            if (response.success && response.data?.users) {
                $('#automuse-generate-user-btn').text('Syncing users...');
                this.notifier.showInline('#automuse-user-gen-status', `Step 3 of 3: Syncing ${response.data.users.length} users to API...`, 'info');

                // Step 3: Sync to API
                await this.syncUsersToAPI(response.data.users);
            } else {
                const errorMsg = response.data || 'Failed to create WordPress users';
                console.error('WordPress user creation failed:', response);
                this.notifier.showInline('#automuse-user-gen-status', errorMsg, 'error');
                $('#automuse-generate-user-btn').prop('disabled', false).text('Generate Users');
            }
        } catch (error) {
            console.error('WordPress user creation AJAX error:', error);
            this.notifier.showInline('#automuse-user-gen-status', 'Failed to create WordPress users: ' + error.statusText, 'error');
            $('#automuse-generate-user-btn').prop('disabled', false).text('Generate Users');
        }
    }

    async syncUsersToAPI(users) {
        try {
            const response = await this.api.request('POST', '/premium/users/sync', { users });

            if (response.status === 'success') {
                this.notifier.showInline('#automuse-user-gen-status', `✓ Success! Created and synced ${response.synced} users.`, 'success');
                await this.loadUsers();
            } else {
                this.notifier.showInline('#automuse-user-gen-status', 'Users created but sync failed', 'error');
            }
        } catch (error) {
            this.notifier.showInline('#automuse-user-gen-status', 'Users created but sync failed', 'error');
            await this.loadUsers();
        } finally {
            $('#automuse-generate-user-btn').prop('disabled', false).text('Generate Users');
        }
    }

    async deleteUser(userId) {
        if (!confirm('Delete this user? This cannot be undone.')) {
            return;
        }

        try {
            await this.api.deleteUser(userId);
            this.notifier.success('User deleted successfully');
            await this.loadUsers();
        } catch (error) {
            const msg = error.responseJSON?.detail || 'Failed to delete user';
            this.notifier.error(msg);
        }
    }

    async verifySync() {
        const $button = $('#automuse-verify-sync');
        const $status = $('#automuse-sync-status');

        $button.prop('disabled', true).text('🔄 Verifying...');
        $status.text('Checking sync status...');

        try {
            const response = await $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'automuse_verify_user_sync',
                    nonce: this.config.nonce
                }
            });

            if (response.success) {
                const data = response.data;
                let message = '✓ ' + data.message;

                if (data.deactivated > 0) {
                    message += ` (Auto-fixed ${data.deactivated} discrepancies)`;
                    this.notifier.success(`Sync verification complete: ${data.deactivated} users deactivated`);
                    await this.loadUsers();
                } else {
                    this.notifier.success('All users in sync! No issues found.');
                }

                $status.text(message);
            } else {
                this.notifier.error('Sync verification failed');
                $status.text('❌ Verification failed');
            }
        } catch (error) {
            console.error('Verify sync error:', error);
            this.notifier.error('Failed to verify sync: ' + error.statusText);
            $status.text('❌ Error during verification');
        } finally {
            $button.prop('disabled', false).text('🔄 Verify Sync');
        }
    }

    formatDateTime(isoString) {
        if (!isoString) return 'N/A';
        const date = new Date(isoString);
        return date.toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    escapeHtml(text) {
        if (!text) return '';
        return $('<div>').text(text).html();
    }

    handleTierLocking() {
        const features = this.tierManager.getFeatures();
        if (!features) return;

        const tier = this.tierManager.tierInfo?.subscription_tier;
        const $roleSelect = $('#automuse-user-role');
        const $roleGuide = $roleSelect.next('div');

        // Premium tier: Can create both Authors and Subscribers
        if (tier === 'premium') {
            // Enable all options
            $roleSelect.find('option[value="subscriber"]').prop('disabled', false).text('Subscriber (For Comments)');
        }
    }

    bindEvents() {
        $('#automuse-generate-user-btn').off('click').on('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            this.generateUsers();
        });

        $('#automuse-verify-sync').off('click').on('click', () => {
            this.verifySync();
        });

        // Search functionality (if needed)
        $('#automuse-user-search').off('input').on('input', (e) => {
            this.tableState.search = $(e.currentTarget).val();
            this.tableState.page = 1;
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => this.loadUsers(), 500);
        });
    }
}
