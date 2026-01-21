<?php

namespace app\helpers;

use Yii;
use app\helpers\ActivityLogHelper;

/**
 * RBAC Helper
 *
 * Provides utility methods for Role-Based Access Control (RBAC) operations.
 * All methods respect the RBAC feature toggle in params.php.
 */
class RbacHelper
{
    /**
     * Check if RBAC feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['rbac'] ?? false;
    }

    /**
     * Check if current user has access to a permission
     * Wrapper for Yii::$app->user->can() with feature check
     *
     * @param string $permission The permission name
     * @param array $params Optional parameters for permission rules
     * @param bool $allowCaching Whether to use caching
     * @return bool
     */
    public static function checkAccess($permission, $params = [], $allowCaching = true)
    {
        // If RBAC is disabled, allow all access
        if (!self::isEnabled()) {
            return true;
        }

        // If user is guest, deny access
        if (Yii::$app->user->isGuest) {
            return false;
        }

        return Yii::$app->user->can($permission, $params, $allowCaching);
    }

    /**
     * Get roles assigned to a user
     *
     * @param int $userId
     * @return array Array of role names
     */
    public static function getUserRoles($userId)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $auth = Yii::$app->authManager;
        $roles = $auth->getRolesByUser($userId);

        return array_keys($roles);
    }

    /**
     * Get permissions assigned to a user
     *
     * @param int $userId
     * @return array Array of permission names
     */
    public static function getUserPermissions($userId)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $auth = Yii::$app->authManager;
        $permissions = $auth->getPermissionsByUser($userId);

        return array_keys($permissions);
    }

    /**
     * Assign a role to a user
     *
     * @param string $roleName The role name
     * @param int $userId The user ID
     * @return bool True on success, false on failure
     */
    public static function assignRole($roleName, $userId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);

        if (!$role) {
            Yii::error("Role '{$roleName}' not found", __METHOD__);
            return false;
        }

        try {
            $auth->assign($role, $userId);

            // Clear cache if caching is enabled
            if (Yii::$app->params['rbac']['cachePermissions'] ?? false) {
                Yii::$app->cache->delete(['user', 'rbac', $userId]);
            }

            // Log role assignment
            ActivityLogHelper::log(
                'role_assigned',
                'user',
                $userId,
                ['role' => $roleName]
            );

            return true;
        } catch (\Exception $e) {
            Yii::error('Failed to assign role: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Revoke a role from a user
     *
     * @param string $roleName The role name
     * @param int $userId The user ID
     * @return bool True on success, false on failure
     */
    public static function revokeRole($roleName, $userId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);

        if (!$role) {
            Yii::error("Role '{$roleName}' not found", __METHOD__);
            return false;
        }

        try {
            $auth->revoke($role, $userId);

            // Clear cache if caching is enabled
            if (Yii::$app->params['rbac']['cachePermissions'] ?? false) {
                Yii::$app->cache->delete(['user', 'rbac', $userId]);
            }

            // Log role revocation
            ActivityLogHelper::log(
                'role_revoked',
                'user',
                $userId,
                ['role' => $roleName]
            );

            return true;
        } catch (\Exception $e) {
            Yii::error('Failed to revoke role: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Revoke all roles from a user
     *
     * @param int $userId The user ID
     * @return bool True on success, false on failure
     */
    public static function revokeAllRoles($userId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        try {
            $auth = Yii::$app->authManager;

            // Get roles before revoking for logging
            $roles = array_keys($auth->getRolesByUser($userId));

            $auth->revokeAll($userId);

            // Clear cache if caching is enabled
            if (Yii::$app->params['rbac']['cachePermissions'] ?? false) {
                Yii::$app->cache->delete(['user', 'rbac', $userId]);
            }

            // Log role revocation
            ActivityLogHelper::log(
                'all_roles_revoked',
                'user',
                $userId,
                ['revoked_roles' => $roles]
            );

            return true;
        } catch (\Exception $e) {
            Yii::error('Failed to revoke all roles: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Check if user has a specific role
     *
     * @param int $userId The user ID
     * @param string $roleName The role name
     * @return bool
     */
    public static function hasRole($userId, $roleName)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $roles = self::getUserRoles($userId);
        return in_array($roleName, $roles);
    }

    /**
     * Check if user is a superadmin (protected user)
     *
     * @param int $userId The user ID
     * @return bool
     */
    public static function isSuperadmin($userId)
    {
        $superadminIds = Yii::$app->params['rbac']['superadminIds'] ?? [1];
        return in_array($userId, $superadminIds);
    }

    /**
     * Get all available roles
     *
     * @return array Array of role objects
     */
    public static function getAllRoles()
    {
        if (!self::isEnabled()) {
            return [];
        }

        $auth = Yii::$app->authManager;
        return $auth->getRoles();
    }

    /**
     * Get roles formatted for dropdown selection
     * Returns array with role name as key and formatted label as value
     * Results are cached for performance
     *
     * @param bool $includeDescription Whether to include role description in label
     * @return array ['roleName' => 'Role Label'] or ['roleName' => 'Role Name - Description']
     */
    public static function getRolesForDropdown($includeDescription = true)
    {
        $cacheKey = 'rbac_roles_dropdown_' . ($includeDescription ? 'with_desc' : 'no_desc');
        $cacheDuration = 3600; // 1 hour

        return Yii::$app->cache->getOrSet($cacheKey, function () use ($includeDescription) {
            $roles = self::getAllRoles();
            $result = [];

            foreach ($roles as $name => $role) {
                if ($includeDescription && !empty($role->description)) {
                    $result[$name] = $name . ' - ' . $role->description;
                } else {
                    $result[$name] = $name;
                }
            }

            // Sort alphabetically
            asort($result);

            return $result;
        }, $cacheDuration);
    }

    /**
     * Get all available permissions
     *
     * @return array Array of permission objects
     */
    public static function getAllPermissions()
    {
        if (!self::isEnabled()) {
            return [];
        }

        $auth = Yii::$app->authManager;
        return $auth->getPermissions();
    }

    /**
     * Get role display name
     *
     * @param string $roleName The role name
     * @return string The formatted display name
     */
    public static function getRoleLabel($roleName)
    {
        $labels = [
            'superadmin' => 'Super Admin',
            'admin' => 'Administrator',
            'moderator' => 'Moderator',
            'user' => 'User',
        ];

        return $labels[$roleName] ?? ucfirst($roleName);
    }

    /**
     * Clear RBAC cache for a user
     *
     * @param int $userId The user ID
     * @return bool
     */
    public static function clearCache($userId = null)
    {
        if (!self::isEnabled()) {
            return false;
        }

        if ($userId !== null) {
            return Yii::$app->cache->delete(['user', 'rbac', $userId]);
        }

        // Clear all RBAC cache
        return Yii::$app->cache->flush();
    }
}
