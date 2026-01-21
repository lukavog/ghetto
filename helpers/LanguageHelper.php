<?php

namespace app\helpers;

use Yii;
use app\models\Language;
use yii\helpers\Url;
use yii\helpers\ArrayHelper;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * LanguageHelper
 *
 * Helper for language-related operations
 *
 * Features:
 * - Get enabled languages
 * - Switch language
 * - Generate language URLs
 * - Widget configuration
 *
 * Usage:
 * // Check if translations are enabled
 * if (LanguageHelper::isEnabled()) { ... }
 *
 * // Get all enabled languages
 * $languages = LanguageHelper::getLanguages();
 *
 * // Get current language
 * $current = LanguageHelper::getCurrentLanguage();
 *
 * // Switch language
 * LanguageHelper::switchLanguage('sl');
 *
 * // Get language switch URL
 * $url = LanguageHelper::getLanguageUrl('de');
 */
class LanguageHelper
{
    /**
     * @var array Cache for languages
     */
    private static $_languages = null;

    /**
     * @var int Counter for generating unique widget IDs
     */
    private static $_widgetCounter = 0;

    /**
     * Check if translations feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['translations'] ?? false;
    }

    /**
     * Get all enabled languages
     *
     * @param bool $refresh Force refresh from database
     * @return Language[]
     */
    public static function getLanguages($refresh = false)
    {
        if (self::$_languages === null || $refresh) {
            self::$_languages = Language::getEnabled();
        }
        return self::$_languages;
    }

    /**
     * Get enabled languages as array [code => name]
     *
     * @return array
     */
    public static function getLanguageList()
    {
        return Language::getEnabledList();
    }

    /**
     * Get enabled language codes
     *
     * @return array
     */
    public static function getLanguageCodes()
    {
        return Language::getEnabledCodes();
    }

    /**
     * Get current application language
     *
     * @return string
     */
    public static function getCurrentLanguage()
    {
        return Yii::$app->language ?? Language::getDefaultCode();
    }

    /**
     * Get default language code
     *
     * @return string
     */
    public static function getDefaultLanguage()
    {
        return Language::getDefaultCode();
    }

    /**
     * Switch application language programmatically
     *
     * Note: When using codemix/yii2-localeurls, language switching via URLs
     * is handled automatically. Use getLanguageUrl() to generate language
     * switch links. This method is for programmatic language changes.
     *
     * @param string $langCode Language code to switch to
     * @return bool Success
     */
    public static function switchLanguage($langCode)
    {
        // Validate language code
        if (!Language::isEnabled($langCode)) {
            return false;
        }

        // Set application language
        Yii::$app->language = $langCode;

        // Store in session for persistence
        if (Yii::$app->session) {
            Yii::$app->session->set('language', $langCode);
        }

        // Store in cookie for longer persistence (optional)
        if (self::getConfig('persistInCookie', true)) {
            $cookieDuration = self::getConfig('cookieDuration', 30 * 24 * 3600); // 30 days default
            Yii::$app->response->cookies->add(new \yii\web\Cookie([
                'name' => 'language',
                'value' => $langCode,
                'expire' => time() + $cookieDuration,
            ]));
        }

        // Log language switch
        if (!Yii::$app->user->isGuest) {
            $language = Language::findByCode($langCode);
            ActivityLogHelper::log(
                'language_switched',
                'user',
                Yii::$app->user->id,
                [
                    'language_code' => $langCode,
                    'language_name' => $language ? $language->native_name : $langCode,
                ]
            );

            if ($language) {
                FlashHelper::success(T::t('Language changed to {language}.', [
                    'language' => $language->native_name
                ]));
            }
        }

        return true;
    }

    /**
     * Get URL for switching to a specific language
     * Preserves current route and parameters
     *
     * Uses codemix/yii2-localeurls for language-prefixed URLs
     *
     * @param string $langCode Target language code
     * @param array $additionalParams Additional URL parameters
     * @return string
     */
    public static function getLanguageUrl($langCode, $additionalParams = [])
    {
        // Get current route
        $route = '/' . Yii::$app->controller->getRoute();

        // Get current GET parameters
        $params = Yii::$app->request->getQueryParams();

        // Merge with additional params
        $params = array_merge($params, $additionalParams);

        // Build URL array with route as first element
        $params[0] = $route;

        // Use localeurls' language parameter to generate URL with language prefix
        // This creates URLs like /sl/site/about, /en/site/contact
        $params['language'] = $langCode;

        return Url::to($params);
    }

    /**
     * Get language by code
     *
     * @param string $code Language code
     * @return Language|null
     */
    public static function getLanguage($code)
    {
        return Language::findByCode($code);
    }

    /**
     * Get language name by code
     *
     * @param string $code Language code
     * @param bool $translated Use T helper for translation
     * @return string|null
     */
    public static function getLanguageName($code, $translated = true)
    {
        $language = self::getLanguage($code);
        if (!$language) {
            return null;
        }

        if ($translated && class_exists('app\helpers\T')) {
            return T::t($language->name);
        }

        return $language->name;
    }

    /**
     * Get widget configuration value
     *
     * @param string $key Config key (supports dot notation)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getWidgetConfig($key, $default = null)
    {
        $config = Yii::$app->params['translations']['widget'] ?? [];
        return ArrayHelper::getValue($config, $key, $default);
    }

    /**
     * Get translation configuration value
     *
     * @param string $key Config key (supports dot notation)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key, $default = null)
    {
        $config = Yii::$app->params['translations'] ?? [];
        return ArrayHelper::getValue($config, $key, $default);
    }

    /**
     * Generate unique widget ID
     *
     * @return string
     */
    public static function generateWidgetId()
    {
        self::$_widgetCounter++;
        return 'language-widget-' . self::$_widgetCounter;
    }

    /**
     * Initialize language from request
     *
     * Note: When using codemix/yii2-localeurls, language detection is handled
     * automatically by the UrlManager. This method is kept for backward
     * compatibility and for cases when translations feature is disabled.
     *
     * Priority (with localeurls): URL path (/en/, /sl/) > Cookie > Accept-Language > Default
     * Priority (without localeurls): URL param > Session > Cookie > Default
     *
     * @return string The language code that was set
     */
    public static function initLanguage()
    {
        // With localeurls, Yii::$app->language is already set by the UrlManager
        // Just return the current language
        $langCode = Yii::$app->language;

        // Validate that it's an enabled language
        if (!Language::isEnabled($langCode)) {
            $langCode = self::getDefaultLanguage();
            Yii::$app->language = $langCode;
        }

        return $langCode;
    }

    /**
     * Get flag emoji for language code
     * Simple mapping of common language codes to flag emojis
     *
     * @param string $code Language code
     * @return string Flag emoji or code
     */
    public static function getFlag($code)
    {
        $flags = [
            'en' => '🇬🇧',
            'sl' => '🇸🇮',
            'de' => '🇩🇪',
            'it' => '🇮🇹',
            'fr' => '🇫🇷',
            'es' => '🇪🇸',
            'hr' => '🇭🇷',
            'sr' => '🇷🇸',
            'pt' => '🇵🇹',
            'ru' => '🇷🇺',
            'zh' => '🇨🇳',
            'ja' => '🇯🇵',
            'ar' => '🇸🇦',
        ];

        return $flags[$code] ?? strtoupper($code);
    }

    /**
     * Clear language cache
     */
    public static function clearCache()
    {
        self::$_languages = null;
    }
}
