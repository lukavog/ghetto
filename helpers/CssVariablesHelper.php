<?php

namespace app\helpers;

use Yii;

/**
 * CssVariablesHelper parses CSS variable files and provides color values for use in PHP.
 *
 * This helper reads `web/css/variables.css` and extracts CSS custom properties,
 * making them available to PHP code (especially for email templates that require inline styles).
 *
 * Usage:
 * ```php
 * $primary = CssVariablesHelper::getColor('primary-500');  // Returns '#26a269'
 * $colors = CssVariablesHelper::getEmailColors();           // Returns all email-relevant colors
 * ```
 *
 * @package app\helpers
 */
class CssVariablesHelper
{
    /**
     * @var array|null Cached parsed variables
     */
    private static $variables = null;

    /**
     * @var string Cache key for variables
     */
    private const CACHE_KEY = 'css_variables_parsed';

    /**
     * @var int Cache duration in seconds (1 hour)
     */
    private const CACHE_DURATION = 3600;

    /**
     * Get a CSS variable value by name.
     *
     * @param string $name Variable name without '--' prefix (e.g., 'color-primary-500')
     * @param string|null $default Default value if not found
     * @return string|null The variable value or default
     */
    public static function get($name, $default = null)
    {
        $variables = self::getAll();
        return $variables[$name] ?? $default;
    }

    /**
     * Get a color variable by shorthand name.
     *
     * @param string $name Color name (e.g., 'primary-500', 'secondary-600', 'neutral-900')
     * @param string|null $default Default value if not found
     * @return string|null The color value or default
     */
    public static function getColor($name, $default = null)
    {
        return self::get('color-' . $name, $default);
    }

    /**
     * Get all colors needed for email templates.
     *
     * @return array Associative array of email colors
     */
    public static function getEmailColors()
    {
        return [
            // Primary brand colors
            'primary' => self::getColor('primary-500', '#26a269'),
            'primaryLight' => self::getColor('primary-400', '#49be84'),
            'primaryDark' => self::getColor('primary-600', '#188354'),

            // Secondary brand colors
            'secondary' => self::getColor('secondary-500', '#d946ef'),
            'secondaryLight' => self::getColor('secondary-400', '#e879f9'),
            'secondaryDark' => self::getColor('secondary-600', '#c026d3'),

            // Neutral colors
            'white' => self::getColor('neutral-0', '#ffffff'),
            'background' => self::getColor('neutral-50', '#fafafa'),
            'backgroundAlt' => self::getColor('neutral-100', '#f4f4f5'),
            'border' => self::getColor('neutral-200', '#e4e4e7'),
            'borderStrong' => self::getColor('neutral-300', '#d4d4d8'),
            'textMuted' => self::getColor('neutral-400', '#a1a1aa'),
            'textSecondary' => self::getColor('neutral-500', '#71717a'),
            'textTertiary' => self::getColor('neutral-600', '#52525b'),
            'text' => self::getColor('neutral-900', '#18181b'),
            'textDark' => self::getColor('neutral-950', '#09090b'),

            // Semantic colors
            'success' => self::getColor('success-500', '#22c55e'),
            'successLight' => self::getColor('success-100', '#dcfce7'),
            'error' => self::getColor('error-500', '#ef4444'),
            'errorLight' => self::getColor('error-100', '#fee2e2'),
            'warning' => self::getColor('warning-500', '#f59e0b'),
            'warningLight' => self::getColor('warning-100', '#fef3c7'),
            'info' => self::getColor('info-500', '#06b6d4'),
            'infoLight' => self::getColor('info-100', '#cffafe'),
        ];
    }

    /**
     * Get all parsed CSS variables.
     *
     * @return array Associative array of all variables
     */
    public static function getAll()
    {
        if (self::$variables !== null) {
            return self::$variables;
        }

        // Try cache first
        $cache = Yii::$app->cache ?? null;
        if ($cache) {
            $cached = $cache->get(self::CACHE_KEY);
            if ($cached !== false) {
                self::$variables = $cached;
                return self::$variables;
            }
        }

        // Parse the CSS file
        self::$variables = self::parseVariablesFile();

        // Cache the result
        if ($cache) {
            $cache->set(self::CACHE_KEY, self::$variables, self::CACHE_DURATION);
        }

        return self::$variables;
    }

    /**
     * Clear the cached variables.
     * Call this when variables.css is updated.
     */
    public static function clearCache()
    {
        self::$variables = null;
        $cache = Yii::$app->cache ?? null;
        if ($cache) {
            $cache->delete(self::CACHE_KEY);
        }
    }

    /**
     * Parse the variables.css file and extract all CSS custom properties.
     *
     * @return array Associative array of variable name => value
     */
    private static function parseVariablesFile()
    {
        $filePath = Yii::getAlias('@webroot/css/variables.css');

        if (!file_exists($filePath)) {
            Yii::warning("CSS variables file not found: {$filePath}", 'css-variables');
            return [];
        }

        $content = file_get_contents($filePath);
        $variables = [];

        // Match CSS custom property declarations: --name: value;
        // This regex captures both simple values and complex values (including var() references)
        preg_match_all('/--([a-zA-Z0-9_-]+)\s*:\s*([^;]+);/m', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $name = trim($match[1]);
            $value = trim($match[2]);
            $variables[$name] = $value;
        }

        // Resolve var() references to get actual values
        $variables = self::resolveVariableReferences($variables);

        return $variables;
    }

    /**
     * Resolve var() references in variable values.
     *
     * @param array $variables The parsed variables
     * @return array Variables with references resolved
     */
    private static function resolveVariableReferences(array $variables)
    {
        $maxIterations = 10; // Prevent infinite loops
        $iteration = 0;

        do {
            $hasUnresolved = false;
            $iteration++;

            foreach ($variables as $name => $value) {
                // Check if value contains var() reference
                if (preg_match_all('/var\(--([a-zA-Z0-9_-]+)(?:,\s*([^)]+))?\)/', $value, $refs, PREG_SET_ORDER)) {
                    foreach ($refs as $ref) {
                        $refName = $ref[1];
                        $fallback = isset($ref[2]) ? trim($ref[2]) : null;

                        if (isset($variables[$refName])) {
                            // Replace var() with the actual value
                            $replacement = $variables[$refName];
                            $value = str_replace($ref[0], $replacement, $value);
                            $hasUnresolved = true;
                        } elseif ($fallback !== null) {
                            // Use fallback value
                            $value = str_replace($ref[0], $fallback, $value);
                        }
                    }
                    $variables[$name] = $value;
                }
            }
        } while ($hasUnresolved && $iteration < $maxIterations);

        return $variables;
    }

    /**
     * Get the font family for emails.
     * Returns a web-safe fallback version suitable for email clients.
     *
     * @return string Font family CSS value
     */
    public static function getEmailFontFamily()
    {
        // Email clients have limited font support, so we use web-safe fonts
        // with the primary font as a hint for clients that support web fonts
        $bodyFont = self::get('font-family-body', 'Montserrat');

        // Extract the primary font name
        if (preg_match("/^'([^']+)'|^([^,]+)/", $bodyFont, $match)) {
            $primaryFont = $match[1] ?: $match[2];
            return "'{$primaryFont}', Arial, 'Helvetica Neue', Helvetica, sans-serif";
        }

        return "Arial, 'Helvetica Neue', Helvetica, sans-serif";
    }

    /**
     * Adjust color brightness.
     *
     * @param string $hex Hex color code (with or without #)
     * @param int $percent Percentage to adjust (-100 to 100)
     * @return string Adjusted hex color with # prefix
     */
    public static function adjustBrightness($hex, $percent)
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $r = max(0, min(255, $r + ($r * $percent / 100)));
        $g = max(0, min(255, $g + ($g * $percent / 100)));
        $b = max(0, min(255, $b + ($b * $percent / 100)));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
}
