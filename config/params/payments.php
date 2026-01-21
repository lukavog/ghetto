<?php
/**
 * Payments Configuration - Payment Processing with Stripe & PayPal
 * Part of params.php - see main file for DB override legend
 *
 * Unified payment processing supporting multiple providers.
 * Handles one-time payments, subscriptions, and refunds.
 *
 * Admin: /admin/payments
 * Webhooks: /payment/stripe-webhook, /payment/paypal-webhook
 * Helpers: PaymentHelper::createPaymentIntent(), ::refund()
 *
 * IMPORTANT: API keys should be stored in .env file, not here!
 * Use getenv('STRIPE_SECRET_KEY') in your application.
 */

return [
    'enabled' => true,

    // -------------------------------------------------------------------------
    // General Settings
    // -------------------------------------------------------------------------
    //
    'defaultCurrency' => 'EUR',         // Default currency for payments
    'defaultProvider' => 'stripe',       // Default payment provider

    // -------------------------------------------------------------------------
    // Stripe Configuration
    // -------------------------------------------------------------------------
    // Install: composer require stripe/stripe-php
    // Dashboard: https://dashboard.stripe.com
    //
    'stripe' => [
        'enabled' => true,
        'testMode' => true,             // Use test API keys
        'webhookEndpoint' => '/payment/stripe-webhook',
        'supportedMethods' => ['card', 'sepa_debit', 'ideal', 'bancontact'],
        'supportedCurrencies' => ['EUR', 'USD', 'GBP', 'CHF', 'PLN', 'CZK'],
        // API keys should be in .env:
        // STRIPE_PUBLIC_KEY=pk_test_xxx
        // STRIPE_SECRET_KEY=sk_test_xxx
        // STRIPE_WEBHOOK_SECRET=whsec_xxx
    ],

    // -------------------------------------------------------------------------
    // PayPal Configuration
    // -------------------------------------------------------------------------
    // Install: composer require paypal/paypal-checkout-sdk
    // Dashboard: https://developer.paypal.com
    //
    'paypal' => [
        'enabled' => true,
        'testMode' => true,             // Use sandbox environment
        'webhookEndpoint' => '/payment/paypal-webhook',
        'supportedCurrencies' => ['EUR', 'USD', 'GBP', 'CHF'],
        // API keys should be in .env:
        // PAYPAL_CLIENT_ID=xxx
        // PAYPAL_CLIENT_SECRET=xxx
    ],

    // -------------------------------------------------------------------------
    // Transaction Settings
    // -------------------------------------------------------------------------
    //
    'transactions' => [
        'retentionDays' => 2555,        // Keep transaction logs (7 years)
        'logWebhooks' => true,          // Log all incoming webhooks
    ],

    // -------------------------------------------------------------------------
    // Refund Settings
    // -------------------------------------------------------------------------
    //
    'refunds' => [
        'allowPartial' => true,         // Allow partial refunds
        'requireReason' => true,        // Require reason for refunds
        'maxDays' => 180,               // Max days after payment to allow refund
    ],

    // -------------------------------------------------------------------------
    // Checkout Settings
    // -------------------------------------------------------------------------
    //
    'checkout' => [
        'successUrl' => '/payment/success',
        'cancelUrl' => '/payment/cancel',
        'collectBillingAddress' => true,
        'collectPhone' => false,
    ],
];
