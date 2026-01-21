<?php
/**
 * Affiliate/Referral System Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Affiliate program for referral tracking, commissions, and payouts.
 * Tracks clicks, conversions, and calculates commissions automatically.
 *
 * Features:
 *   - Unique referral codes/links
 *   - Click tracking with attribution window
 *   - Automatic commission calculation
 *   - Percentage or fixed commissions
 *   - Commission approval workflow
 *   - Payout management
 *   - Affiliate dashboard
 *
 * Admin: /admin/affiliates, /admin/affiliate-payouts
 * Helper: AffiliateHelper::isEnabled(), ::trackVisit(), ::recordConversion()
 * Models: Affiliate, AffiliateClick, AffiliateCommission, AffiliatePayout
 *
 * RBAC Permissions:
 *   - manageAffiliates - Full affiliate admin access
 *   - approveAffiliates - Approve/reject affiliate applications
 *   - manageCommissions - Approve/reject commissions
 *   - processPayouts - Process affiliate payouts
 */

return [
    // -------------------------------------------------------------------------
    // General Settings
    // -------------------------------------------------------------------------
    // Settings marked with ⚙️ DB: can be overridden via Admin > Settings > Affiliates
    //
    'currency' => 'EUR',                    // ⚙️ DB: affiliates_currency
    'autoApprove' => false,                 // ⚙️ DB: affiliates_auto_approve
    'defaultCommissionRate' => 10.00,       // ⚙️ DB: affiliates_default_rate
    'defaultCommissionType' => 'percentage', // ⚙️ DB: affiliates_commission_type
    'defaultCookieDays' => 30,              // ⚙️ DB: affiliates_cookie_days

    // -------------------------------------------------------------------------
    // Commission Settings
    // -------------------------------------------------------------------------
    //
    'commissions' => [
        'trackOrders' => true,              // Track shop orders
        'trackSubscriptions' => true,       // Track subscription signups
        'trackSignups' => false,            // Track user registrations
        'minimumOrderAmount' => 0,          // Min order to earn commission
        'autoApprove' => false,             // Auto-approve commissions
        'approvalDelayDays' => 30,          // Days before auto-approval
    ],

    // -------------------------------------------------------------------------
    // Payout Settings
    // -------------------------------------------------------------------------
    //
    'payouts' => [
        'minimumPayout' => 50.00,           // ⚙️ DB: affiliates_min_payout
        'paymentMethods' => ['paypal', 'bank_transfer'], // ⚙️ DB: affiliates_payout_methods (CSV)
        'payoutSchedule' => 'manual',       // manual, weekly, biweekly, monthly
        'payoutDay' => 1,                   // Day of month for scheduled payouts
    ],

    // -------------------------------------------------------------------------
    // Tracking Settings
    // -------------------------------------------------------------------------
    //
    'tracking' => [
        'cookieName' => 'affiliate_ref',    // Cookie name
        'queryParam' => 'ref',              // URL parameter name
        'clearCookieOnConversion' => false, // Clear after conversion
        'trackIpAddress' => true,
        'trackUserAgent' => true,
    ],

    // -------------------------------------------------------------------------
    // Code Settings
    // -------------------------------------------------------------------------
    //
    'codes' => [
        'length' => 8,                      // Referral code length
        'allowCustom' => true,              // Allow custom codes
        'prefix' => '',                     // Code prefix (e.g., 'REF-')
    ],

    // -------------------------------------------------------------------------
    // Display Settings
    // -------------------------------------------------------------------------
    //
    'display' => [
        'showDashboard' => true,            // Show affiliate dashboard to users
        'showInProfile' => true,            // Show referral link in user profile
        'dashboardStats' => ['clicks', 'conversions', 'earnings', 'pending'],
    ],
];
