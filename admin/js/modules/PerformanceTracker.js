/**
 * Performance Tracking Module
 * Collects and reports client-side performance metrics
 */
export class PerformanceTracker {
    constructor(apiClient) {
        this.api = apiClient;
        this.metrics = {
            pageLoadTime: 0,
            scriptLoadTime: 0,
            cacheHit: false,
            transferSize: 0,
            resourceTiming: null
        };
    }

    collect() {
        if (!window.performance || !window.performance.getEntriesByType) {
            return;
        }

        const resources = window.performance.getEntriesByType('resource');
        const configBuilderScript = resources.find(r => r.name.includes('config-builder.js'));

        if (configBuilderScript) {
            this.metrics.scriptLoadTime = configBuilderScript.duration;
            this.metrics.transferSize = configBuilderScript.transferSize || 0;
            this.metrics.cacheHit = configBuilderScript.transferSize === 0;
            this.metrics.resourceTiming = {
                dns: configBuilderScript.domainLookupEnd - configBuilderScript.domainLookupStart,
                tcp: configBuilderScript.connectEnd - configBuilderScript.connectStart,
                ttfb: configBuilderScript.responseStart - configBuilderScript.requestStart,
                download: configBuilderScript.responseEnd - configBuilderScript.responseStart,
                total: configBuilderScript.duration
            };

            this.logMetrics();
            this.sendToServer();
        }

        // Overall page load
        const navigation = window.performance.getEntriesByType('navigation')[0];
        if (navigation) {
            this.metrics.pageLoadTime = navigation.loadEventEnd - navigation.fetchStart;
        }
    }

    async sendToServer() {
        try {
            await this.api.sendPerformanceMetrics({
                resource_name: 'config-builder.js',
                cache_hit: this.metrics.cacheHit,
                transfer_size: this.metrics.transferSize,
                load_time_ms: this.metrics.scriptLoadTime,
                dns_time_ms: this.metrics.resourceTiming.dns,
                tcp_time_ms: this.metrics.resourceTiming.tcp,
                ttfb_ms: this.metrics.resourceTiming.ttfb,
                download_time_ms: this.metrics.resourceTiming.download,
                page_load_time_ms: this.metrics.pageLoadTime,
                user_agent: navigator.userAgent,
                timestamp: new Date().toISOString()
            });
        } catch (error) {
            console.log('Failed to send performance metrics (non-critical):', error);
        }
    }
}
