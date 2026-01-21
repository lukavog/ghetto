<?php

namespace app\widgets;

use app\assets\ThemeAsset;
use app\helpers\ThemeHelper;
use yii\base\Widget;
use yii\helpers\Html;

/**
 * ThemeWidget
 *
 * Flexible theme switcher widget with multiple display types
 *
 * Usage examples:
 *
 * // Use default configuration from params.php
 * <?php echo ThemeWidget::widget() ?>
 *
 * // Floating button in bottom-left
 * <?php echo ThemeWidget::widget(['type' => 'floating', 'position' => 'bottom-left']) ?>
 *
 * // Bootstrap dropdown for navbar
 * <?php echo ThemeWidget::widget(['type' => 'dropdown', 'showLabels' => true]) ?>
 *
 * // Simple toggle switch (light/dark only)
 * <?php echo ThemeWidget::widget(['type' => 'toggle', 'size' => 'small']) ?>
 *
 * // Segmented control
 * <?php echo ThemeWidget::widget(['type' => 'segmented', 'shape' => 'rounded']) ?>
 */
class ThemeWidget extends Widget
{
    /**
     * @var string Widget type: 'floating', 'dropdown', 'toggle', 'segmented'
     */
    public $type;

    /**
     * @var string Position for floating type: 'bottom-right', 'bottom-left', 'top-right', 'top-left'
     */
    public $position;

    /**
     * @var string Size: 'small', 'medium', 'large'
     */
    public $size;

    /**
     * @var string Shape: 'circle', 'square', 'rounded'
     */
    public $shape;

    /**
     * @var bool Show labels next to icons
     */
    public $showLabels;

    /**
     * @var array Custom icons [theme => icon]
     */
    public $icons;

    /**
     * @var array Custom labels [theme => label]
     */
    public $labels;

    /**
     * @var string Additional CSS classes
     */
    public $customClass;

    /**
     * @var bool Enable shadow
     */
    public $shadow;

    /**
     * @var bool Enable animations
     */
    public $animation;

    /**
     * @var string|false Breakpoint to show widget: 'sm', 'md', 'lg', 'xl', 'xxl', or false for always visible (floating only)
     */
    public $expandBreakpoint;

    /**
     * @var bool Use header/nav-link styling (for header integration)
     */
    public $headerStyle;

    /**
     * @var string|null Widget location ('header', 'floating', null for default)
     */
    public $location;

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
        if (!ThemeHelper::isEnabled()) {
            return;
        }

        // Generate unique ID for this instance
        $this->_widgetId = ThemeHelper::generateWidgetId();

        // Determine location for config lookup (default to 'floating')
        $location = $this->location ?? 'floating';

        // Load defaults from location-specific config if not set
        if ($this->type === null) {
            $this->type = ThemeHelper::getLocationConfig($location, 'type', 'floating');
        }
        if ($this->position === null) {
            $this->position = ThemeHelper::getLocationConfig($location, 'position', 'bottom-right');
        }
        if ($this->size === null) {
            $this->size = ThemeHelper::getLocationConfig($location, 'size', 'medium');
        }
        if ($this->shape === null) {
            $this->shape = ThemeHelper::getLocationConfig($location, 'shape', 'circle');
        }
        if ($this->showLabels === null) {
            $this->showLabels = ThemeHelper::getLocationConfig($location, 'showLabels', true);
        }
        // Icons and labels are shared (root level)
        if ($this->icons === null) {
            $this->icons = ThemeHelper::getIcons();
        }
        if ($this->labels === null) {
            $this->labels = ThemeHelper::getLabels();
        }
        if ($this->customClass === null) {
            $this->customClass = ThemeHelper::getLocationConfig($location, 'customClass', '');
        }
        if ($this->shadow === null) {
            $this->shadow = ThemeHelper::getLocationConfig($location, 'shadow', true);
        }
        if ($this->animation === null) {
            $this->animation = ThemeHelper::getLocationConfig($location, 'animation', true);
        }
        if ($this->expandBreakpoint === null) {
            $this->expandBreakpoint = ThemeHelper::getLocationConfig($location, 'expandBreakpoint', 'md');
        }
        if ($this->headerStyle === null) {
            $this->headerStyle = ($location === 'header');
        }

        // Register theme assets
        ThemeAsset::register($this->getView());
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Check if feature is enabled
        if (!ThemeHelper::isEnabled()) {
            return '';
        }

        // Build CSS classes
        $classes = $this->buildCssClasses();

        // Render appropriate view based on type
        return $this->render("theme-{$this->type}", [
            'widgetId' => $this->_widgetId,
            'classes' => $classes,
            'icons' => $this->icons,
            'labels' => $this->labels,
            'showLabels' => $this->showLabels,
            'headerStyle' => $this->headerStyle,
            'themes' => ThemeHelper::getAvailableThemes(),
        ]);
    }

    /**
     * Build CSS classes for the widget
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['theme-switcher'];

        // Type
        $classes[] = 'theme-switcher-' . $this->type;

        // Position and breakpoint (for floating type)
        if ($this->type === 'floating') {
            $classes[] = 'theme-switcher-' . $this->position;
            if ($this->expandBreakpoint) {
                $classes[] = 'd-none d-' . $this->expandBreakpoint . '-block';
            }
        }

        // Size
        $classes[] = 'theme-switcher-size-' . $this->size;

        // Shape
        $classes[] = 'theme-switcher-shape-' . $this->shape;

        // Shadow
        if ($this->shadow) {
            $classes[] = 'theme-switcher-shadow';
        }

        // Animation
        if ($this->animation) {
            $classes[] = 'theme-switcher-animated';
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
}
