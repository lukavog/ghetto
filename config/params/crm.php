<?php
/**
 * CRM (Customer Relationship Management) Configuration
 * Part of params.php - see main file for DB override legend
 *
 * CRM system for managing contacts, activities, deals, and sales pipeline.
 * Integrates with shop orders to auto-create customer contacts.
 *
 * Features:
 *   - Contact management (leads, customers, partners, vendors)
 *   - Activity tracking (notes, calls, emails, meetings, tasks)
 *   - Deal/opportunity pipeline with stages
 *   - Tags for contact segmentation
 *   - Lead scoring and lifetime value tracking
 *   - CSV import/export
 *   - Shop order integration
 *
 * Admin: /admin/crm/contacts, /admin/crm/deals, /admin/crm/tags
 * Helper: CrmHelper::isEnabled(), ::getContacts(), ::createDeal()
 * Models: CrmContact, CrmContactTag, CrmContactActivity, CrmDeal
 *
 * RBAC Permissions:
 *   - manageCrm - Full CRM access
 *   - manageContacts - Create, edit, delete contacts
 *   - viewContacts - View contact list and details
 *   - exportContacts - Export contacts to CSV
 *   - manageDeals - Create, edit, delete deals
 *   - manageCrmTags - Create, edit, delete tags
 */

return [
    // -------------------------------------------------------------------------
    // General Settings
    // -------------------------------------------------------------------------
    //
    'currency' => 'EUR',                    // Default currency for deals
    'timezone' => 'Europe/Ljubljana',       // Timezone for activity timestamps
    'dateFormat' => 'Y-m-d',                // Date format for display
    'timeFormat' => 'H:i',                  // Time format for display

    // -------------------------------------------------------------------------
    // Contact Settings
    // -------------------------------------------------------------------------
    //
    'contacts' => [
        'defaultType' => 'lead',            // lead, customer, partner, vendor, other
        'autoCreateFromOrders' => true,     // Create contacts from shop orders
        'autoCreateFromUsers' => false,     // Create contacts from user registrations
        'requireEmail' => false,            // Require email for contacts
        'requireName' => false,             // Require first or last name
        'duplicateCheck' => 'email',        // Check duplicates by: email, phone, both, none

        // Lead scoring (points)
        'scoring' => [
            'enabled' => true,              // Enable lead scoring
            'newLead' => 0,                 // Initial score for new leads
            'orderPlaced' => 50,            // Points for placing an order
            'emailOpened' => 5,             // Points for opening email
            'linkClicked' => 10,            // Points for clicking link
            'formSubmitted' => 20,          // Points for form submission
            'highValueThreshold' => 100,    // Score to be considered high-value lead
        ],
    ],

    // -------------------------------------------------------------------------
    // Activity Settings
    // -------------------------------------------------------------------------
    //
    'activities' => [
        'enabledTypes' => [                 // Enabled activity types
            'note', 'call', 'email', 'meeting', 'task', 'order', 'payment', 'other'
        ],
        'defaultType' => 'note',            // Default activity type
        'autoLogOrders' => true,            // Auto-log order activities
        'autoLogPayments' => true,          // Auto-log payment activities
        'autoLogEmails' => false,           // Auto-log sent emails
    ],

    // -------------------------------------------------------------------------
    // Deal/Pipeline Settings
    // -------------------------------------------------------------------------
    //
    'deals' => [
        'stages' => [                       // Pipeline stages with probability
            'lead' => ['label' => 'Lead', 'probability' => 10, 'color' => '#6c757d'],
            'qualified' => ['label' => 'Qualified', 'probability' => 25, 'color' => '#0dcaf0'],
            'proposal' => ['label' => 'Proposal', 'probability' => 50, 'color' => '#0d6efd'],
            'negotiation' => ['label' => 'Negotiation', 'probability' => 75, 'color' => '#ffc107'],
            'won' => ['label' => 'Won', 'probability' => 100, 'color' => '#198754'],
            'lost' => ['label' => 'Lost', 'probability' => 0, 'color' => '#dc3545'],
        ],
        'defaultStage' => 'lead',           // Default stage for new deals
        'requireContact' => true,           // Require contact for deals
        'autoAdvance' => false,             // Auto-advance stage on activities
        'closeOnOrder' => true,             // Auto-close deal when order is placed
    ],

    // -------------------------------------------------------------------------
    // Tags Settings
    // -------------------------------------------------------------------------
    //
    'tags' => [
        'enabled' => true,                  // Enable contact tagging
        'allowCreate' => true,              // Allow creating tags on-the-fly
        'defaultColor' => '#6c757d',        // Default tag color
        'maxPerContact' => 20,              // Max tags per contact (0 = unlimited)
    ],

    // -------------------------------------------------------------------------
    // Import/Export Settings
    // -------------------------------------------------------------------------
    //
    'import' => [
        'enabled' => true,                  // Enable CSV import
        'maxRows' => 10000,                 // Max rows per import
        'duplicateAction' => 'update',      // skip, update, create_new
        'requiredFields' => ['email'],      // Required fields for import
    ],
    'export' => [
        'enabled' => true,                  // Enable CSV export
        'maxRows' => 50000,                 // Max rows per export
        'defaultFields' => [                // Default export fields
            'first_name', 'last_name', 'email', 'phone', 'company',
            'type', 'source', 'score', 'created_at',
        ],
    ],

    // -------------------------------------------------------------------------
    // Integration Settings
    // -------------------------------------------------------------------------
    //
    'integrations' => [
        'shop' => [
            'enabled' => true,              // Link to shop module
            'createOnOrder' => true,        // Create contact on order
            'updateOnOrder' => true,        // Update contact on repeat order
            'trackLifetimeValue' => true,   // Track total order value
        ],
        'booking' => [
            'enabled' => true,              // Link to booking module
            'createOnBooking' => true,      // Create contact on booking
        ],
        'newsletter' => [
            'enabled' => true,              // Link to newsletter/subscriber
            'syncSubscribers' => false,     // Sync subscriber status
        ],
    ],

    // -------------------------------------------------------------------------
    // Display Settings
    // -------------------------------------------------------------------------
    //
    'display' => [
        'contactsPerPage' => 25,            // Contacts per page
        'dealsPerPage' => 20,               // Deals per page
        'activitiesPerPage' => 15,          // Activities per page
        'showScores' => true,               // Show lead scores
        'showLifetimeValue' => true,        // Show lifetime value
        'showCompanyLogo' => false,         // Show company logo (via Clearbit etc)
        'pipelineView' => 'board',          // board, list, table
    ],
];
