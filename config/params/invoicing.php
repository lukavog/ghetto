<?php
/**
 * Invoicing Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Invoice generation, billing, and subscription management.
 *
 * INTEGRATION POINTS:
 *   - Helper: InvoiceHelper (create, send, record payments)
 *   - Models: Invoice, InvoiceItem, InvoicePayment, Subscription
 *   - Database: invoice, invoice_item, invoice_payment, subscription tables
 *   - Feature flag: features.invoicing enables/disables
 *
 * INVOICE WORKFLOW:
 *   draft → sent → viewed → paid (or overdue → paid)
 *   draft → canceled
 *   any → void
 *
 * SUBSCRIPTION WORKFLOW:
 *   trialing → active → canceled
 *   active → past_due → unpaid → canceled
 *   active → paused → active
 *
 * USAGE:
 *   $invoice = InvoiceHelper::create($data, $items);
 *   InvoiceHelper::send($invoiceId);
 *   InvoiceHelper::recordPayment($invoiceId, 100.00, 'card');
 *   $subscription = InvoiceHelper::createSubscription($userId, $plan);
 */

return [
    'enabled' => true,

    // -------------------------------------------------------------------------
    // Invoice Settings
    // -------------------------------------------------------------------------
    //
    'numberPrefix' => 'INV',                // Invoice number prefix
    'dueDays' => 30,                        // Default payment due days
    'currency' => 'EUR',                    // Default currency

    // -------------------------------------------------------------------------
    // Invoice Defaults
    // -------------------------------------------------------------------------
    //
    'defaultTerms' => 'Payment is due within {days} days of invoice date.',
    'defaultFooter' => 'Thank you for your business.',
    'defaultNotes' => '',

    // -------------------------------------------------------------------------
    // Company Details (for invoice header)
    // -------------------------------------------------------------------------
    //
    'company' => [
        'name' => 'Your Company Name',
        'address' => [
            'line1' => '123 Business Street',
            'line2' => '',
            'city' => 'City',
            'state' => '',
            'postalCode' => '12345',
            'country' => 'Country',
        ],
        'email' => 'billing@example.com',
        'phone' => '',
        'taxId' => '',                      // VAT/Tax ID number
        'logo' => '',                       // Company logo path
    ],

    // -------------------------------------------------------------------------
    // PDF Settings
    // -------------------------------------------------------------------------
    //
    'pdf' => [
        'enabled' => true,                  // Generate PDF invoices
        'storagePath' => '@app/runtime/invoices',
        'paperSize' => 'A4',
        'orientation' => 'portrait',
    ],

    // -------------------------------------------------------------------------
    // Email Settings
    // -------------------------------------------------------------------------
    //
    'email' => [
        'sendOnCreate' => false,            // Auto-send when created
        'sendReminders' => true,            // Send payment reminders
        'reminderDays' => [7, 3, 1, 0],     // Days before due date
        'overdueReminders' => [1, 7, 14],   // Days after due date
    ],

    // -------------------------------------------------------------------------
    // Subscription Settings
    // -------------------------------------------------------------------------
    //
    'subscriptions' => [
        'enabled' => true,                  // Enable subscriptions
        'trialDays' => 14,                  // Default trial period
        'gracePeriodDays' => 3,             // Grace period for failed payments
        'cancelAtPeriodEnd' => true,        // Default cancellation behavior
        'sendRenewalReminder' => true,      // Remind before renewal
        'renewalReminderDays' => 3,         // Days before renewal to remind
    ],

    // -------------------------------------------------------------------------
    // Tax Settings
    // -------------------------------------------------------------------------
    //
    'tax' => [
        'enabled' => true,                  // Enable tax on invoices
        'defaultRate' => 20,                // Default tax rate (%)
        'taxLabel' => 'VAT',                // Tax label
        'inclusive' => false,               // Tax included in prices
    ],
];
