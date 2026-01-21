<?php

namespace app\widgets;

use app\assets\LanguageAsset;
use app\helpers\LanguageHelper;
use yii\base\Widget;
use yii\helpers\Html;

/**
 * LanguageWidget
 *
 * Flexible language switcher widget with multiple display types
 *
 * Usage examples:
 *
 * // Use default configuration from params.php (header config)
 * <?php echo LanguageWidget::widget() ?>
 *
 * // Use footer configuration
 * <?php echo LanguageWidget::widget(['location' => 'footer']) ?>
 *
 * // Use floating configuration
 * <?php echo LanguageWidget::widget(['location' => 'floating']) ?>
 *
 * // Custom configuration with layout
 * <?php echo LanguageWidget::widget([
 *     'type' => 'dropdown',
 *     'layout' => 'flag+name',  // Options: flag, name, code, flag+name, flag+code, name+code, flag+name+code
 *     'size' => 'large',
 * ]) ?>
 */
class LanguageWidget extends Widget
{
    /**
     * @var string Location context: 'header', 'footer', 'floating'
     * Determines which config section to use from params
     */
    public $location = 'header';

    /**
     * @var string Widget type: 'dropdown', 'flags', 'text', 'full'
     */
    public $type;

    /**
     * @var string Layout string: flag, name, code, flag+name, flag+code, name+code, flag+name+code
     * Spaces around + add spacing in output: "flag + name" vs "flag+name"
     */
    public $layout;

    /**
     * @var array Parsed layout parts with order and spacing info
     * Example: [['type' => 'flag', 'spaceAfter' => true], ['type' => 'name', 'spaceAfter' => false]]
     */
    public $layoutParts = [];

    /**
     * @var bool Show flag emojis (derived from layout)
     */
    public $showFlags;

    /**
     * @var bool Show language names (derived from layout)
     */
    public $showNames;

    /**
     * @var bool Show language codes (derived from layout)
     */
    public $showCodes;

    /**
     * @var string Size: 'small', 'medium', 'large'
     */
    public $size;

    /**
     * @var string Position for floating type: 'bottom-right', 'bottom-left', 'top-right', 'top-left'
     */
    public $position;

    /**
     * @var string Shape for floating type: 'circle', 'square', 'rounded'
     */
    public $shape;

    /**
     * @var bool Shadow for floating type
     */
    public $shadow;

    /**
     * @var bool Animation for floating type
     */
    public $animation;

    /**
     * @var string|false Breakpoint to show widget: 'sm', 'md', 'lg', 'xl', 'xxl', or false for always visible (floating only)
     */
    public $expandBreakpoint;

    /**
     * @var string Additional CSS classes
     */
    public $customClass;

    /**
     * @var string Label for footer type
     */
    public $label;

    /**
     * @var string Unique widget ID
     */
    private $_widgetId;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        // Check if feature is enabled
        if (!LanguageHelper::isEnabled()) {
            return;
        }

        // Generate unique ID for this instance
        $this->_widgetId = LanguageHelper::generateWidgetId();

        // Load defaults from config if not set
        $configPrefix = $this->location;

        if ($this->type === null) {
            $this->type = LanguageHelper::getWidgetConfig($configPrefix . '.type', 'dropdown');
        }

        // Load layout from config if not set
        if ($this->layout === null) {
            $this->layout = LanguageHelper::getWidgetConfig($configPrefix . '.layout', 'flag');
        }

        // Parse layout string to derive boolean values
        $this->parseLayout();
        if ($this->size === null) {
            $this->size = LanguageHelper::getWidgetConfig($configPrefix . '.size', 'medium');
        }
        if ($this->customClass === null) {
            $this->customClass = LanguageHelper::getWidgetConfig($configPrefix . '.customClass', '');
        }
        if ($this->label === null) {
            $this->label = LanguageHelper::getWidgetConfig($configPrefix . '.label', 'Language');
        }

        // Floating-specific config
        if ($this->location === 'floating') {
            if ($this->position === null) {
                $this->position = LanguageHelper::getWidgetConfig($configPrefix . '.position', 'top-left');
            }
            if ($this->shape === null) {
                $this->shape = LanguageHelper::getWidgetConfig($configPrefix . '.shape', 'rounded');
            }
            if ($this->shadow === null) {
                $this->shadow = LanguageHelper::getWidgetConfig($configPrefix . '.shadow', true);
            }
            if ($this->animation === null) {
                $this->animation = LanguageHelper::getWidgetConfig($configPrefix . '.animation', true);
            }
            if ($this->expandBreakpoint === null) {
                $this->expandBreakpoint = LanguageHelper::getWidgetConfig($configPrefix . '.expandBreakpoint', 'md');
            }
        }

        // Register language assets
        LanguageAsset::register($this->getView());
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Check if feature is enabled
        if (!LanguageHelper::isEnabled()) {
            return '';
        }

        // Get all enabled languages
        $languages = LanguageHelper::getLanguages();

        // Don't show widget if only one language is available
        if (count($languages) <= 1) {
            return '';
        }

        // Build CSS classes
        $classes = $this->buildCssClasses();

        // Get current language
        $currentLang = LanguageHelper::getCurrentLanguage();

        // Render appropriate view based on type
        return $this->render("language-{$this->type}", [
            'widgetId' => $this->_widgetId,
            'classes' => $classes,
            'languages' => $languages,
            'currentLang' => $currentLang,
            'showFlags' => $this->showFlags,
            'showNames' => $this->showNames,
            'showCodes' => $this->showCodes,
            'layoutParts' => $this->layoutParts,
            'label' => $this->label,
            'location' => $this->location,
        ]);
    }

    /**
     * Build CSS classes for the widget
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['language-switcher'];

        // Location
        $classes[] = 'language-switcher-' . $this->location;

        // Type
        $classes[] = 'language-switcher-' . $this->type;

        // Size
        $classes[] = 'language-switcher-size-' . $this->size;

        // Floating-specific classes
        if ($this->location === 'floating') {
            $classes[] = 'language-switcher-' . $this->position;
            $classes[] = 'language-switcher-shape-' . $this->shape;

            if ($this->shadow) {
                $classes[] = 'language-switcher-shadow';
            }
            if ($this->animation) {
                $classes[] = 'language-switcher-animated';
            }
            if ($this->expandBreakpoint) {
                $classes[] = 'd-none d-' . $this->expandBreakpoint . '-block';
            }
        }

        // Custom class
        if (!empty($this->customClass)) {
            $classes[] = $this->customClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Get widget instance ID
     *
     * @return string
     */
    public function getWidgetId()
    {
        return $this->_widgetId;
    }

    /**
     * Parse layout string to derive showFlags, showNames, showCodes and layoutParts
     *
     * Layout options: flag, name, code, flag+name, flag+code, name+code, flag+name+code
     * Spaces around + control spacing: "flag + name" adds space, "flag+name" does not
     */
    protected function parseLayout()
    {
        // If boolean values are explicitly set, respect them (backward compatibility)
        if ($this->showFlags !== null || $this->showNames !== null || $this->showCodes !== null) {
            $this->showFlags = $this->showFlags ?? false;
            $this->showNames = $this->showNames ?? false;
            $this->showCodes = $this->showCodes ?? false;

            // Build layoutParts from boolean values (backward compatibility)
            if ($this->showFlags) {
                $this->layoutParts[] = ['type' => 'flag', 'spaceAfter' => $this->showNames || $this->showCodes];
            }
            if ($this->showNames) {
                $this->layoutParts[] = ['type' => 'name', 'spaceAfter' => $this->showCodes];
            }
            if ($this->showCodes) {
                $this->layoutParts[] = ['type' => 'code', 'spaceAfter' => false];
            }
            return;
        }

        // Parse layout string preserving spacing info
        // Split by + but track if there was space before/after
        $layout = $this->layout;
        $segments = preg_split('/\+/', $layout);
        $validTypes = ['flag', 'name', 'code'];

        $this->layoutParts = [];
        $count = count($segments);

        foreach ($segments as $i => $segment) {
            $type = strtolower(trim($segment));
            if (!in_array($type, $validTypes)) {
                continue;
            }

            // Check if there's a space after this segment (before the next +)
            // A space at the end of segment means space after
            $hasSpaceAfter = false;
            if ($i < $count - 1) {
                // Check if segment ends with space OR next segment starts with space
                $hasSpaceAfter = preg_match('/\s$/', $segment) || (isset($segments[$i + 1]) && preg_match('/^\s/', $segments[$i + 1]));
            }

            $this->layoutParts[] = [
                'type' => $type,
                'spaceAfter' => $hasSpaceAfter,
            ];
        }

        // Derive boolean values from layoutParts
        $types = array_column($this->layoutParts, 'type');
        $this->showFlags = in_array('flag', $types);
        $this->showNames = in_array('name', $types);
        $this->showCodes = in_array('code', $types);

        // Default to code if nothing matched
        if (empty($this->layoutParts)) {
            $this->layoutParts[] = ['type' => 'code', 'spaceAfter' => false];
            $this->showCodes = true;
        }
    }
}
