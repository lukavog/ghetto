<?php

namespace app\helpers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use app\helpers\ConfigHelper;
use app\helpers\LanguageHelper;
use app\helpers\ThemeHelper;
use app\helpers\NotificationHelper;

/**
 * HeaderHelper
 *
 * Helper for header-related operations
 *
 * Features:
 * - Get header configuration
 * - Build menu items with role-based filtering
 * - Widget integration
 * - UI effects configuration
 *
 * Usage:
 * // Check if header is enabled
 * if (HeaderHelper::isEnabled()) { ... }
 *
 * // Get configuration
 * $branding = HeaderHelper::getBrandingConfig();
 *
 * // Get filtered menu items
 * $menuItems = HeaderHelper::getMenuItems();
 */
class HeaderHelper
{
    /**
     * @var int Counter for generating unique widget IDs
     */
    private static $_widgetCounter = 0;

    /**
     * Check if header feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['header'] ?? false;
        $headerEnabled = Yii::$app->params['header']['enabled'] ?? false;

        return $featuresEnabled && $headerEnabled;
    }

    /**
     * Get header configuration value
     *
     * @param string $key Configuration key (supports dot notation: 'branding.logo')
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['header'] ?? [];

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
     * Get branding configuration
     *
     * Database values take priority over params.php for specific keys.
     *
     * @param string|null $key Specific branding key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getBrandingConfig($key = null, $default = null)
    {
        // Database-first values for specific keys
        $dbOverrides = [
            'siteName' => ConfigHelper::getSiteName(),
            'tagline' => ConfigHelper::getSiteTagline(),
            'logo' => ConfigHelper::getSiteLogo(),
            'logoAlt' => ConfigHelper::getSiteLogoAlt(),
        ];

        $branding = self::getConfig('branding', []);

        if ($key === null) {
            // Merge DB values over params.php config (filter empty DB values)
            return array_merge($branding, array_filter($dbOverrides, function ($value) {
                return $value !== '' && $value !== null;
            }));
        }

        // Check if we have a non-empty DB value first
        if (isset($dbOverrides[$key]) && $dbOverrides[$key] !== '' && $dbOverrides[$key] !== null) {
            return $dbOverrides[$key];
        }

        // Fall back to params.php, then default
        return $branding[$key] ?? $default;
    }

    /**
     * Get UI effects configuration
     *
     * @param string|null $key Specific UI key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getUIConfig($key = null, $default = null)
    {
        $ui = self::getConfig('ui', []);

        if ($key === null) {
            return $ui;
        }

        return $ui[$key] ?? $default;
    }

    /**
     * Get glassmorphism configuration
     *
     * Supports both legacy boolean format and new object format:
     * Legacy: 'glassmorphism' => true
     * New:    'glassmorphism' => ['enabled' => true, 'opacity' => 80, 'blur' => 10, ...]
     *
     * @param string|null $key Specific glassmorphism key (enabled, opacity, blur, etc.)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getGlassmorphismConfig($key = null, $default = null)
    {
        $glassmorphism = self::getUIConfig('glassmorphism', []);

        // Legacy support: convert boolean to array format
        if (is_bool($glassmorphism)) {
            $glassmorphism = ['enabled' => $glassmorphism];
        }

        if ($key === null) {
            return $glassmorphism;
        }

        return $glassmorphism[$key] ?? $default;
    }

    /**
     * Check if glassmorphism effect is enabled
     *
     * @return bool
     */
    public static function isGlassmorphismEnabled()
    {
        $config = self::getGlassmorphismConfig();
        return $config['enabled'] ?? false;
    }

    /**
     * Get inline styles for glassmorphism (dynamic values from params)
     *
     * These CSS custom properties are used by the glassmorphism CSS:
     * --glassmorphism-opacity: Background opacity (0.0-1.0)
     * --glassmorphism-blur: Blur intensity in pixels
     * --glassmorphism-border-opacity: Border opacity (0.0-1.0)
     *
     * @return string CSS inline style string
     */
    public static function getGlassmorphismStyles()
    {
        if (!self::isGlassmorphismEnabled()) {
            return '';
        }

        $config = self::getGlassmorphismConfig();
        $styles = [];

        // Opacity (0-100 in config, convert to 0.0-1.0 for CSS)
        $opacity = $config['opacity'] ?? 80;
        $styles[] = '--glassmorphism-opacity: ' . ($opacity / 100);

        // Blur intensity in pixels
        $blur = $config['blur'] ?? 10;
        $styles[] = '--glassmorphism-blur: ' . $blur . 'px';

        // Border opacity (0-100 in config, convert to 0.0-1.0 for CSS)
        $borderOpacity = $config['borderOpacity'] ?? 20;
        $styles[] = '--glassmorphism-border-opacity: ' . ($borderOpacity / 100);

        return implode('; ', $styles);
    }

    /**
     * Get gradient configuration
     *
     * @param string|null $key Specific gradient key (layers, overlay, animation, textColor)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getGradientConfig($key = null, $default = null)
    {
        $gradient = self::getUIConfig('gradient', []);

        if ($key === null) {
            return $gradient;
        }

        return $gradient[$key] ?? $default;
    }

    /**
     * Check if gradient background is enabled
     *
     * @return bool
     */
    public static function isGradientBackgroundEnabled()
    {
        return self::getUIConfig('background', 'default') === 'gradient';
    }

    /**
     * Build a single gradient layer CSS string
     *
     * @param array $layer Gradient layer configuration
     * @return string CSS gradient function
     */
    protected static function buildGradientLayer($layer)
    {
        $type = $layer['type'] ?? 'linear';
        $colors = $layer['colors'] ?? [];

        if (empty($colors)) {
            return '';
        }

        // Build color stops
        $colorStops = [];
        foreach ($colors as $stop) {
            $color = $stop['color'] ?? 'transparent';
            $position = isset($stop['position']) ? ' ' . $stop['position'] : '';
            $colorStops[] = $color . $position;
        }
        $colorString = implode(', ', $colorStops);

        switch ($type) {
            case 'radial':
                $shape = $layer['radialShape'] ?? 'ellipse';
                $size = $layer['radialSize'] ?? 'farthest-corner';
                $position = $layer['radialPosition'] ?? 'center';
                return "radial-gradient({$shape} {$size} at {$position}, {$colorString})";

            case 'conic':
                $angle = isset($layer['angle']) ? "from {$layer['angle']}deg " : '';
                $position = $layer['radialPosition'] ?? 'center';
                return "conic-gradient({$angle}at {$position}, {$colorString})";

            case 'linear':
            default:
                // Use angle if provided, otherwise use direction
                if (isset($layer['angle']) && $layer['angle'] !== null) {
                    $direction = $layer['angle'] . 'deg';
                } else {
                    $direction = $layer['direction'] ?? 'to right';
                }
                return "linear-gradient({$direction}, {$colorString})";
        }
    }

    /**
     * Get inline styles for gradient background (dynamic values from params)
     *
     * Generates CSS custom properties and background-image for the gradient.
     * Supports multiple layered gradients, overlay effects, and animations.
     *
     * @return string CSS inline style string
     */
    public static function getGradientStyles()
    {
        if (!self::isGradientBackgroundEnabled()) {
            return '';
        }

        $config = self::getGradientConfig();
        $styles = [];

        // Build gradient layers
        $layers = $config['layers'] ?? [];
        $gradientParts = [];

        // Add overlay first (renders on top)
        $overlay = $config['overlay'] ?? [];
        if (!empty($overlay['enabled']) && !empty($overlay['color'])) {
            $gradientParts[] = 'linear-gradient(' . $overlay['color'] . ', ' . $overlay['color'] . ')';
        }

        // Add gradient layers (in reverse order so first in config is bottom)
        foreach (array_reverse($layers) as $layer) {
            $gradientCss = self::buildGradientLayer($layer);
            if ($gradientCss) {
                $gradientParts[] = $gradientCss;
            }
        }

        if (!empty($gradientParts)) {
            $styles[] = '--header-gradient: ' . implode(', ', $gradientParts);
        }

        // Animation settings
        $animation = $config['animation'] ?? [];
        if (!empty($animation['enabled'])) {
            $type = $animation['type'] ?? 'shift';
            $duration = $animation['duration'] ?? '8s';
            $direction = $animation['direction'] ?? 'alternate';
            $timing = $animation['timing'] ?? 'ease-in-out';

            $styles[] = '--header-gradient-animation-name: header-gradient-' . $type;
            $styles[] = '--header-gradient-animation-duration: ' . $duration;
            $styles[] = '--header-gradient-animation-direction: ' . $direction;
            $styles[] = '--header-gradient-animation-timing: ' . $timing;
        }

        // Text color
        $textColor = $config['textColor'] ?? 'auto';
        if ($textColor !== 'auto') {
            if ($textColor === 'light') {
                $styles[] = '--header-gradient-text: var(--color-neutral-0)';
            } elseif ($textColor === 'dark') {
                $styles[] = '--header-gradient-text: var(--color-neutral-900)';
            } else {
                $styles[] = '--header-gradient-text: ' . $textColor;
            }
        }

        return implode('; ', $styles);
    }

    /**
     * Check if gradient animation is enabled
     *
     * @return bool
     */
    public static function isGradientAnimationEnabled()
    {
        if (!self::isGradientBackgroundEnabled()) {
            return false;
        }
        $animation = self::getGradientConfig('animation', []);
        return !empty($animation['enabled']);
    }

    /**
     * Debug helper - dump gradient config and generated styles
     * Call this temporarily to verify config is being read correctly
     *
     * @return array Debug info
     */
    public static function debugGradient()
    {
        return [
            'background' => self::getUIConfig('background'),
            'isEnabled' => self::isGradientBackgroundEnabled(),
            'config' => self::getGradientConfig(),
            'generatedStyles' => self::getGradientStyles(),
        ];
    }

    /**
     * Get widget configuration
     *
     * @param string|null $key Specific widget key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getWidgetConfig($key = null, $default = null)
    {
        $widgets = self::getConfig('widgets', []);

        if ($key === null) {
            return $widgets;
        }

        // Support dot notation for nested access
        $keys = explode('.', $key);
        $value = $widgets;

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
     * Get menu items configuration
     *
     * @return array
     */
    public static function getMenuItemsConfig()
    {
        return self::getConfig('menuItems', []);
    }

    /**
     * Get filtered menu items based on user role and visibility
     *
     * @return array Menu items compatible with Yii Nav widget
     */
    public static function getMenuItems()
    {
        $items = self::getMenuItemsConfig();
        $user = Yii::$app->user;

        return self::filterMenuItemsByRole($items, $user);
    }

    /**
     * Filter menu items by role and visibility
     *
     * @param array $items Menu items to filter
     * @param \yii\web\User $user Current user
     * @return array Filtered menu items
     */
    public static function filterMenuItemsByRole($items, $user)
    {
        $filtered = [];

        foreach ($items as $item) {
            // Handle string items (separators like '-')
            if (is_string($item)) {
                // Pass through separator strings
                if ($item === '-' || $item === 'divider') {
                    $filtered[] = ['label' => '', 'url' => null, 'options' => ['class' => 'dropdown-divider']];
                }
                continue;
            }

            // Check visibility
            if (!self::isMenuItemVisible($item, $user)) {
                continue;
            }

            // Check role-based access
            if (!self::checkMenuItemRoles($item, $user)) {
                continue;
            }

            // Process nested items
            if (!empty($item['items'])) {
                $item['items'] = self::filterMenuItemsByRole($item['items'], $user);

                // Skip parent if all children are filtered out
                if (empty($item['items'])) {
                    continue;
                }
            }

            // Build the menu item
            $menuItem = [
                'label' => T::t($item['label']),
                'url' => $item['url'] ?? '#',
            ];

            // Add icon if present
            if (!empty($item['icon'])) {
                $menuItem['label'] = '<i class="' . $item['icon'] . '"></i> ' . $menuItem['label'];
                $menuItem['encode'] = false;
            }

            // Add nested items (process icons for dropdown items)
            if (!empty($item['items'])) {
                $menuItem['items'] = self::processDropdownItems($item['items']);
            }

            // Add link options (for logout with POST method)
            if (!empty($item['linkOptions'])) {
                $menuItem['linkOptions'] = $item['linkOptions'];
            }

            // Check if this menu item is active (current page)
            if (self::isMenuItemActive($item['url'] ?? null)) {
                $menuItem['active'] = true;
            }

            $filtered[] = $menuItem;
        }

        return $filtered;
    }

    /**
     * Process dropdown items to add icons
     *
     * @param array $items Dropdown menu items
     * @return array Processed items with icons in labels
     */
    protected static function processDropdownItems($items)
    {
        $processed = [];

        foreach ($items as $item) {
            // Handle string items (separators like '-')
            if (is_string($item)) {
                if ($item === '-' || $item === 'divider') {
                    $processed[] = ['label' => '', 'url' => null, 'options' => ['class' => 'dropdown-divider']];
                }
                continue;
            }

            $processedItem = [
                'label' => T::t($item['label'] ?? ''),
                'url' => $item['url'] ?? '#',
            ];

            // Add icon if present
            if (!empty($item['icon'])) {
                $processedItem['label'] = '<i class="' . $item['icon'] . ' me-2"></i>' . $processedItem['label'];
                $processedItem['encode'] = false;
            }

            // Handle nested items recursively (for multi-level menus)
            if (!empty($item['items'])) {
                $processedItem['items'] = self::processDropdownItems($item['items']);
            }

            $processed[] = $processedItem;
        }

        return $processed;
    }

    /**
     * Check if menu item URL matches the current request
     *
     * @param mixed $url Menu item URL (array or string)
     * @return bool
     */
    public static function isMenuItemActive($url)
    {
        if ($url === null || $url === '#') {
            return false;
        }

        $request = Yii::$app->request;

        // Get current URL path (without query string for base comparison)
        $currentUrl = $request->url;
        $currentPath = parse_url($currentUrl, PHP_URL_PATH);

        // Handle array URLs (Yii route format)
        if (is_array($url)) {
            // Generate the URL from the route array
            $menuUrl = Url::to($url);
            $menuPath = parse_url($menuUrl, PHP_URL_PATH);

            // Compare paths
            if ($currentPath !== $menuPath) {
                return false;
            }

            // If menu item has parameters beyond the route, check them
            $menuParams = $url;
            unset($menuParams[0]); // Remove route

            if (empty($menuParams)) {
                // No params in menu item - path match is enough
                return true;
            }

            // Get current request params
            $currentParams = $request->queryParams;

            // All menu item params must be present and match in current request
            foreach ($menuParams as $key => $value) {
                if (!isset($currentParams[$key]) || $currentParams[$key] != $value) {
                    return false;
                }
            }

            return true;
        }

        // Handle string URLs
        if (is_string($url)) {
            // Exact match
            if ($currentUrl === $url) {
                return true;
            }

            // Strip query string for comparison
            $itemPath = parse_url($url, PHP_URL_PATH);

            return $currentPath === $itemPath;
        }

        return false;
    }

    /**
     * Check if menu item is visible based on visibility setting
     *
     * @param array $item Menu item configuration
     * @param \yii\web\User $user Current user
     * @return bool
     */
    protected static function isMenuItemVisible($item, $user)
    {
        $visible = $item['visible'] ?? true;

        // Boolean visibility
        if (is_bool($visible)) {
            return $visible;
        }

        // String visibility: 'guest' or 'authenticated'
        if ($visible === 'guest') {
            return $user->isGuest;
        }

        if ($visible === 'authenticated') {
            return !$user->isGuest;
        }

        return true;
    }

    /**
     * Check if user has required roles for menu item
     *
     * @param array $item Menu item configuration
     * @param \yii\web\User $user Current user
     * @return bool
     */
    protected static function checkMenuItemRoles($item, $user)
    {
        $roles = $item['roles'] ?? [];

        // Empty roles = accessible to all
        if (empty($roles)) {
            return true;
        }

        // Check if RBAC is enabled
        if (!RbacHelper::isEnabled()) {
            return true;
        }

        // Check if user has any of the required roles
        foreach ($roles as $role) {
            if (RbacHelper::checkAccess($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get menu items that should be shown in footer
     *
     * @return array
     */
    public static function getFooterSitemapItems()
    {
        $items = self::getMenuItemsConfig();
        $user = Yii::$app->user;

        return self::filterFooterItems($items, $user);
    }

    /**
     * Filter items that should appear in footer
     *
     * @param array $items Menu items
     * @param \yii\web\User $user Current user
     * @return array
     */
    protected static function filterFooterItems($items, $user)
    {
        $filtered = [];

        foreach ($items as $item) {
            // Skip if not marked for footer
            if (empty($item['showInFooter'])) {
                continue;
            }

            // Check visibility
            if (!self::isMenuItemVisible($item, $user)) {
                continue;
            }

            // Check role-based access
            if (!self::checkMenuItemRoles($item, $user)) {
                continue;
            }

            // Process nested items
            if (!empty($item['items'])) {
                $item['items'] = self::filterFooterItems($item['items'], $user);
            }

            // Build footer item
            $footerItem = [
                'label' => T::t($item['label']),
                'url' => $item['url'] ?? '#',
            ];

            if (!empty($item['items'])) {
                $footerItem['items'] = $item['items'];
            }

            $filtered[] = $footerItem;
        }

        return $filtered;
    }

    /**
     * Build NavBar brand configuration
     *
     * @return array
     */
    public static function getBrandConfig()
    {
        $logo = self::getBrandingConfig('logo');
        $siteName = self::getBrandingConfig('siteName', Yii::$app->name);
        $showSiteName = self::getBrandingConfig('showSiteName', true);
        $homeUrl = self::getBrandingConfig('homeUrl', Yii::$app->homeUrl);

        $brandLabel = '';

        if ($logo) {
            $logoAlt = self::getBrandingConfig('logoAlt', 'Logo');
            $brandLabel .= '<img src="' . Url::to($logo) . '" alt="' . $logoAlt . '" class="navbar-brand-logo">';
        }

        if ($showSiteName) {
            $brandLabel .= '<span class="navbar-brand-text">' . $siteName . '</span>';
        }

        $tagline = self::getBrandingConfig('tagline', '');
        if ($tagline) {
            $brandLabel .= '<small class="navbar-brand-tagline">' . $tagline . '</small>';
        }

        return [
            'label' => $brandLabel,
            'url' => $homeUrl,
        ];
    }

    /**
     * Get CSS classes for header based on UI configuration
     *
     * @return string
     */
    public static function getHeaderCssClasses()
    {
        $classes = [];

        // Sticky header
        if (self::getUIConfig('sticky', true)) {
            $classes[] = 'header-sticky';
        }

        // Shrink on scroll
        if (self::getUIConfig('shrinkOnScroll', false)) {
            $classes[] = 'header-shrink-on-scroll';
        }

        // Glassmorphism effect (supports both boolean and array config)
        if (self::isGlassmorphismEnabled()) {
            $classes[] = 'header-glassmorphism';
        }

        // Shadow
        if (self::getUIConfig('shadow', true)) {
            $classes[] = 'header-shadow';
        }

        // Border bottom
        if (self::getUIConfig('borderBottom', false)) {
            $classes[] = 'header-border-bottom';
        }

        // Hide on scroll down
        if (self::getUIConfig('hideOnScrollDown', false)) {
            $classes[] = 'header-hide-on-scroll';
        }

        // Transparent at top of page
        if (self::getUIConfig('transparentOnTop', false)) {
            $classes[] = 'header-transparent-top';
        }

        // Elevated effect on scroll
        if (self::getUIConfig('elevated', false)) {
            $classes[] = 'header-elevated';
        }

        // Compact (always minimal height)
        if (self::getUIConfig('compact', false)) {
            $classes[] = 'header-compact';
        }

        // Background variant (default, dark, light, gradient, transparent)
        $background = self::getUIConfig('background', 'default');
        if ($background !== 'default') {
            $classes[] = 'header-bg-' . $background;
        }

        return implode(' ', $classes);
    }

    /**
     * Get navbar expand breakpoint
     *
     * @return string Bootstrap breakpoint (sm, md, lg, xl, xxl)
     */
    public static function getExpandBreakpoint()
    {
        return self::getUIConfig('expandBreakpoint', 'md');
    }

    /**
     * Generate unique widget ID
     *
     * @return string
     */
    public static function generateWidgetId()
    {
        self::$_widgetCounter++;
        return 'header-widget-' . self::$_widgetCounter;
    }

    // =========================================================================
    // MEGA MENU METHODS
    // =========================================================================

    /**
     * Check if mega menu feature is enabled
     *
     * @return bool
     */
    public static function isMegaMenuEnabled()
    {
        return self::getMegaMenuConfig('enabled', true);
    }

    /**
     * Get mega menu global configuration
     *
     * @param string|null $key Configuration key (supports dot notation)
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getMegaMenuConfig($key = null, $default = null)
    {
        $config = self::getConfig('megamenu', []);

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
     * Check if a menu item is a mega menu
     *
     * @param array $item Menu item configuration
     * @return bool
     */
    public static function isMegaMenuItem($item)
    {
        return isset($item['type']) && $item['type'] === 'megamenu' && !empty($item['megamenu']);
    }

    /**
     * Get mega menu configuration for a specific item
     *
     * Merges item-specific config with global defaults.
     *
     * @param array $item Menu item configuration
     * @return array Merged mega menu configuration
     */
    public static function getMegaMenuItemConfig($item)
    {
        if (!self::isMegaMenuItem($item)) {
            return [];
        }

        $defaults = self::getMegaMenuConfig('defaults', []);
        $itemConfig = $item['megamenu'];

        // Merge defaults with item config (item config takes priority)
        return array_merge([
            'layout' => $defaults['layout'] ?? 'columns',
            'width' => $defaults['width'] ?? 'container',
            'columns' => $defaults['columns'] ?? 4,
            'showDescriptions' => $defaults['showDescriptions'] ?? true,
            'showIcons' => $defaults['showIcons'] ?? true,
            'showCategoryIcons' => $defaults['showCategoryIcons'] ?? true,
            'sections' => [],
            'featured' => ['enabled' => false],
            'footer' => ['enabled' => false],
        ], $itemConfig);
    }

    /**
     * Process mega menu sections with role-based filtering
     *
     * @param array $sections Mega menu sections
     * @return array Filtered sections
     */
    public static function processMegaMenuSections($sections)
    {
        $user = Yii::$app->user;
        $processed = [];

        foreach ($sections as $section) {
            // Filter items within section
            $items = $section['items'] ?? [];
            $filteredItems = self::filterMegaMenuItemsByRole($items);

            // Skip section if no visible items
            if (empty($filteredItems)) {
                continue;
            }

            $processedSection = [
                'label' => T::t($section['label'] ?? ''),
                'icon' => $section['icon'] ?? '',
                'span' => $section['span'] ?? 1,
                'layout' => $section['layout'] ?? null,
                'gridColumns' => $section['gridColumns'] ?? null,
                'items' => $filteredItems,
            ];

            $processed[] = $processedSection;
        }

        return $processed;
    }

    /**
     * Filter mega menu items by role and visibility
     *
     * @param array $items Mega menu items to filter
     * @return array Filtered items
     */
    public static function filterMegaMenuItemsByRole($items)
    {
        $user = Yii::$app->user;
        $filtered = [];

        foreach ($items as $item) {
            // Check visibility
            if (!self::isMenuItemVisible($item, $user)) {
                continue;
            }

            // Check role-based access
            if (!self::checkMenuItemRoles($item, $user)) {
                continue;
            }

            // Build the processed item
            $processedItem = [
                'label' => T::t($item['label'] ?? ''),
                'url' => $item['url'] ?? '#',
                'icon' => $item['icon'] ?? '',
                'description' => T::t($item['description'] ?? ''),
                'badge' => $item['badge'] ?? '',
                'badgeClass' => $item['badgeClass'] ?? 'bg-primary',
            ];

            $filtered[] = $processedItem;
        }

        return $filtered;
    }

    /**
     * Build mega menu CSS classes based on configuration
     *
     * @param array $megaConfig Mega menu configuration
     * @return string CSS classes string
     */
    public static function getMegaMenuCssClasses($megaConfig)
    {
        $classes = [];

        // Layout class
        $layout = $megaConfig['layout'] ?? 'columns';
        $classes[] = 'megamenu-panel--' . $layout;

        // Width class
        $width = $megaConfig['width'] ?? 'container';
        if (in_array($width, ['full', 'container', 'auto'])) {
            $classes[] = 'megamenu-panel--' . $width;
        }

        // Animation class
        $animation = self::getMegaMenuConfig('animation', 'fade');
        $classes[] = 'megamenu-panel--animate-' . $animation;

        // Featured position
        $featured = $megaConfig['featured'] ?? [];
        if (!empty($featured['enabled'])) {
            $position = $featured['position'] ?? 'right';
            $classes[] = 'megamenu-panel--featured-' . $position;
        }

        // Footer enabled
        $footer = $megaConfig['footer'] ?? [];
        if (!empty($footer['enabled'])) {
            $classes[] = 'megamenu-panel--has-footer';
        }

        return implode(' ', $classes);
    }

    /**
     * Separate menu items by type (regular vs mega menu)
     *
     * This is used for hybrid rendering where regular items use Nav::widget()
     * and mega menu items use custom HTML rendering.
     *
     * @param array $items Menu items
     * @return array ['regular' => [...], 'megamenu' => [...]]
     */
    public static function separateMenuItemsByType($items)
    {
        $regular = [];
        $megamenu = [];

        foreach ($items as $item) {
            if (self::isMegaMenuItem($item) && self::isMegaMenuEnabled()) {
                $megamenu[] = $item;
            } else {
                $regular[] = $item;
            }
        }

        return [
            'regular' => $regular,
            'megamenu' => $megamenu,
        ];
    }

    /**
     * Get mega menu items for rendering
     *
     * Returns processed mega menu items with filtered sections, featured, and footer.
     *
     * @return array Processed mega menu items ready for rendering
     */
    public static function getMegaMenuItems()
    {
        if (!self::isMegaMenuEnabled()) {
            return [];
        }

        $items = self::getMenuItemsConfig();
        $user = Yii::$app->user;
        $processed = [];

        foreach ($items as $item) {
            // Check visibility and roles first
            if (!self::isMenuItemVisible($item, $user)) {
                continue;
            }
            if (!self::checkMenuItemRoles($item, $user)) {
                continue;
            }

            // Only process mega menu items
            if (!self::isMegaMenuItem($item)) {
                continue;
            }

            $megaConfig = self::getMegaMenuItemConfig($item);

            // Process sections
            $sections = self::processMegaMenuSections($megaConfig['sections'] ?? []);

            // Process featured items
            $featured = $megaConfig['featured'] ?? ['enabled' => false];
            if (!empty($featured['enabled']) && !empty($featured['items'])) {
                $featured['items'] = self::filterMegaMenuItemsByRole($featured['items']);
            }

            // Process footer links
            $footer = $megaConfig['footer'] ?? ['enabled' => false];
            if (!empty($footer['enabled']) && !empty($footer['links'])) {
                $footer['links'] = array_map(function ($link) {
                    return [
                        'label' => T::t($link['label'] ?? ''),
                        'url' => $link['url'] ?? '#',
                        'icon' => $link['icon'] ?? '',
                        'class' => $link['class'] ?? '',
                    ];
                }, $footer['links']);
            }

            $processed[] = [
                'label' => T::t($item['label']),
                'url' => $item['url'] ?? '#',
                'icon' => $item['icon'] ?? '',
                'visible' => $item['visible'] ?? true,
                'roles' => $item['roles'] ?? [],
                'megaConfig' => array_merge($megaConfig, [
                    'sections' => $sections,
                    'featured' => $featured,
                    'footer' => $footer,
                ]),
                // Keep fallback items for no-JS
                'items' => $item['items'] ?? [],
            ];
        }

        return $processed;
    }

    /**
     * Get mega menu JavaScript configuration
     *
     * Returns configuration for the mega menu JavaScript.
     *
     * @return array JavaScript configuration
     */
    public static function getMegaMenuJsConfig()
    {
        return [
            'hoverDelay' => self::getMegaMenuConfig('hoverDelay', 150),
            'closeDelay' => self::getMegaMenuConfig('closeDelay', 200),
            'animation' => self::getMegaMenuConfig('animation', 'fade'),
            'animationDuration' => self::getMegaMenuConfig('animationDuration', 200),
            'mobileBreakpoint' => self::getMobileBreakpointPixels(),
        ];
    }

    /**
     * Get mobile breakpoint in pixels
     *
     * Converts Bootstrap breakpoint name to pixel value.
     *
     * @return int Breakpoint in pixels
     */
    protected static function getMobileBreakpointPixels()
    {
        $breakpoint = self::getMegaMenuConfig('mobileBreakpoint', 'lg');

        $breakpoints = [
            'sm' => 576,
            'md' => 768,
            'lg' => 992,
            'xl' => 1200,
            'xxl' => 1400,
        ];

        return $breakpoints[$breakpoint] ?? 992;
    }

    // =========================================================================
    // ZONE-BASED MENU SYSTEM
    // =========================================================================

    /**
     * Widget types that are treated as special items
     */
    const WIDGET_TYPES = ['language', 'theme', 'notification', 'user'];

    /**
     * Check if item is a widget type (language, theme, notification, user)
     *
     * @param array $item Menu item configuration
     * @return bool
     */
    public static function isWidgetItem($item)
    {
        $type = $item['type'] ?? null;
        return $type !== null && in_array($type, self::WIDGET_TYPES);
    }

    /**
     * Get widget type from item
     *
     * @param array $item Menu item configuration
     * @return string|null Widget type or null if not a widget
     */
    public static function getWidgetType($item)
    {
        if (!self::isWidgetItem($item)) {
            return null;
        }
        return $item['type'];
    }

    /**
     * Check if the feature for a widget type is enabled
     *
     * @param string $widgetType Widget type (language, theme, notification, user)
     * @return bool
     */
    public static function isWidgetFeatureEnabled($widgetType)
    {
        switch ($widgetType) {
            case 'language':
                return LanguageHelper::isEnabled();
            case 'theme':
                return ThemeHelper::isEnabled();
            case 'notification':
                return NotificationHelper::isEnabled();
            case 'user':
                return true; // User widget is always available
            default:
                return false;
        }
    }

    /**
     * Get menu items grouped by zone
     *
     * Supports both new unified format and legacy format with backward compatibility.
     * Items are filtered by visibility, roles, and feature flags.
     *
     * @return array ['left' => [...], 'center' => [...], 'right' => [...]]
     */
    public static function getMenuItemsByZone()
    {
        $items = self::getMenuItemsConfig();
        $user = Yii::$app->user;

        // Initialize zones
        $zones = [
            'left' => [],
            'center' => [],
            'right' => [],
        ];

        // Check for legacy widgets config and convert if needed
        $legacyWidgets = self::getConfig('widgets', []);
        if (!empty($legacyWidgets)) {
            $items = self::mergeWithLegacyWidgets($items, $legacyWidgets);
        }

        // Process and filter items
        foreach ($items as $item) {
            // Check if widget item and if feature is enabled
            if (self::isWidgetItem($item)) {
                $widgetType = self::getWidgetType($item);

                // Check if widget is explicitly disabled
                if (isset($item['enabled']) && !$item['enabled']) {
                    continue;
                }

                // Check if feature is enabled
                if (!self::isWidgetFeatureEnabled($widgetType)) {
                    continue;
                }
            }

            // Check visibility
            if (!self::isMenuItemVisible($item, $user)) {
                continue;
            }

            // Check role-based access
            if (!self::checkMenuItemRoles($item, $user)) {
                continue;
            }

            // Process nested items for non-widget items
            if (!self::isWidgetItem($item) && !empty($item['items'])) {
                $item['items'] = self::filterMenuItemsByRole($item['items'], $user);

                // Skip parent if all children are filtered out (except megamenus)
                if (empty($item['items']) && !self::isMegaMenuItem($item)) {
                    continue;
                }
            }

            // Determine zone (default based on item type)
            $zone = $item['zone'] ?? self::getDefaultZone($item);

            // Validate zone
            if (!isset($zones[$zone])) {
                $zone = 'left';
            }

            // Add order if not set
            if (!isset($item['order'])) {
                $item['order'] = count($zones[$zone]) + 1;
            }

            $zones[$zone][] = $item;
        }

        // Sort each zone by order
        foreach ($zones as $zone => $zoneItems) {
            $zones[$zone] = self::sortByOrder($zoneItems);
        }

        return $zones;
    }

    /**
     * Get default zone for an item based on its type
     *
     * @param array $item Menu item configuration
     * @return string Zone (left, center, right)
     */
    protected static function getDefaultZone($item)
    {
        // Widget items default to right
        if (self::isWidgetItem($item)) {
            return 'right';
        }

        // Regular items default to left
        return 'left';
    }

    /**
     * Sort items by order within zone
     *
     * @param array $items Items to sort
     * @return array Sorted items
     */
    protected static function sortByOrder($items)
    {
        usort($items, function ($a, $b) {
            $orderA = $a['order'] ?? 999;
            $orderB = $b['order'] ?? 999;
            return $orderA - $orderB;
        });

        return $items;
    }

    /**
     * Merge menu items with legacy widgets configuration
     *
     * For backward compatibility with old 'widgets' section in header config.
     *
     * @param array $items Existing menu items
     * @param array $legacyWidgets Legacy widgets configuration
     * @return array Merged menu items
     */
    protected static function mergeWithLegacyWidgets($items, $legacyWidgets)
    {
        // Check if any widget items already exist in menuItems
        $existingWidgetTypes = [];
        foreach ($items as $item) {
            if (self::isWidgetItem($item)) {
                $existingWidgetTypes[] = $item['type'];
            }
        }

        // Add legacy widgets that don't already exist as menu items
        foreach ($legacyWidgets as $widgetType => $widgetConfig) {
            if (in_array($widgetType, self::WIDGET_TYPES) && !in_array($widgetType, $existingWidgetTypes)) {
                $items[] = [
                    'type' => $widgetType,
                    'zone' => $widgetConfig['position'] ?? 'right',
                    'order' => self::getLegacyWidgetOrder($widgetType),
                    'enabled' => $widgetConfig['enabled'] ?? true,
                    'config' => $widgetConfig,
                ];
            }
        }

        return $items;
    }

    /**
     * Get default order for legacy widgets
     *
     * @param string $widgetType Widget type
     * @return int Order value
     */
    protected static function getLegacyWidgetOrder($widgetType)
    {
        $orders = [
            'language' => 91,
            'theme' => 92,
            'notification' => 93,
            'user' => 99,
        ];

        return $orders[$widgetType] ?? 95;
    }

    /**
     * Get item type for unified rendering
     *
     * @param array $item Menu item configuration
     * @return string Item type (link, dropdown, megamenu, language, theme, notification, user)
     */
    public static function getItemType($item)
    {
        // Check for widget types
        if (self::isWidgetItem($item)) {
            return $item['type'];
        }

        // Check for megamenu
        if (self::isMegaMenuItem($item)) {
            return 'megamenu';
        }

        // Check for dropdown (has sub-items)
        if (!empty($item['items'])) {
            return 'dropdown';
        }

        // Default to regular link
        return 'link';
    }

    // =========================================================================
    // DROPDOWN BEHAVIOR CONFIGURATION
    // =========================================================================

    /**
     * Get dropdown behavior configuration
     *
     * @param string|null $key Configuration key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getDropdownConfig($key = null, $default = null)
    {
        $config = self::getConfig('dropdowns', []);

        if ($key === null) {
            return $config;
        }

        return $config[$key] ?? $default;
    }

    /**
     * Get dropdown JavaScript configuration
     *
     * Returns configuration for the unified dropdown manager JavaScript.
     *
     * @return array JavaScript configuration
     */
    public static function getDropdownJsConfig()
    {
        $onMouseOut = self::getDropdownConfig('onMouseOut', 'close');

        // Handle both integer and string numeric values for closeDelay
        $closeDelay = 0;
        if (is_numeric($onMouseOut)) {
            $closeDelay = (int) $onMouseOut;
        }

        return [
            'openOnHover' => self::getDropdownConfig('openOnHover', true),
            'onMouseOut' => $onMouseOut,
            'closeDelay' => $closeDelay,
            'hoverDelay' => self::getDropdownConfig('hoverDelay', 150),
            'mobileBreakpoint' => self::getDropdownConfig('mobileBreakpoint', 992),
        ];
    }
}
