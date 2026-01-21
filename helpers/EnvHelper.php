<?php

namespace app\helpers;

/**
 * EnvHelper - Environment variable access helper
 *
 * Provides standardized access to environment variables with consistent behavior.
 * Prefers $_ENV (populated by phpdotenv) with getenv() fallback.
 *
 * Usage:
 *   EnvHelper::get('DB_NAME', 'yii2-template');
 *   EnvHelper::get('OPENAI_API_KEY');
 *   EnvHelper::getBool('YII_DEBUG', false);
 *   EnvHelper::getInt('SMTP_PORT', 587);
 *   EnvHelper::require('COOKIE_VALIDATION_KEY');
 */
class EnvHelper
{
    /**
     * Get environment variable value
     *
     * @param string $key Environment variable name
     * @param mixed $default Default value if not set
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        // Prefer $_ENV (populated by phpdotenv)
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }

        // Fallback to getenv() for system environment variables
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }

        return $default;
    }

    /**
     * Get required environment variable (throws exception if missing)
     *
     * @param string $key Environment variable name
     * @return string
     * @throws \RuntimeException If variable is not set
     */
    public static function require($key)
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            throw new \RuntimeException(
                "Required environment variable '{$key}' is not set. " .
                "Please add it to your .env file."
            );
        }

        return $value;
    }

    /**
     * Get environment variable as boolean
     *
     * @param string $key Environment variable name
     * @param bool $default Default value if not set
     * @return bool
     */
    public static function getBool($key, $default = false)
    {
        $value = self::get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Get environment variable as integer
     *
     * @param string $key Environment variable name
     * @param int $default Default value if not set
     * @return int
     */
    public static function getInt($key, $default = 0)
    {
        $value = self::get($key);

        if ($value === null) {
            return $default;
        }

        return (int) $value;
    }

    /**
     * Check if environment variable is set and non-empty
     *
     * @param string $key Environment variable name
     * @return bool
     */
    public static function has($key)
    {
        $value = self::get($key);
        return $value !== null && $value !== '';
    }

    /**
     * Check if running in development environment
     *
     * @return bool
     */
    public static function isDev()
    {
        return self::get('YII_ENV', 'prod') === 'dev';
    }

    /**
     * Check if running in production environment
     *
     * @return bool
     */
    public static function isProd()
    {
        return self::get('YII_ENV', 'prod') === 'prod';
    }

    /**
     * Check if debug mode is enabled
     *
     * @return bool
     */
    public static function isDebug()
    {
        return self::getBool('YII_DEBUG', false);
    }
}
