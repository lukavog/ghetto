<?php

namespace app\behaviors;

use Yii;
use yii\base\ActionFilter;
use yii\web\ForbiddenHttpException;
use app\helpers\AdminHelper;
use app\helpers\T;

/**
 * FeatureAccessBehavior
 *
 * Blocks access to controller actions if the required feature is disabled.
 * Uses the featureRoutes mapping from admin config to determine which feature
 * is required for each route.
 *
 * Usage in controller:
 *
 * ```php
 * public function behaviors()
 * {
 *     return [
 *         'featureAccess' => [
 *             'class' => \app\behaviors\FeatureAccessBehavior::class,
 *             // Optional: override the feature requirement
 *             // 'feature' => 'shop',
 *         ],
 *         // ... other behaviors
 *     ];
 * }
 * ```
 *
 * Configuration in params/admin.php:
 *
 * ```php
 * 'featureRoutes' => [
 *     'admin/crm' => 'crm',           // All /admin/crm/* routes require 'crm' feature
 *     'admin/shop' => 'shop',         // All /admin/shop/* routes require 'shop' feature
 * ],
 * ```
 */
class FeatureAccessBehavior extends ActionFilter
{
    /**
     * @var string|null Feature key to check. If null, auto-detect from route.
     */
    public $feature = null;

    /**
     * @var string Message to show when feature is disabled.
     * Use {feature} placeholder for the feature name.
     */
    public $message = 'This feature is currently disabled. Please enable it in the system configuration.';

    /**
     * @var bool Whether to throw exception or redirect to admin dashboard
     */
    public $throwException = true;

    /**
     * @var string Route to redirect to if throwException is false
     */
    public $redirectRoute = '/admin/index';

    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        // Get the required feature for this route
        $feature = $this->feature ?? $this->detectFeatureFromRoute();

        // No feature requirement = allow access
        if ($feature === null) {
            return parent::beforeAction($action);
        }

        // Check if feature is enabled
        if (!AdminHelper::isFeatureEnabled($feature)) {
            $this->handleDisabledFeature($feature);
        }

        return parent::beforeAction($action);
    }

    /**
     * Detect required feature from current route using featureRoutes config
     *
     * @return string|null Feature key or null if no mapping found
     */
    protected function detectFeatureFromRoute()
    {
        $route = Yii::$app->requestedRoute;

        // Handle empty route (shouldn't happen in admin)
        if (empty($route)) {
            return null;
        }

        // Get feature routes mapping from config
        $featureRoutes = AdminHelper::getConfig('featureRoutes', []);

        // Check for exact match first
        if (isset($featureRoutes[$route])) {
            return $featureRoutes[$route];
        }

        // Check for prefix match (e.g., 'admin/crm' matches 'admin/crm/deals/index')
        foreach ($featureRoutes as $prefix => $feature) {
            if (strpos($route, $prefix) === 0) {
                return $feature;
            }
        }

        // Also check controller ID (e.g., 'admin/crm/deals' for DealsController in admin/crm/)
        $controllerId = Yii::$app->controller->uniqueId;
        foreach ($featureRoutes as $prefix => $feature) {
            if (strpos($controllerId, str_replace('/', '-', $prefix)) === 0 ||
                strpos($controllerId, $prefix) === 0) {
                return $feature;
            }
        }

        return null;
    }

    /**
     * Handle disabled feature - render admin error page
     *
     * @param string $feature The disabled feature key
     */
    protected function handleDisabledFeature($feature)
    {
        // Get human-readable feature name
        $featureName = $this->getFeatureDisplayName($feature);

        // Build message
        $message = strtr($this->message, ['{feature}' => $featureName]);

        // Set response status code
        Yii::$app->response->statusCode = 403;

        // Render admin error page with admin layout
        $controller = $this->owner;
        $controller->layout = 'admin';

        // Create exception for debug info
        $exception = new ForbiddenHttpException(T::t($message));

        // Render and send response
        Yii::$app->response->data = $controller->render('@app/views/admin/error', [
            'name' => T::t('Feature Disabled'),
            'message' => T::t($message),
            'code' => 403,
            'feature' => $feature,
            'exception' => $exception,
        ]);

        Yii::$app->end();
    }

    /**
     * Get human-readable display name for a feature
     *
     * @param string $feature Feature key
     * @return string Display name
     */
    protected function getFeatureDisplayName($feature)
    {
        // Map feature keys to display names
        $names = [
            'content' => 'Content Management',
            'events' => 'Event Management',
            'rbac' => 'Roles & Permissions',
            'translations' => 'Multi-Language Support',
            'newsletter' => 'Newsletter',
            'fileUpload' => 'File Upload',
            'notifications' => 'Notifications',
            'chatbot' => 'ChatBot',
            'testimonials' => 'Testimonials',
            'pricing' => 'Pricing Tables',
            'organizations' => 'Organizations',
            'payments' => 'Payment Processing',
            'shop' => 'E-Commerce Shop',
            'invoicing' => 'Invoicing & Subscriptions',
            'booking' => 'Booking/Appointments',
            'crm' => 'CRM',
            'community' => 'Community',
            'affiliates' => 'Affiliate Program',
            'themeSwitching' => 'Theme Switching',
            'backgroundAnimations' => 'Background Animations',
            'seo' => 'SEO',
            'breadcrumbs' => 'Breadcrumbs',
            'admin' => 'Admin Panel',
            'maintenance' => 'Maintenance Mode',
            'flashMessages' => 'Flash Messages',
            'loginSecurity' => 'Login Security',
            'cookieConsent' => 'Cookie Consent',
            'oauth' => 'OAuth Social Login',
            'variables' => 'Custom Variables',
            'pixels' => 'Marketing Pixels',
        ];

        return $names[$feature] ?? ucfirst(str_replace(['_', '-'], ' ', $feature));
    }
}
