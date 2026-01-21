<?php
/**
 * RBAC Configuration (Role-Based Access Control)
 * Part of params.php - see main file for DB override legend
 *
 * This configures the Yii2 Role-Based Access Control (RBAC) system which manages
 * user permissions through roles, permissions, and hierarchies stored in the database.
 *
 * INTEGRATION POINTS:
 *   - Helper: RbacHelper (all RBAC operations)
 *   - Models: AuthItem (roles/permissions), AuthAssignment (user-role mappings)
 *   - Database: auth_rule, auth_item, auth_item_child, auth_assignment (db/schema.sql lines 122-178)
 *   - Component: authManager in config/web.php (Yii2 DbManager)
 *   - Header: header.menuItems[].roles for role-based menu visibility
 *
 * HOW RBAC WORKS:
 *   1. Permissions (type=2): Atomic actions like 'manageUsers', 'viewAdminPanel'
 *   2. Roles (type=1): Groups of permissions like 'admin', 'moderator', 'user'
 *   3. Hierarchy (auth_item_child): Roles inherit permissions (admin includes moderator permissions)
 *   4. Assignments (auth_assignment): Users are assigned roles (user_id → role)
 *   5. Check access: Yii::$app->user->can('permissionName') returns true/false
 *
 * DATABASE SCHEMA (4 tables):
 *   - auth_rule: Custom business rules (usually empty)
 *   - auth_item: Stores roles (type=1) and permissions (type=2)
 *   - auth_item_child: Defines role hierarchy (parent → child relationships)
 *   - auth_assignment: Maps users to roles (user_id → role_name)
 *
 * DEFAULT ROLES & PERMISSIONS:
 *   Roles:
 *     - superadmin: Full system access (all permissions)
 *     - admin: User and content management
 *     - user: Basic authenticated user
 *
 *   Permissions:
 *     - manageUsers, manageRoles, viewAdminPanel, manageContent
 *     - updateOwnProfile, deleteOwnAccount, uploadFiles, manageTranslations
 *
 * USING RBAC IN CODE:
 *   Check permission:
 *     if (Yii::$app->user->can('manageUsers')) {
 *         // User has permission
 *     }
 *
 *   Assign role to user:
 *     AuthAssignment::assign('admin', $userId);
 *
 *   Get user's roles:
 *     $roles = AuthAssignment::getUserRoles($userId);
 *
 *   Menu visibility (header config):
 *     ['label' => 'Admin Panel', 'roles' => ['admin', 'superadmin'], ...]
 *
 * IMPORTANT SECURITY WARNINGS:
 *   - NEVER disable RBAC in production (security vulnerability)
 *   - Protect superadminIds to prevent admin lockout (cannot delete via UI)
 *   - Carefully review guestAccessibleActions (minimize public exposure)
 *   - Cache permissions for performance but invalidate cache on role changes
 *   - Regular role assignment audits recommended (who has what access)
 *   - DefaultRole auto-assigned to new users (choose carefully!)
 *
 * CROSS-REFERENCES:
 *   - Header menu filtering: header.menuItems[].roles
 *   - User authentication: auth section
 *   - Admin panel routing: rbac.adminPanel.baseUrl
 *   - Database schema: db/schema.sql lines 122-178 (auth_* tables)
 *   - Component config: config/web.php authManager (DbManager)
 */

return [
    // Core RBAC settings - Main configuration for access control system
    // Used by: All controllers, HeaderHelper, AccessControl behaviors
    // Feature toggle: Must also enable features.rbac = true
    'enabled' => true,                      // Enable RBAC system
                                            // FALSE in production = SECURITY VULNERABILITY!
                                            // When disabled, anyone can access any action
    'defaultRole' => 'user',                // Role automatically assigned to new users
                                            // null = no default role (admin must assign)
                                            // 'user' = basic authenticated user permissions
                                            // Applied during signup (SignupForm)
    'superadminIds' => [1],                 // Protected user IDs (cannot delete/modify via UI)
                                            // Prevents accidental admin lockout
                                            // Add all superadmin user IDs here
                                            // These users always have full access
    'cachePermissions' => true,             // Cache permission checks for performance
                                            // TRUE recommended for production
                                            // Invalidate cache after role/permission changes
    'cacheDuration' => 3600,                // Permission cache lifetime (1 hour)
                                            // Balance between performance and freshness
                                            // Shorter = more database queries, fresher permissions

    // Admin panel settings - Administrative interface configuration
    // Used by: Admin controllers, admin routes
    // Access: Requires viewAdminPanel permission (admin, superadmin roles)
    'adminPanel' => [
        'enabled' => true,                  // Enable admin panel routes
                                            // When false, admin routes return 404
        'baseUrl' => '/admin',              // Admin panel URL prefix
                                            // All admin routes start with this
                                            // Examples: /admin/users, /admin/settings
        'requirePermission' => 'viewAdminPanel', // Permission required to access admin panel
                                            // Checked by AccessControl behavior
                                            // Default: admin and superadmin have this
    ],

    // Guest accessible actions - Public routes that don't require authentication
    // Used by: AccessControl behavior in controllers
    // Security: Minimize this list - only truly public pages
    // Format: 'controller/action' (e.g., 'site/index')
    // Wildcards: Use 'controller/*' for all actions (e.g., 'api/*')
    'guestAccessibleActions' => [
        'site/index',                       // Homepage
        'site/login',                       // Login page
        'site/signup',                      // Registration page
        'site/request-password-reset',      // Password reset request
        'site/reset-password',              // Password reset form
        'site/verify-email',                // Email verification
        'site/about',                       // About page
        'site/contact',                     // Contact form
        'site/error',                       // Error pages
                                            // Add new public routes carefully!
                                            // Each entry bypasses authentication
    ],
];
