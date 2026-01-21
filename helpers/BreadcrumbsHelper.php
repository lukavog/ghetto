<?php

namespace app\helpers;

use Yii;
use yii\helpers\Url;

/**
 * BreadcrumbsHelper
 *
 * Helper for breadcrumbs-related operations
 *
 * Features:
 * - Check if breadcrumbs feature is enabled
 * - Get breadcrumbs configuration
 * - Build home link configuration
 *
 * Usage:
 * // Check if breadcrumbs is enabled
 * if (BreadcrumbsHelper::isEnabled()) { ... }
 *
 * // Get configuration
 * $config = BreadcrumbsHelper::getConfig();
 *
 * // Get widget options
 * $options = BreadcrumbsHelper::getWidgetOptions();
 */
class BreadcrumbsHelper
{
    /**
     * Check if breadcrumbs feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['breadcrumbs'] ?? false;
        $breadcrumbsEnabled = Yii::$app->params['breadcrumbs']['enabled'] ?? false;

        return $featuresEnabled && $breadcrumbsEnabled;
    }

    /**
     * Get breadcrumbs configuration value
     *
     * @param string $key Configuration key (supports dot notation)
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['breadcrumbs'] ?? [];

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
     * Get home link configuration for Breadcrumbs widget
     *
     * @return array|bool Home link config or false if disabled
     */
    public static function getHomeLink()
    {
        $homeLink = self::getConfig('homeLink', true);

        // If explicitly false, no home link
        if ($homeLink === false) {
            return false;
        }

        // If array, use as custom home link
        if (is_array($homeLink)) {
            return $homeLink;
        }

        // Default home link
        return [
            'label' => self::getConfig('homeLabel', 'Home'),
            'url' => Url::to(['/site/index']),
        ];
    }

    /**
     * Get widget options for Breadcrumbs widget
     *
     * @param array $links Breadcrumb links from view
     * @return array Widget configuration
     */
    public static function getWidgetOptions(array $links = [])
    {
        $options = [
            'links' => $links,
            'homeLink' => self::getHomeLink(),
            'encodeLabels' => self::getConfig('encodeLabels', true),
        ];

        // Add nav options if configured
        $navOptions = self::getConfig('navOptions');
        if (!empty($navOptions)) {
            $options['navOptions'] = $navOptions;
        }

        // Add breadcrumb list options if configured
        $listOptions = self::getConfig('options');
        if (!empty($listOptions)) {
            $options['options'] = $listOptions;
        }

        // Add custom templates if configured
        $itemTemplate = self::getConfig('itemTemplate');
        if ($itemTemplate !== null) {
            $options['itemTemplate'] = $itemTemplate;
        }

        $activeItemTemplate = self::getConfig('activeItemTemplate');
        if ($activeItemTemplate !== null) {
            $options['activeItemTemplate'] = $activeItemTemplate;
        }

        return $options;
    }
}
