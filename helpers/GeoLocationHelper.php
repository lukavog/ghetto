<?php

namespace app\helpers;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * GeoLocationHelper
 *
 * Provides IP-based geolocation functionality for language detection.
 * Uses ip-api.com as the default provider (free, no API key required).
 *
 * Features:
 * - Detect country from IP address
 * - Map countries to preferred languages
 * - Caching to minimize API calls
 * - Respects user's existing language preference (cookie/session)
 *
 * Configuration (config/params.php):
 * 'geolocation' => [
 *     'enabled' => true,
 *     'provider' => 'ip-api', // Currently only ip-api supported
 *     'cacheEnabled' => true,
 *     'cacheDuration' => 86400, // 24 hours
 *     'countryToLanguage' => [
 *         'SI' => 'sl', // Slovenia -> Slovenian
 *         'DE' => 'de', // Germany -> German
 *         'AT' => 'de', // Austria -> German
 *         // Add more mappings as needed
 *     ],
 *     'fallbackLanguage' => 'en',
 * ],
 *
 * Usage:
 * // Check if geolocation is enabled
 * if (GeoLocationHelper::isEnabled()) { ... }
 *
 * // Get country code from IP
 * $country = GeoLocationHelper::getCountryCode(); // e.g., 'SI', 'DE', 'US'
 *
 * // Get suggested language based on location
 * $language = GeoLocationHelper::getSuggestedLanguage(); // e.g., 'sl', 'de', 'en'
 *
 * // Get full location data
 * $location = GeoLocationHelper::getLocation();
 * // Returns: ['country' => 'SI', 'countryName' => 'Slovenia', 'city' => 'Ljubljana', ...]
 */
class GeoLocationHelper
{
    /**
     * @var array|null Cached location data for current request
     */
    private static $_locationCache = null;

    /**
     * Default country to language mappings
     * ISO 3166-1 alpha-2 country codes to ISO 639-1 language codes
     */
    const DEFAULT_COUNTRY_MAPPINGS = [
        // Slovenian
        'SI' => 'sl',

        // German
        'DE' => 'de',
        'AT' => 'de',
        'CH' => 'de', // Switzerland (German is one of official languages)
        'LI' => 'de', // Liechtenstein

        // Italian
        'IT' => 'it',
        'SM' => 'it', // San Marino
        'VA' => 'it', // Vatican

        // Croatian
        'HR' => 'hr',

        // Serbian
        'RS' => 'sr',

        // French
        'FR' => 'fr',
        'BE' => 'fr', // Belgium (French is one of official languages)
        'MC' => 'fr', // Monaco
        'LU' => 'fr', // Luxembourg

        // Spanish
        'ES' => 'es',
        'MX' => 'es',
        'AR' => 'es',
        'CO' => 'es',
        'CL' => 'es',
        'PE' => 'es',

        // Portuguese
        'PT' => 'pt',
        'BR' => 'pt',

        // Russian
        'RU' => 'ru',
        'BY' => 'ru', // Belarus
        'KZ' => 'ru', // Kazakhstan

        // Chinese
        'CN' => 'zh',
        'TW' => 'zh',
        'HK' => 'zh',

        // Japanese
        'JP' => 'ja',

        // Arabic
        'SA' => 'ar',
        'AE' => 'ar',
        'EG' => 'ar',

        // English (default for many countries)
        'US' => 'en',
        'GB' => 'en',
        'CA' => 'en',
        'AU' => 'en',
        'NZ' => 'en',
        'IE' => 'en',
    ];

    /**
     * Check if geolocation feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['geolocation'] ?? false;
    }

    /**
     * Get configuration value
     *
     * @param string $key Config key (supports dot notation)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key, $default = null)
    {
        $config = Yii::$app->params['geolocation'] ?? [];
        return ArrayHelper::getValue($config, $key, $default);
    }

    /**
     * Get the client's IP address
     *
     * @return string|null
     */
    public static function getClientIp()
    {
        $request = Yii::$app->request;

        // Check for proxy headers first
        $headers = [
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        ];

        foreach ($headers as $header) {
            $ip = $_SERVER[$header] ?? null;
            if ($ip) {
                // X-Forwarded-For can contain multiple IPs, take the first one
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                // Validate IP
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        // Fallback to request object
        return $request->getUserIP();
    }

    /**
     * Get location data from IP address
     *
     * @param string|null $ip IP address (null = current client IP)
     * @param bool $useCache Whether to use caching
     * @return array|null Location data or null on failure
     */
    public static function getLocation($ip = null, $useCache = true)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $ip = $ip ?? self::getClientIp();

        if (!$ip) {
            return null;
        }

        // Skip for localhost/private IPs
        if (self::isLocalIp($ip)) {
            return null;
        }

        // Check request cache first
        if (self::$_locationCache !== null && $useCache) {
            return self::$_locationCache;
        }

        // Check Yii cache
        $cacheEnabled = self::getConfig('cacheEnabled', true);
        $cacheKey = 'geolocation_' . md5($ip);

        if ($cacheEnabled && $useCache && Yii::$app->cache) {
            $cached = Yii::$app->cache->get($cacheKey);
            if ($cached !== false) {
                self::$_locationCache = $cached;
                return $cached;
            }
        }

        // Fetch from API
        $location = self::fetchLocationFromApi($ip);

        if ($location) {
            // Cache the result
            if ($cacheEnabled && Yii::$app->cache) {
                $cacheDuration = self::getConfig('cacheDuration', 86400); // 24 hours default
                Yii::$app->cache->set($cacheKey, $location, $cacheDuration);
            }
            self::$_locationCache = $location;
        }

        return $location;
    }

    /**
     * Get country code from IP
     *
     * @param string|null $ip IP address (null = current client IP)
     * @return string|null ISO 3166-1 alpha-2 country code (e.g., 'SI', 'DE', 'US')
     */
    public static function getCountryCode($ip = null)
    {
        $location = self::getLocation($ip);
        return $location['country'] ?? null;
    }

    /**
     * Get suggested language based on geolocation
     *
     * @param string|null $ip IP address (null = current client IP)
     * @return string Language code (e.g., 'sl', 'de', 'en')
     */
    public static function getSuggestedLanguage($ip = null)
    {
        $countryCode = self::getCountryCode($ip);

        if (!$countryCode) {
            return self::getConfig('fallbackLanguage', 'en');
        }

        return self::getLanguageForCountry($countryCode);
    }

    /**
     * Get language code for a country
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code
     * @return string Language code
     */
    public static function getLanguageForCountry($countryCode)
    {
        // Get custom mappings from config
        $customMappings = self::getConfig('countryToLanguage', []);

        // Merge with defaults (custom takes precedence)
        $mappings = array_merge(self::DEFAULT_COUNTRY_MAPPINGS, $customMappings);

        $countryCode = strtoupper($countryCode);

        if (isset($mappings[$countryCode])) {
            $langCode = $mappings[$countryCode];

            // Verify the language is enabled in the system
            if (class_exists('app\models\Language')) {
                if (\app\models\Language::isEnabled($langCode)) {
                    return $langCode;
                }
            }
        }

        return self::getConfig('fallbackLanguage', 'en');
    }

    /**
     * Fetch location data from ip-api.com
     *
     * @param string $ip IP address
     * @return array|null Location data
     */
    private static function fetchLocationFromApi($ip)
    {
        $provider = self::getConfig('provider', 'ip-api');

        switch ($provider) {
            case 'ip-api':
            default:
                return self::fetchFromIpApi($ip);
        }
    }

    /**
     * Fetch location from ip-api.com
     * Free tier: 45 requests per minute, no API key needed
     *
     * @param string $ip IP address
     * @return array|null
     */
    private static function fetchFromIpApi($ip)
    {
        $url = 'http://ip-api.com/json/' . urlencode($ip) . '?fields=status,message,country,countryCode,region,regionName,city,zip,lat,lon,timezone,isp';

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT => 'Yii2-App/1.0',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_errno($ch);
        curl_close($ch);

        if ($error || $httpCode !== 200) {
            Yii::warning("Geolocation API request failed for IP: {$ip}", __METHOD__);
            return null;
        }

        $data = json_decode($response, true);

        if (!$data || ($data['status'] ?? '') !== 'success') {
            Yii::warning("Geolocation API returned error for IP: {$ip} - " . ($data['message'] ?? 'Unknown error'), __METHOD__);
            return null;
        }

        return [
            'country' => $data['countryCode'] ?? null,
            'countryName' => $data['country'] ?? null,
            'region' => $data['region'] ?? null,
            'regionName' => $data['regionName'] ?? null,
            'city' => $data['city'] ?? null,
            'zip' => $data['zip'] ?? null,
            'latitude' => $data['lat'] ?? null,
            'longitude' => $data['lon'] ?? null,
            'timezone' => $data['timezone'] ?? null,
            'isp' => $data['isp'] ?? null,
        ];
    }

    /**
     * Check if IP is local/private
     *
     * @param string $ip
     * @return bool
     */
    private static function isLocalIp($ip)
    {
        // Filter validates that IP is NOT private/reserved
        // So if validation fails, it IS a local/private IP
        return !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    /**
     * Clear the location cache for current request
     */
    public static function clearCache()
    {
        self::$_locationCache = null;
    }

    /**
     * Check if user already has a language preference set
     * (cookie or session)
     *
     * @return bool
     */
    public static function hasExistingLanguagePreference()
    {
        // Check cookie
        $cookieName = self::getConfig('languageCookieName', 'language');
        if (isset(Yii::$app->request->cookies[$cookieName])) {
            return true;
        }

        // Check session
        if (Yii::$app->session && Yii::$app->session->has('language')) {
            return true;
        }

        // Check if language is in URL (handled by localeurls)
        // If the URL contains a language code, user has made a choice
        $currentLang = Yii::$app->language;
        $requestPath = Yii::$app->request->pathInfo ?? '';
        if (preg_match('/^[a-z]{2}(\/|$)/i', $requestPath)) {
            return true;
        }

        return false;
    }

    /**
     * Detect and set language based on geolocation
     * Only applies if user hasn't already chosen a language
     *
     * @return string|null The detected language code, or null if not applied
     */
    public static function detectAndSetLanguage()
    {
        if (!self::isEnabled()) {
            return null;
        }

        // Don't override if user already has a preference
        if (self::hasExistingLanguagePreference()) {
            return null;
        }

        $suggestedLang = self::getSuggestedLanguage();

        if ($suggestedLang) {
            // Set the language
            Yii::$app->language = $suggestedLang;

            // Store in session so we don't keep detecting
            if (Yii::$app->session) {
                Yii::$app->session->set('language', $suggestedLang);
                Yii::$app->session->set('language_detected_by_geo', true);
            }

            return $suggestedLang;
        }

        return null;
    }
}
