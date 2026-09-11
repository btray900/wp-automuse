/**
 * Notification System
 * Displays success/error/warning messages to users
 */
export class Notifier {
    constructor() {
        const $ = window.jQuery;
        this.container = $('#automuse-notice');
        if (!this.container.length) {
            // Create notice container if it doesn't exist
            this.container = $('<div id="automuse-notice"></div>');
            $('.wrap').prepend(this.container);
        }
    }

    show(message, type = 'info') {
        const $ = window.jQuery;
        this.container
            .removeClass('notice-success notice-error notice-warning notice-info')
            .addClass(`notice notice-${type}`)
            .html(`<p>${message}</p>`)
            .fadeIn();

        setTimeout(() => {
            this.container.fadeOut();
        }, 5000);
    }

    /**
     * Show an inline notification near a specific element.
     * @param {string} selector - CSS selector for the inline status container
     * @param {string} message - Message to display (supports HTML)
     * @param {string} type - 'success' | 'error' | 'warning' | 'info'
     * @param {boolean} autoDismiss - Whether to auto-dismiss (default: false for errors, true otherwise)
     */
    showInline(selector, message, type = 'info', autoDismiss) {
        const $ = window.jQuery;
        const $el = $(selector);
        if (!$el.length) return;

        if (autoDismiss === undefined) {
            autoDismiss = (type !== 'error');
        }

        $el.stop(true).removeAttr('style')
            .removeClass('automuse-inline-success automuse-inline-error automuse-inline-warning automuse-inline-info')
            .addClass(`automuse-inline-${type}`)
            .html(`<p>${message}</p>`)
            .show();

        if (autoDismiss) {
            setTimeout(() => { $el.fadeOut(); }, 8000);
        }
    }

    clearInline(selector) {
        const $ = window.jQuery;
        $(selector).stop(true).hide().empty()
            .removeClass('automuse-inline-success automuse-inline-error automuse-inline-warning automuse-inline-info');
    }

    success(message) {
        this.show(message, 'success');
    }

    error(message) {
        this.show(message, 'error');
    }

    warning(message) {
        this.show(message, 'warning');
    }

    info(message) {
        this.show(message, 'info');
    }
}
