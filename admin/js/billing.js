jQuery(document).ready(function($) {
    'use strict';

    // Plans will be fetched from API
    let availablePlans = [];

    // Load subscription status on dashboard load
    if ($('#automuse-billing-content').length > 0) {
        loadAvailablePlans().then(function() {
            loadSubscriptionStatus();
        });
    }

    // Handle payment success redirect
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('payment') === 'success') {
        showNotice('success', 'Payment successful! Your subscription is now active. Refreshing...');
        setTimeout(function() {
            window.location.href = window.location.pathname + '?page=automuse-dashboard';
        }, 2000);
    } else if (urlParams.get('payment') === 'cancel') {
        showNotice('warning', 'Payment was canceled. You can try again anytime.');
    }

    /**
     * Load available plans from API
     */
    function loadAvailablePlans() {
        return $.ajax({
            url: automuseData.apiUrl + '/api/v1/billing/plans',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                availablePlans = response.plans || [];
            },
            error: function(xhr, status, error) {
                console.error('Failed to load plans:', error);
                // Fallback to defaults if API fails
                availablePlans = [
                    {tier: 'premium', name: 'Premium', price_id: 'price_1SldlbCtmHqfisV9RqZZoXG6', price: 49, features: ['150 manual posts/month', '6 posts per day', '2,500 AI authors', 'Automated comments', 'Bulk generation']}
                ];
            }
        });
    }

    /**
     * Load subscription status from API
     */
    function loadSubscriptionStatus() {
        $.ajax({
            url: automuseData.ajax_url,
            method: 'POST',
            data: {
                action: 'automuse_get_subscription',
                nonce: automuseData.nonce
            },
            success: function(response) {
                if (response.success) {
                    renderBillingUI(response.data);
                } else {
                    showBillingError(response.data || 'Failed to load subscription status');
                }
            },
            error: function(xhr, status, error) {
                showBillingError('Network error: ' + error);
            }
        });
    }

    /**
     * Render billing UI based on subscription status
     */
    function renderBillingUI(subscription) {
        let html = '';

        // Beta user
        if (subscription.is_beta_user) {
            html = `
                <div class="subscription-badge beta">
                    🎉 Beta Tester Access
                </div>
                <p style="margin: 0; color: #646970;">
                    <strong>Thank you for beta testing!</strong><br>
                    You have free <strong>${subscription.beta_tier || subscription.effective_tier}</strong> tier access.
                </p>
            `;
        }
        // Active subscription - ONLY if Stripe says it's active
        else if (subscription.subscription_status === 'active') {
            const currentTier = subscription.subscription_tier;

            // Determine available tier changes
            let tierChangeOptions = '';
            if (currentTier === 'premium') {
                // Premium can downgrade to free
                tierChangeOptions += `
                    <button type="button" class="button button-link automuse-downgrade" data-tier="free" style="color: #dc3232;">
                        ⬇️ Downgrade to Free
                    </button>
                `;
            }

            html = `
                <div class="subscription-badge active">
                    ✅ Active Subscription
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                    <div>
                        <strong>Plan:</strong><br>
                        <span style="font-size: 18px; color: #2271b1;">${capitalizeFirst(subscription.subscription_tier)}</span>
                    </div>
                    <div>
                        <strong>Status:</strong><br>
                        <span style="color: #00a32a;">Active</span>
                    </div>
                    ${subscription.payment_method_last4 ? `
                    <div>
                        <strong>Payment Method:</strong><br>
                        •••• ${subscription.payment_method_last4}
                    </div>` : ''}
                </div>

                <div style="margin-bottom: 15px;">
                    <button type="button" class="button button-secondary automuse-manage-billing">
                        Manage Billing
                    </button>
                </div>

                ${tierChangeOptions ? `
                <div style="border-top: 1px solid #ddd; padding-top: 15px;">
                    <h4 style="margin-top: 0;">Change Plan</h4>
                    ${tierChangeOptions}
                </div>` : ''}
            `;
        }
        // Free tier - show upgrade options
        else {
            let pricingCards = '';

            availablePlans.forEach(function(plan) {
                const featuresHtml = plan.features.map(f => `<li>${f}</li>`).join('');
                const isFeatured = plan.tier === 'premium' ? 'featured' : '';

                pricingCards += `
                    <div class="pricing-card ${isFeatured}">
                        <h3>${plan.name}</h3>
                        <div class="price">$${plan.price}<span style="font-size: 16px; color: #646970;">/mo</span></div>
                        <ul>${featuresHtml}</ul>
                        <button type="button" class="button button-primary automuse-upgrade" data-tier="${plan.tier}" data-price-id="${plan.price_id}">
                            Upgrade to ${plan.name}
                        </button>
                    </div>
                `;
            });

            html = `
                <div style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 16px; margin-bottom: 20px;">
                    <p style="margin: 0;">
                        <strong>Current Plan: Free Tier</strong><br>
                        <span style="color: #646970;">Upgrade to unlock advanced features!</span>
                    </p>
                </div>

                <div class="automuse-pricing-cards">
                    ${pricingCards}
                </div>
            `;
        }

        $('#automuse-billing-content').html(html);
        attachBillingHandlers();
    }

    /**
     * Attach click handlers to billing buttons
     */
    function attachBillingHandlers() {
        // Upgrade button click
        $('.automuse-upgrade').off('click').on('click', function() {
            const button = $(this);
            const tier = button.data('tier');
            const priceId = button.data('price-id');

            createCheckoutSession(priceId, button, tier);
        });

        // Downgrade button click
        $('.automuse-downgrade').off('click').on('click', function() {
            const button = $(this);
            const targetTier = button.data('tier');
            const priceId = button.data('price-id');

            handleDowngrade(targetTier, priceId, button);
        });

        // Manage billing button click
        $('.automuse-manage-billing').off('click').on('click', function() {
            const button = $(this);
            createPortalSession(button);
        });
    }

    /**
     * Handle downgrade with confirmation
     */
    function handleDowngrade(targetTier, priceId, button) {
        const tierName = capitalizeFirst(targetTier);
        const warningMessage = targetTier === 'free'
            ? 'Downgrading to Free will:\n\n' +
              '• Cancel your subscription immediately\n' +
              '• Disable scheduled post generation\n' +
              '• Disable comment automation\n' +
              '• Remove access to AI-generated users\n' +
              '• Limit you to 1 saved config\n' +
              '• Restrict scheduling to weekly only\n\n' +
              'Are you sure you want to downgrade to Free?'
            : `Downgrading to ${tierName} will reduce your feature access.\n\n` +
              'Your schedules and configurations will be adjusted to match the new tier limits.\n\n' +
              `Are you sure you want to downgrade to ${tierName}?`;

        if (!confirm(warningMessage)) {
            return;
        }

        if (targetTier === 'free') {
            // Cancel subscription via Stripe portal
            createPortalSession(button);
        } else {
            // Upgrade to lower tier (switch subscription)
            createCheckoutSession(priceId, button, targetTier);
        }
    }

    /**
     * Create Stripe checkout session
     */
    function createCheckoutSession(priceId, button, tier) {
        const originalText = button.text();
        button.prop('disabled', true).text('Creating checkout session...');

        $.ajax({
            url: automuseData.ajax_url,
            method: 'POST',
            data: {
                action: 'automuse_create_checkout',
                nonce: automuseData.nonce,
                price_id: priceId
            },
            success: function(response) {
                if (response.success && response.data.checkout_url) {
                    // Redirect to Stripe Checkout
                    window.location.href = response.data.checkout_url;
                } else {
                    showNotice('error', response.data || 'Failed to create checkout session');
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error('Checkout session error:', xhr, status, error);
                showNotice('error', 'Error creating checkout: ' + error);
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Create Stripe portal session
     */
    function createPortalSession(button) {
        const originalText = button.text();
        button.prop('disabled', true).text('Opening billing portal...');

        $.ajax({
            url: automuseData.ajax_url,
            method: 'POST',
            data: {
                action: 'automuse_create_portal',
                nonce: automuseData.nonce
            },
            success: function(response) {
                if (response.success && response.data.portal_url) {
                    // Redirect to Stripe Customer Portal
                    window.location.href = response.data.portal_url;
                } else {
                    showNotice('error', response.data || 'Failed to open billing portal');
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', 'Error opening portal: ' + error);
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Show billing error
     */
    function showBillingError(message) {
        $('#automuse-billing-content').html(`
            <div style="background: #fcf2f2; border-left: 4px solid #dc3232; padding: 16px;">
                <p style="margin: 0; color: #dc3232;">
                    <strong>Error loading billing information:</strong><br>
                    ${message}
                </p>
            </div>
        `);
    }

    /**
     * Show admin notice
     */
    function showNotice(type, message) {
        const noticeClass = type === 'success' ? 'notice-success' : (type === 'error' ? 'notice-error' : 'notice-warning');
        const notice = $(`
            <div class="notice ${noticeClass} is-dismissible" style="margin-left: 0;">
                <p><strong>${message}</strong></p>
            </div>
        `);
        $('.wrap > h1').after(notice);
    }

    /**
     * Helper: Capitalize first letter
     */
    function capitalizeFirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }
});
