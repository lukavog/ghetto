<?php

namespace app\helpers;

use Yii;
use app\models\PricingPlan;

/**
 * PricingHelper
 *
 * Helper class for pricing tables functionality.
 *
 * Usage:
 *   // Check if feature is enabled
 *   if (PricingHelper::isEnabled()) { ... }
 *
 *   // Get pricing plans
 *   $plans = PricingHelper::getAll();
 *   $plan = PricingHelper::getBySlug('professional');
 *
 * Configuration (params.php):
 *   'pricing' => [
 *       'enabled' => true,
 *       'defaultCurrency' => 'EUR',
 *       'showBillingToggle' => true,
 *       'yearlyDiscount' => 20,
 *   ]
 */
class PricingHelper
{
    /**
     * Check if pricing feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['pricing'] ?? false;
        $configEnabled = Yii::$app->params['pricing']['enabled'] ?? true;

        return $featureEnabled && $configEnabled;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['pricing'] ?? [];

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
     * Get all active pricing plans
     *
     * @param int|null $limit
     * @return PricingPlan[]
     */
    public static function getAll($limit = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return PricingPlan::getAll($limit);
    }

    /**
     * Get pricing plan by slug
     *
     * @param string $slug
     * @return PricingPlan|null
     */
    public static function getBySlug($slug)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return PricingPlan::findActive()->andWhere(['slug' => $slug])->one();
    }

    /**
     * Get total count of active plans
     *
     * @return int
     */
    public static function getCount()
    {
        return PricingPlan::findActive()->count();
    }

    /**
     * Get default currency
     *
     * @return string
     */
    public static function getDefaultCurrency()
    {
        return self::getConfig('defaultCurrency', 'EUR');
    }

    /**
     * Check if billing toggle should be shown
     *
     * @return bool
     */
    public static function showBillingToggle()
    {
        return self::getConfig('showBillingToggle', false);
    }

    /**
     * Get yearly discount percentage
     *
     * @return int
     */
    public static function getYearlyDiscount()
    {
        return self::getConfig('yearlyDiscount', 20);
    }

    /**
     * Get currency symbol
     *
     * @param string $currency
     * @return string
     */
    public static function getCurrencySymbol($currency = null)
    {
        if ($currency === null) {
            $currency = self::getDefaultCurrency();
        }

        $symbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'CHF' => 'CHF',
            'PLN' => 'zł',
            'CZK' => 'Kč',
        ];

        return $symbols[$currency] ?? $currency;
    }

    /**
     * Get available currencies
     *
     * @return array
     */
    public static function getCurrencies()
    {
        return [
            'EUR' => 'Euro (€)',
            'USD' => 'US Dollar ($)',
            'GBP' => 'British Pound (£)',
            'CHF' => 'Swiss Franc (CHF)',
            'PLN' => 'Polish Złoty (zł)',
            'CZK' => 'Czech Koruna (Kč)',
        ];
    }

    /**
     * Get available layouts
     *
     * @return array
     */
    public static function getLayouts()
    {
        return [
            'cards' => T::t('Cards'),
            'table' => T::t('Comparison Table'),
            'minimal' => T::t('Minimal'),
        ];
    }
}
