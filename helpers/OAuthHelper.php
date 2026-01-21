<?php

namespace app\helpers;

use Yii;

/**
 * OAuth Helper
 *
 * Provides utility methods for OAuth configuration and management.
 * All methods respect the OAuth settings in params.php.
 */
class OAuthHelper
{
    /**
     * Check if OAuth feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return (Yii::$app->params['features']['oauth'] ?? false) &&
               (Yii::$app->params['oauth']['enabled'] ?? false);
    }

    /**
     * Get all enabled OAuth providers
     *
     * @return array Array of enabled provider names
     */
    public static function getEnabledProviders()
    {
        if (!self::isEnabled()) {
            return [];
        }

        $providers = Yii::$app->params['oauth']['providers'] ?? [];
        $enabled = [];

        foreach ($providers as $name => $config) {
            if ($config['enabled'] ?? false) {
                $enabled[] = $name;
            }
        }

        return $enabled;
    }

    /**
     * Get configuration for a specific provider
     *
     * @param string $provider Provider name (google, github, etc.)
     * @return array|null Provider configuration or null if not found/disabled
     */
    public static function getProviderConfig($provider)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $config = Yii::$app->params['oauth']['providers'][$provider] ?? null;

        if (!$config || !($config['enabled'] ?? false)) {
            return null;
        }

        return $config;
    }

    /**
     * Check if a specific provider is enabled
     *
     * @param string $provider Provider name
     * @return bool
     */
    public static function isProviderEnabled($provider)
    {
        $config = self::getProviderConfig($provider);
        return $config !== null;
    }

    /**
     * Build authClientCollection configuration dynamically from params.php
     *
     * @return array Configuration array for authClientCollection
     */
    public static function buildAuthClientConfig()
    {
        if (!self::isEnabled()) {
            return [];
        }

        $clients = [];
        $providers = Yii::$app->params['oauth']['providers'] ?? [];

        foreach ($providers as $name => $config) {
            if (!($config['enabled'] ?? false)) {
                continue;
            }

            // Skip if credentials are missing
            if (empty($config['clientId']) || empty($config['clientSecret'])) {
                Yii::warning("OAuth provider '{$name}' is enabled but missing credentials", __METHOD__);
                continue;
            }

            $clients[$name] = self::buildProviderClient($name, $config);
        }

        return $clients;
    }

    /**
     * Build client configuration for a specific provider
     *
     * @param string $name Provider name
     * @param array $config Provider configuration from params.php
     * @return array Client configuration
     */
    protected static function buildProviderClient($name, $config)
    {
        $classMap = [
            'google' => 'yii\authclient\clients\Google',
            'github' => 'yii\authclient\clients\GitHub',
            'facebook' => 'yii\authclient\clients\Facebook',
            'linkedin' => 'yii\authclient\clients\LinkedIn',
            'twitter' => 'yii\authclient\clients\Twitter',
        ];

        // For providers not in the classMap, try to use a generic OAuth2 client
        $clientClass = $classMap[$name] ?? null;

        if (!$clientClass) {
            // Use generic OAuth2 client for Discord and other custom providers
            $clientClass = 'yii\authclient\OAuth2';
        }

        $clientConfig = [
            'class' => $clientClass,
            'clientId' => $config['clientId'],
            'clientSecret' => $config['clientSecret'],
        ];

        // Add scopes if specified
        if (!empty($config['scopes'])) {
            $clientConfig['scope'] = implode(' ', $config['scopes']);
        }

        // Add custom endpoints for providers not in Yii2's built-in clients
        if ($name === 'discord') {
            $clientConfig['authUrl'] = 'https://discord.com/api/oauth2/authorize';
            $clientConfig['tokenUrl'] = 'https://discord.com/api/oauth2/token';
            $clientConfig['apiBaseUrl'] = 'https://discord.com/api/v10';
        }

        return $clientConfig;
    }

    /**
     * Get OAuth widget configuration
     *
     * @return array Widget configuration
     */
    public static function getWidgetConfig()
    {
        return Yii::$app->params['oauth']['widget'] ?? [
            'layout' => 'vertical',
            'showOnLogin' => true,
            'showOnRegister' => true,
            'dividerText' => 'OR',
            'buttonSize' => 'large',
            'buttonStyle' => 'branded',
        ];
    }

    /**
     * Check if account linking is enabled
     *
     * @return bool
     */
    public static function isAccountLinkingEnabled()
    {
        return self::isEnabled() &&
               (Yii::$app->params['oauth']['enableAccountLinking'] ?? true);
    }

    /**
     * Check if auto-registration is enabled for OAuth
     *
     * @return bool
     */
    public static function isAutoRegisterEnabled()
    {
        return self::isEnabled() &&
               (Yii::$app->params['oauth']['autoRegisterOnFirstLogin'] ?? true);
    }

    /**
     * Get username pattern for OAuth users
     *
     * @return string Username pattern
     */
    public static function getUsernamePattern()
    {
        return Yii::$app->params['oauth']['usernamePattern'] ?? '{provider}_{id}';
    }

    /**
     * Generate username from OAuth data
     *
     * @param string $provider Provider name
     * @param string $providerId User ID from provider
     * @param string|null $email User email (optional)
     * @return string Generated username
     */
    public static function generateUsername($provider, $providerId, $email = null)
    {
        $pattern = self::getUsernamePattern();

        $username = str_replace(
            ['{provider}', '{id}', '{email}'],
            [$provider, $providerId, $email ?? 'user'],
            $pattern
        );

        // Sanitize username (remove special characters)
        $username = preg_replace('/[^a-zA-Z0-9_]/', '_', $username);

        // Ensure uniqueness by checking database
        $baseUsername = $username;
        $counter = 1;

        while (\app\models\User::findByUsername($username)) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        return $username;
    }

    /**
     * Get provider display label
     *
     * @param string $provider Provider name
     * @return string Display label
     */
    public static function getProviderLabel($provider)
    {
        $config = self::getProviderConfig($provider);
        return $config['label'] ?? ucfirst($provider);
    }

    /**
     * Get provider icon (Font Awesome class)
     *
     * @param string $provider Provider name
     * @return string Icon class
     */
    public static function getProviderIcon($provider)
    {
        $config = self::getProviderConfig($provider);
        return $config['icon'] ?? 'fas fa-sign-in-alt';
    }

    /**
     * Get provider button color
     *
     * @param string $provider Provider name
     * @return string Hex color code
     */
    public static function getProviderColor($provider)
    {
        $config = self::getProviderConfig($provider);
        return $config['buttonColor'] ?? '#333';
    }

    /**
     * Get provider button text
     *
     * @param string $provider Provider name
     * @return string Button text
     */
    public static function getProviderButtonText($provider)
    {
        $config = self::getProviderConfig($provider);
        return $config['buttonText'] ?? 'Continue with ' . ucfirst($provider);
    }

    /**
     * Get authorization URL for a provider
     *
     * @param string $provider Provider name
     * @return string|null Authorization URL or null if provider is disabled
     */
    public static function getAuthUrl($provider)
    {
        if (!self::isProviderEnabled($provider)) {
            return null;
        }

        return Yii::$app->urlManager->createUrl(['auth/auth', 'authclient' => $provider]);
    }

    /**
     * Get all enabled providers with their configurations
     * Useful for rendering OAuth buttons in views
     *
     * @return array Array of providers with full configuration
     */
    public static function getProvidersForDisplay()
    {
        $enabledProviders = self::getEnabledProviders();
        $result = [];

        foreach ($enabledProviders as $provider) {
            $result[$provider] = [
                'name' => $provider,
                'label' => self::getProviderLabel($provider),
                'icon' => self::getProviderIcon($provider),
                'color' => self::getProviderColor($provider),
                'buttonText' => self::getProviderButtonText($provider),
                'authUrl' => self::getAuthUrl($provider),
            ];
        }

        return $result;
    }
}
