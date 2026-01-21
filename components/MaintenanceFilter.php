<?php

namespace app\components;

use Yii;
use yii\base\Behavior;
use yii\web\Application;
use app\helpers\ConfigHelper;
use app\helpers\MaintenanceHelper;

/**
 * MaintenanceFilter
 *
 * Application-level behavior that enforces maintenance mode.
 * Blocks all traffic except for users with bypass roles.
 *
 * Usage in config/web.php:
 * ```php
 * 'as maintenance' => [
 *     'class' => MaintenanceFilter::class,
 * ],
 * ```
 *
 * Configuration in params.php:
 * ```php
 * 'maintenance' => [
 *     'enabled' => true,
 *     'bypassRoles' => ['superadmin', 'admin'],
 *     'allowedRoutes' => ['site/login', 'auth/*'],
 * ],
 * ```
 */
class MaintenanceFilter extends Behavior
{
    /**
     * @var array Routes that are always accessible during maintenance
     * These are system routes that must work for maintenance to function
     */
    public $systemRoutes = [
        'site/maintenance',
        'site/error',
        'debug/*',
        'gii/*',
    ];

    /**
     * {@inheritdoc}
     */
    public function events()
    {
        return [
            Application::EVENT_BEFORE_ACTION => 'beforeAction',
        ];
    }

    /**
     * Before action event - check maintenance mode
     *
     * @param \yii\base\ActionEvent $event
     * @return bool
     */
    public function beforeAction($event)
    {
        // Only apply to web applications
        if (!Yii::$app instanceof \yii\web\Application) {
            return true;
        }

        // Skip if maintenance feature is disabled
        if (!MaintenanceHelper::isEnabled()) {
            return true;
        }

        // Skip if maintenance mode is off
        if (!ConfigHelper::isMaintenanceMode()) {
            return true;
        }

        // Get current route
        $route = $event->action->uniqueId;

        // Always allow system routes
        if ($this->isSystemRoute($route)) {
            return true;
        }

        // Allow configured routes (like site/login, auth/*)
        if ($this->isAllowedRoute($route)) {
            return true;
        }

        // Check if user can bypass maintenance mode
        if ($this->canBypass()) {
            return true;
        }

        // Redirect to maintenance page
        Yii::$app->response->redirect(['site/maintenance']);
        $event->handled = true;
        return false;
    }

    /**
     * Check if route is a system route (always allowed)
     *
     * @param string $route
     * @return bool
     */
    protected function isSystemRoute($route)
    {
        return $this->matchRoute($route, $this->systemRoutes);
    }

    /**
     * Check if route is in configured allowed list
     *
     * @param string $route
     * @return bool
     */
    protected function isAllowedRoute($route)
    {
        $configuredRoutes = MaintenanceHelper::getAllowedRoutes();
        return $this->matchRoute($route, $configuredRoutes);
    }

    /**
     * Match route against pattern list
     *
     * @param string $route
     * @param array $patterns
     * @return bool
     */
    protected function matchRoute($route, $patterns)
    {
        foreach ($patterns as $pattern) {
            // Exact match
            if ($route === $pattern) {
                return true;
            }

            // Wildcard match (e.g., 'debug/*' matches 'debug/default/index')
            if (strpos($pattern, '*') !== false) {
                $regex = '/^' . str_replace(['/', '*'], ['\/', '.*'], $pattern) . '$/';
                if (preg_match($regex, $route)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if current user can bypass maintenance mode
     *
     * @return bool
     */
    protected function canBypass()
    {
        return MaintenanceHelper::canBypass();
    }
}
