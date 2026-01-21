<?php

namespace app\helpers;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * AdminHelper
 *
 * Helper for admin panel operations
 *
 * Features:
 * - Get admin configuration
 * - Build sidebar menu items with permission-based filtering
 * - Dashboard configuration
 * - Quick action management
 *
 * Usage:
 * // Check if admin is enabled
 * if (AdminHelper::isEnabled()) { ... }
 *
 * // Get configuration
 * $sidebarConfig = AdminHelper::getSidebarConfig();
 *
 * // Get filtered menu items
 * $menuItems = AdminHelper::getMenuItems();
 */
class AdminHelper
{
    /**
     * Check if admin panel feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['admin'] ?? false;
        $adminEnabled = Yii::$app->params['admin']['enabled'] ?? false;

        return $featuresEnabled && $adminEnabled;
    }

    /**
     * Get admin configuration value
     *
     * @param string $key Configuration key (supports dot notation: 'sidebar.width')
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['admin'] ?? [];

        if ($key === null) {
            return $config;
        }

        // Support dot notation
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Get sidebar configuration
     *
     * @param string|null $key Specific sidebar key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getSidebarConfig($key = null, $default = null)
    {
        $sidebar = self::getConfig('sidebar', []);

        if ($key === null) {
            return $sidebar;
        }

        return $sidebar[$key] ?? $default;
    }

    /**
     * Get dashboard configuration
     *
     * @param string|null $key Specific dashboard key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getDashboardConfig($key = null, $default = null)
    {
        $dashboard = self::getConfig('dashboard', []);

        if ($key === null) {
            return $dashboard;
        }

        return $dashboard[$key] ?? $default;
    }

    /**
     * Get sidebar menu items configuration
     *
     * @return array
     */
    public static function getSidebarItemsConfig()
    {
        return self::getConfig('sidebarItems', []);
    }

    /**
     * Get filtered menu items based on user permissions
     *
     * @return array Menu items compatible with Yii Nav widget
     */
    public static function getMenuItems()
    {
        $items = self::getSidebarItemsConfig();
        $user = Yii::$app->user;

        return self::filterMenuItemsByPermission($items, $user);
    }

    /**
     * Filter menu items by permission, visibility, and feature flags
     *
     * @param array $items Menu items to filter
     * @param \yii\web\User $user Current user
     * @return array Filtered menu items
     */
    protected static function filterMenuItemsByPermission($items, $user)
    {
        $filtered = [];

        foreach ($items as $item) {
            // Check visibility
            if (isset($item['visible']) && !$item['visible']) {
                continue;
            }

            // Check feature flag - hide item if feature is disabled
            if (!self::checkMenuItemFeature($item)) {
                continue;
            }

            // Check permission-based access
            if (!self::checkMenuItemPermission($item, $user)) {
                continue;
            }

            // Process nested items
            if (!empty($item['items'])) {
                $item['items'] = self::filterMenuItemsByPermission($item['items'], $user);

                // Skip parent if all children are filtered out
                if (empty($item['items'])) {
                    continue;
                }
            }

            // Build the menu item
            $menuItem = [
                'label' => T::t($item['label']),
                'url' => $item['url'] ?? '#',
            ];

            // Add icon if present
            if (!empty($item['icon'])) {
                $menuItem['label'] = '<i class="' . $item['icon'] . ' me-2"></i>' . $menuItem['label'];
                $menuItem['encode'] = false;
            }

            // Add nested items
            if (!empty($item['items'])) {
                $menuItem['items'] = $item['items'];
            }

            // Add link options with search keywords
            $linkOptions = $item['linkOptions'] ?? [];
            if (!empty($item['keywords'])) {
                $linkOptions['data-keywords'] = $item['keywords'];
            }
            // Store original label for search (without HTML)
            $linkOptions['data-label'] = $item['label'];
            if (!empty($linkOptions)) {
                $menuItem['linkOptions'] = $linkOptions;
            }

            $filtered[] = $menuItem;
        }

        return $filtered;
    }

    /**
     * Check if user has required permission for menu item
     *
     * @param array $item Menu item configuration
     * @param \yii\web\User $user Current user
     * @return bool
     */
    protected static function checkMenuItemPermission($item, $user)
    {
        $permission = $item['permission'] ?? null;

        // No permission required = accessible if user has viewAdminPanel
        if (empty($permission)) {
            return true;
        }

        // Check if RBAC is enabled
        if (!RbacHelper::isEnabled()) {
            return true;
        }

        // Check if user has the required permission
        return RbacHelper::checkAccess($permission);
    }

    /**
     * Check if menu item's feature is enabled
     *
     * Menu items can specify a 'feature' key that maps to params['features'][key].
     * If the feature is disabled, the menu item is hidden.
     *
     * @param array $item Menu item configuration
     * @return bool True if feature is enabled or no feature specified
     */
    protected static function checkMenuItemFeature($item)
    {
        $feature = $item['feature'] ?? null;

        // No feature specified = always visible (core functionality)
        if (empty($feature)) {
            return true;
        }

        // Check if feature is enabled in params['features']
        return self::isFeatureEnabled($feature);
    }

    /**
     * Check if a feature is enabled
     *
     * @param string $feature Feature key from params['features']
     * @return bool
     */
    public static function isFeatureEnabled($feature)
    {
        return Yii::$app->params['features'][$feature] ?? false;
    }

    /**
     * Check if user has permission
     *
     * @param string $permission Permission name
     * @return bool
     */
    public static function hasPermission($permission)
    {
        return RbacHelper::checkAccess($permission);
    }

    /**
     * Get superadmin user IDs
     *
     * @return array
     */
    public static function getSuperadminIds()
    {
        return Yii::$app->params['rbac']['superadminIds'] ?? [1];
    }

    /**
     * Check if current user is superadmin
     *
     * @return bool
     */
    public static function isSuperadmin()
    {
        return RbacHelper::isSuperadmin(Yii::$app->user->id);
    }

    /**
     * Get role badges configuration for sidebar menu items
     *
     * Returns an array mapping roles to their badge configuration:
     * - abbr: Single letter abbreviation (S, A, M, U)
     * - label: Full role name
     * - class: CSS class for badge color
     *
     * @return array
     */
    public static function getRoleBadgeConfig()
    {
        return [
            'superadmin' => [
                'abbr' => 'S',
                'label' => T::t('Superadmin'),
                'class' => 'admin-role-badge admin-role-badge-superadmin',
            ],
            'admin' => [
                'abbr' => 'A',
                'label' => T::t('Admin'),
                'class' => 'admin-role-badge admin-role-badge-admin',
            ],
            'moderator' => [
                'abbr' => 'M',
                'label' => T::t('Moderator'),
                'class' => 'admin-role-badge admin-role-badge-moderator',
            ],
            'user' => [
                'abbr' => 'U',
                'label' => T::t('User'),
                'class' => 'admin-role-badge admin-role-badge-user',
            ],
        ];
    }

    /**
     * Get roles that have access to a specific permission
     *
     * This checks which roles can access a given permission by examining
     * the RBAC hierarchy. Returns role names ordered from highest to lowest.
     *
     * @param string|null $permission Permission name to check
     * @return array Array of role names that can access this permission
     */
    public static function getRolesWithPermission($permission)
    {
        if (!RbacHelper::isEnabled()) {
            return ['user']; // Everyone has access when RBAC is disabled
        }

        if (empty($permission)) {
            // No permission required = viewAdminPanel is sufficient
            return ['superadmin', 'admin', 'moderator'];
        }

        $auth = Yii::$app->authManager;
        $roles = [];

        // Check each role to see if it has the permission
        $roleOrder = ['superadmin', 'admin', 'moderator', 'user'];
        foreach ($roleOrder as $roleName) {
            $role = $auth->getRole($roleName);
            if ($role) {
                // Check if role has permission directly or through hierarchy
                $permissions = $auth->getPermissionsByRole($roleName);
                if (isset($permissions[$permission])) {
                    $roles[] = $roleName;
                }
            }
        }

        // Superadmin always has access
        if (!in_array('superadmin', $roles)) {
            array_unshift($roles, 'superadmin');
        }

        return $roles;
    }

    /**
     * Get sidebar menu items with role badge info for superadmin view
     *
     * @return array Menu items with 'roleBadges' key added
     */
    public static function getMenuItemsWithRoleBadges()
    {
        $items = self::getSidebarItemsConfig();
        $user = Yii::$app->user;
        $badgeConfig = self::getRoleBadgeConfig();

        return self::filterMenuItemsWithBadges($items, $user, $badgeConfig);
    }

    /**
     * Filter menu items and add role badges
     *
     * @param array $items Menu items to filter
     * @param \yii\web\User $user Current user
     * @param array $badgeConfig Role badge configuration
     * @return array Filtered menu items with badges
     */
    protected static function filterMenuItemsWithBadges($items, $user, $badgeConfig)
    {
        $filtered = [];

        foreach ($items as $item) {
            // Check visibility
            if (isset($item['visible']) && !$item['visible']) {
                continue;
            }

            // Check feature flag - hide item if feature is disabled
            if (!self::checkMenuItemFeature($item)) {
                continue;
            }

            // Check permission-based access
            if (!self::checkMenuItemPermission($item, $user)) {
                continue;
            }

            // Get roles with access to this item's permission
            $permission = $item['permission'] ?? null;
            $accessRoles = self::getRolesWithPermission($permission);

            // Build role badges HTML
            $badgesHtml = '';
            foreach ($accessRoles as $roleName) {
                if (isset($badgeConfig[$roleName])) {
                    $badge = $badgeConfig[$roleName];
                    $badgesHtml .= '<span class="' . $badge['class'] . '" title="' . $badge['label'] . '">' . $badge['abbr'] . '</span>';
                }
            }

            // Process nested items
            if (!empty($item['items'])) {
                $item['items'] = self::filterMenuItemsWithBadges($item['items'], $user, $badgeConfig);

                // Skip parent if all children are filtered out
                if (empty($item['items'])) {
                    continue;
                }
            }

            // Build the menu item
            $menuItem = [
                'label' => T::t($item['label']),
                'url' => $item['url'] ?? '#',
            ];

            // Add icon if present
            if (!empty($item['icon'])) {
                $menuItem['label'] = '<i class="' . $item['icon'] . ' me-2"></i>' . $menuItem['label'];
                $menuItem['encode'] = false;
            }

            // Add role badges
            if (!empty($badgesHtml)) {
                $menuItem['label'] .= '<span class="admin-role-badges ms-auto">' . $badgesHtml . '</span>';
                $menuItem['encode'] = false;
            }

            // Add nested items
            if (!empty($item['items'])) {
                $menuItem['items'] = $item['items'];
            }

            // Add link options with search keywords
            $linkOptions = $item['linkOptions'] ?? [];
            if (!empty($item['keywords'])) {
                $linkOptions['data-keywords'] = $item['keywords'];
            }
            // Store original label for search (without HTML)
            $linkOptions['data-label'] = $item['label'];
            if (!empty($linkOptions)) {
                $menuItem['linkOptions'] = $linkOptions;
            }

            $filtered[] = $menuItem;
        }

        return $filtered;
    }

    /**
     * Get sidebar groups configuration
     *
     * @return array
     */
    public static function getSidebarGroupsConfig()
    {
        return self::getConfig('sidebarGroups', []);
    }

    /**
     * Get filtered menu items organized by groups
     *
     * Returns an array of groups, each containing:
     * - key: Group key
     * - label: Translated group label
     * - items: Array of menu items in this group
     *
     * Empty groups (after permission filtering) are excluded.
     *
     * @param bool $withBadges Include role badges (for superadmin view)
     * @return array
     */
    public static function getGroupedMenuItems($withBadges = false)
    {
        $items = self::getSidebarItemsConfig();
        $groups = self::getSidebarGroupsConfig();
        $user = Yii::$app->user;
        $badgeConfig = $withBadges ? self::getRoleBadgeConfig() : null;

        // Sort groups by order
        uasort($groups, function($a, $b) {
            return ($a['order'] ?? 999) <=> ($b['order'] ?? 999);
        });

        // Initialize grouped structure
        $grouped = [];
        foreach ($groups as $key => $group) {
            $grouped[$key] = [
                'key' => $key,
                'label' => $group['label'],
                'items' => [],
            ];
        }

        // Distribute items into groups
        foreach ($items as $item) {
            // Check visibility
            if (isset($item['visible']) && !$item['visible']) {
                continue;
            }

            // Check feature flag
            if (!self::checkMenuItemFeature($item)) {
                continue;
            }

            // Check permission
            if (!self::checkMenuItemPermission($item, $user)) {
                continue;
            }

            // Determine group
            $groupKey = $item['group'] ?? 'system';
            if (!isset($grouped[$groupKey])) {
                $groupKey = 'system'; // Fallback to system group
            }

            // Build menu item
            $menuItem = self::buildMenuItem($item, $badgeConfig);

            $grouped[$groupKey]['items'][] = $menuItem;
        }

        // Remove empty groups and translate labels
        $result = [];
        foreach ($grouped as $key => $group) {
            if (!empty($group['items'])) {
                $group['label'] = T::t($group['label']);
                $result[] = $group;
            }
        }

        return $result;
    }

    /**
     * Build a single menu item with optional role badges
     *
     * @param array $item Raw item configuration
     * @param array|null $badgeConfig Badge config (null = no badges)
     * @return array
     */
    protected static function buildMenuItem($item, $badgeConfig = null)
    {
        $menuItem = [
            'label' => T::t($item['label']),
            'url' => $item['url'] ?? '#',
        ];

        // Add icon if present
        if (!empty($item['icon'])) {
            $menuItem['label'] = '<i class="' . $item['icon'] . ' me-2"></i>' . $menuItem['label'];
            $menuItem['encode'] = false;
        }

        // Add role badges if enabled
        if ($badgeConfig !== null) {
            $permission = $item['permission'] ?? null;
            $accessRoles = self::getRolesWithPermission($permission);
            $badgesHtml = '';
            foreach ($accessRoles as $roleName) {
                if (isset($badgeConfig[$roleName])) {
                    $badge = $badgeConfig[$roleName];
                    $badgesHtml .= '<span class="' . $badge['class'] . '" title="' . $badge['label'] . '">' . $badge['abbr'] . '</span>';
                }
            }
            if (!empty($badgesHtml)) {
                $menuItem['label'] .= '<span class="admin-role-badges ms-auto">' . $badgesHtml . '</span>';
                $menuItem['encode'] = false;
            }
        }

        // Add link options with search keywords
        $linkOptions = $item['linkOptions'] ?? [];
        if (!empty($item['keywords'])) {
            $linkOptions['data-keywords'] = $item['keywords'];
        }
        $linkOptions['data-label'] = $item['label'];
        if (!empty($item['group'])) {
            $linkOptions['data-group'] = $item['group'];
        }
        if (!empty($linkOptions)) {
            $menuItem['linkOptions'] = $linkOptions;
        }

        return $menuItem;
    }

    /**
     * Get quick actions configuration
     *
     * @return array
     */
    public static function getQuickActionsConfig()
    {
        return self::getConfig('quickActions', []);
    }

    /**
     * Check if a specific dashboard section is enabled
     *
     * @param string $section Section name (e.g., 'showUserStats', 'showActivityStats')
     * @return bool
     */
    public static function isDashboardSectionEnabled($section)
    {
        return self::getDashboardConfig($section, true);
    }
}
