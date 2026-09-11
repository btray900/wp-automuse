<?php

/**
 * Dashboard Billing Section
 * Displays subscription status and upgrade options
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<!-- Subscription & Billing Section -->
<div class="automuse-billing-section" style="margin-top: 20px;">
    <h2>💳 Subscription & Billing</h2>

    <div id="automuse-billing-content" style="padding: 15px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px;">
        <p style="text-align: center; color: #646970;">
            <span class="dashicons dashicons-update spin" style="font-size: 20px;"></span><br>
            Loading subscription status...
        </p>
    </div>
</div>

<style>
    .automuse-billing-section {
        background: #fff;
        padding: 20px;
        border: 1px solid #ccd0d4;
        border-radius: 4px;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
    }

    .automuse-billing-section h2 {
        margin-top: 0;
    }

    .automuse-pricing-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .pricing-card {
        border: 2px solid #ddd;
        border-radius: 8px;
        padding: 24px;
        text-align: center;
        transition: all 0.2s;
        background: #fff;
    }

    .pricing-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .pricing-card.featured {
        border-color: #2271b1;
        background: #f0f6fc;
        position: relative;
    }

    .pricing-card.featured::before {
        content: "MOST POPULAR";
        position: absolute;
        top: -12px;
        left: 50%;
        transform: translateX(-50%);
        background: #2271b1;
        color: #fff;
        padding: 4px 12px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 600;
    }

    .pricing-card h3 {
        margin: 0 0 12px 0;
        color: #1d2327;
        font-size: 24px;
    }

    .pricing-card .price {
        font-size: 36px;
        font-weight: bold;
        color: #2271b1;
        margin: 12px 0;
    }

    .pricing-card ul {
        list-style: none;
        padding: 0;
        margin: 20px 0;
        text-align: left;
    }

    .pricing-card ul li {
        padding: 10px 0;
        border-bottom: 1px solid #eee;
        font-size: 14px;
    }

    .pricing-card ul li:last-child {
        border-bottom: none;
    }

    .pricing-card ul li::before {
        content: "✓ ";
        color: #46b450;
        font-weight: bold;
        margin-right: 8px;
        font-size: 16px;
    }

    .pricing-card .button {
        width: 100%;
        margin-top: 16px;
        padding: 12px 24px;
        height: auto;
        font-size: 15px;
    }

    .subscription-badge {
        display: inline-block;
        padding: 8px 16px;
        border-radius: 4px;
        font-weight: 600;
        margin-bottom: 16px;
    }

    .subscription-badge.active {
        background: #d5f4e6;
        color: #00a32a;
        border: 1px solid #00a32a;
    }

    .subscription-badge.beta {
        background: #f0e5ff;
        color: #7c3aed;
        border: 1px solid #7c3aed;
    }

    @keyframes spin {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    .spin {
        animation: spin 1s linear infinite;
    }
</style>