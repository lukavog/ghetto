<?php

namespace app\components;

use app\helpers\LanguageHelper;
use app\helpers\GeoLocationHelper;
use yii\base\BootstrapInterface;

/**
 * Language Bootstrap Component
 *
 * Handles language initialization with the following priority:
 * 1. URL path language (/en/, /sl/) - handled by codemix/yii2-localeurls
 * 2. Cookie/Session language preference
 * 3. Geolocation-based detection (if enabled)
 * 4. Browser Accept-Language header - handled by localeurls
 * 5. Default language from database
 *
 * The localeurls package handles:
 * - Language detection from URL path (/en/, /sl/)
 * - Cookie-based language persistence
 * - Browser Accept-Language header fallback
 * - Automatic Yii::$app->language setting
 *
 * This component adds:
 * - Geolocation-based language detection (on first visit)
 * - Source language configuration
 */
class LanguageBootstrap implements BootstrapInterface
{
    /**
     * @inheritdoc
     */
    public function bootstrap($app)
    {
        // Only initialize if translations feature is enabled
        if (!LanguageHelper::isEnabled()) {
            return;
        }

        // Set application source language (for T helper)
        // This is the language that will be used as source for translations
        if (!isset($app->sourceLanguage)) {
            // Use configured language as fallback (defaults to 'en' in config/web.php)
            $app->sourceLanguage = $app->language ?? 'en';
        }

        // Try geolocation-based language detection for first-time visitors
        // This only applies if:
        // - Geolocation feature is enabled
        // - User hasn't already chosen a language (no cookie/session/URL)
        // - We can detect their location
        $this->tryGeolocationDetection($app);

        // Log language initialization in debug mode
        if (YII_DEBUG) {
            \Yii::info('Language initialized: ' . $app->language, __METHOD__);
        }
    }

    /**
     * Try to detect and set language based on geolocation
     *
     * @param \yii\base\Application $app
     */
    protected function tryGeolocationDetection($app)
    {
        // Check if geolocation is enabled
        if (!GeoLocationHelper::isEnabled()) {
            return;
        }

        // Skip for console applications
        if ($app instanceof \yii\console\Application) {
            return;
        }

        // Skip for bots/crawlers
        if ($this->isBot($app)) {
            return;
        }

        // Check route restrictions
        if (!$this->shouldDetectOnCurrentRoute($app)) {
            return;
        }

        // Try to detect and set language
        $detectedLang = GeoLocationHelper::detectAndSetLanguage();

        if ($detectedLang && YII_DEBUG) {
            \Yii::info('Language detected from geolocation: ' . $detectedLang, __METHOD__);
        }
    }

    /**
     * Check if current request is from a bot/crawler
     *
     * @param \yii\base\Application $app
     * @return bool
     */
    protected function isBot($app)
    {
        $userAgent = strtolower($app->request->getUserAgent() ?? '');

        if (empty($userAgent)) {
            return false;
        }

        $skipAgents = GeoLocationHelper::getConfig('skipUserAgents', []);

        foreach ($skipAgents as $bot) {
            if (strpos($userAgent, strtolower($bot)) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if geolocation should run on current route
     *
     * @param \yii\base\Application $app
     * @return bool
     */
    protected function shouldDetectOnCurrentRoute($app)
    {
        $detectOnRoutes = GeoLocationHelper::getConfig('detectOnRoutes', []);

        // Empty array means detect on all routes
        if (empty($detectOnRoutes)) {
            return true;
        }

        // Get current route
        try {
            $route = $app->requestedRoute;
            if (empty($route)) {
                // Parse from URL if not yet resolved
                $request = $app->request;
                $route = $request->resolve()[0] ?? '';
            }
        } catch (\Exception $e) {
            return true; // Allow detection if we can't determine route
        }

        return in_array($route, $detectOnRoutes);
    }
}
