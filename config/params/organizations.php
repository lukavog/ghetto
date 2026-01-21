<?php
/**
 * Organizations Configuration - Multi-tenant SaaS Foundation
 * Part of params.php - see main file for DB override legend
 *
 * Enables organization-based multi-tenancy where users can belong to
 * multiple organizations with different roles. Organizations can have
 * subscriptions, members, and own resources like products, content, etc.
 *
 * Admin: /admin/organizations
 * Frontend: /organization/*
 * Helpers: OrganizationHelper::getCurrent(), ::isMember(), ::isAdmin()
 */

return [
    'enabled' => true,

    // -------------------------------------------------------------------------
    // Multi-tenancy Mode
    // -------------------------------------------------------------------------
    // How to determine the current organization context:
    // - 'session': Organization selected by user, stored in session (default)
    // - 'subdomain': Organization determined by subdomain (acme.yourdomain.com)
    // - 'path': Organization determined by URL path (/org/acme/...)
    //
    'tenancyMode' => 'session',

    // Default organization ID when no context is available (null = none)
    'defaultOrganization' => null,

    // -------------------------------------------------------------------------
    // Trial Settings
    // -------------------------------------------------------------------------
    // Free trial for new organizations before requiring subscription
    //
    'trial' => [
        'enabled' => true,              // Enable trial period for new orgs
        'duration' => 14,               // Trial duration in days
        'requireCard' => false,         // Require payment method for trial
    ],

    // -------------------------------------------------------------------------
    // Member Settings
    // -------------------------------------------------------------------------
    //
    'members' => [
        'maxPerOrganization' => null,   // Max members per org (null = plan-based)
        'allowMultipleOrganizations' => true, // Users can join multiple orgs
        'requireEmailVerification' => true,   // Verify email before accepting invite
    ],

    // -------------------------------------------------------------------------
    // Invitation Settings
    // -------------------------------------------------------------------------
    //
    'invitations' => [
        'expiryDays' => 7,              // Invitation link expiry in days
        'maxPending' => 50,             // Max pending invitations per org
        'resendCooldown' => 3600,       // Seconds before resending allowed
    ],

    // -------------------------------------------------------------------------
    // Default Features
    // -------------------------------------------------------------------------
    // Features available to organizations by default (can be overridden by plan)
    // These are checked via OrganizationHelper::hasFeature('shop')
    //
    'defaultFeatures' => [
        'shop' => false,                // E-commerce functionality
        'booking' => false,             // Appointment scheduling
        'community' => false,           // Community/forum features
        'crm' => false,                 // Customer relationship management
        'invoicing' => false,           // Invoice generation
        'affiliates' => false,          // Affiliate/referral system
        'maxProducts' => 10,            // Max products (for shop)
        'maxEvents' => 5,               // Max events
        'maxStorage' => 100,            // Max storage in MB
        'maxMembers' => 5,              // Max organization members
    ],

    // -------------------------------------------------------------------------
    // Roles and Permissions
    // -------------------------------------------------------------------------
    // Available roles within organizations (cannot be changed, only configured)
    //
    'roles' => [
        'owner' => [
            'label' => 'Owner',
            'description' => 'Full organization control, including billing and deletion',
            'canManageMembers' => true,
            'canManageBilling' => true,
            'canDeleteOrganization' => true,
        ],
        'admin' => [
            'label' => 'Admin',
            'description' => 'Manage members and organization settings',
            'canManageMembers' => true,
            'canManageBilling' => false,
            'canDeleteOrganization' => false,
        ],
        'member' => [
            'label' => 'Member',
            'description' => 'Regular member with access to organization resources',
            'canManageMembers' => false,
            'canManageBilling' => false,
            'canDeleteOrganization' => false,
        ],
        'billing' => [
            'label' => 'Billing',
            'description' => 'Access to billing and subscription management only',
            'canManageMembers' => false,
            'canManageBilling' => true,
            'canDeleteOrganization' => false,
        ],
    ],
];
