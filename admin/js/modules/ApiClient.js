/**
 * Centralized API Client
 * Handles all HTTP requests to the AutoMuse API
 */
const $ = window.jQuery;

export class ApiClient {
    constructor(config) {
        this.config = config;
        this.baseUrl = automuseData.apiUrl + '/api/v1';
    }

    getUrl(endpoint) {
        return this.baseUrl + endpoint;
    }

    getHeaders() {
        return {
            'X-Site-ID': this.config.site_id,
            'X-API-Secret': this.config.api_secret,
            'Content-Type': 'application/json'
        };
    }

    async request(method, endpoint, data = null) {
        // Generation endpoints get longer timeouts (2 min per post)
        const isGeneration = endpoint.includes('bulk-generate')
            || endpoint.includes('generate-usernames')
            || endpoint.includes('generate-single-comment')
            || endpoint.includes('manual-comments')
            || endpoint.includes('custom-article');
        const timeoutMs = isGeneration ? 180000 : 30000; // 3 min for generation, 30s for reads

        const options = {
            url: this.getUrl(endpoint),
            type: method,
            headers: this.getHeaders(),
            timeout: timeoutMs,
            dataType: 'json'
        };

        if (data) {
            options.data = JSON.stringify(data);
        }

        return $.ajax(options);
    }

    // Tier & Features
    async getTierInfo() {
        return this.request('GET', '/premium/tier');
    }

    // Usage Stats (billing period tracking)
    async getUsageStats() {
        return this.request('GET', '/premium/usage-stats');
    }

    // Configs
    async getConfigs() {
        return this.request('GET', '/premium/configs');
    }

    async createConfig(data) {
        return this.request('POST', '/premium/configs', data);
    }

    async updateConfig(id, data) {
        return this.request('PUT', `/premium/configs/${id}`, data);
    }

    async deleteConfig(id) {
        return this.request('DELETE', `/premium/configs/${id}`);
    }

    // Schedules
    async getSchedules() {
        return this.request('GET', '/premium/schedules');
    }

    async createSchedule(data) {
        return this.request('POST', '/premium/schedules', data);
    }

    async updateSchedule(frequency, data) {
        return this.request('PATCH', `/premium/schedules/${frequency}`, data);
    }

    async deleteSchedule(id) {
        return this.request('DELETE', `/premium/schedules/${id}`);
    }

    // Users
    async getUsers() {
        return this.request('GET', '/premium/users');
    }

    async createUser(data) {
        return this.request('POST', '/premium/users', data);
    }

    async deleteUser(id) {
        return this.request('DELETE', `/premium/users/${id}`);
    }

    // Schedules - Generation
    async canGenerate(scheduleId) {
        return this.request('GET', `/premium/schedules/${scheduleId}/can-generate`);
    }

    async completeSchedule(scheduleId) {
        return this.request('POST', `/premium/schedules/${scheduleId}/complete`);
    }

    async getConfigById(configId) {
        return this.request('GET', `/premium/configs/${configId}`);
    }

    // Content Generation
    async generateContent(adverbs, nouns, realms, generationSource = 'manual') {
        return this.request('POST', '/content/generate', {
            adverbs: adverbs || [],
            nouns: nouns || [],
            realms: realms || [],
            generation_source: generationSource
        });
    }

    async generateCustomArticle(data) {
        return this.request('POST', '/premium/custom-article/generate', data);
    }

    async createWordPressPost(content) {
        return new Promise((resolve, reject) => {
            $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'automuse_create_post',
                    nonce: this.config.nonce,
                    content: JSON.stringify(content)
                },
                success: (response) => {
                    if (response.success) {
                        resolve(response);
                    } else {
                        reject(new Error(response.data || 'Failed to create post'));
                    }
                },
                error: (xhr, status, error) => {
                    reject(new Error(`WordPress post creation failed: ${error}`));
                }
            });
        });
    }

    // Comments
    async getCommentSchedule() {
        return this.request('GET', '/premium/comment-schedules');
    }

    async updateCommentSchedule(data) {
        return this.request('POST', '/premium/comment-schedules', data);
    }

    async patchCommentSchedule(scheduleId, data) {
        return this.request('PATCH', `/premium/comment-schedules/${scheduleId}`, data);
    }

    async activateCommentSchedule(scheduleId) {
        return this.request('PATCH', `/premium/comment-schedules/${scheduleId}/activate`);
    }

    async deactivateCommentSchedule(scheduleId) {
        return this.request('PATCH', `/premium/comment-schedules/${scheduleId}/deactivate`);
    }

    async deleteCommentSchedule(scheduleId) {
        return this.request('DELETE', `/premium/comment-schedules/${scheduleId}`);
    }

    // Metrics
    async sendPerformanceMetrics(data) {
        return this.request('POST', '/metrics/client-performance', data);
    }
}
