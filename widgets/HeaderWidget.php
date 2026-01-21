<?php

namespace app\widgets;

use app\assets\HeaderAsset;
use app\helpers\HeaderHelper;
use yii\base\Widget;

/**
 * HeaderWidget
 *
 * Configurable header widget with navigation, branding, and UI effects
 *
 * Usage:
 * // Use default configuration from params.php
 * <?php echo HeaderWidget::widget() ?>
 *
 * // Override configuration
 * <?php echo HeaderWidget::widget([
 *     'sticky' => false,
 *     'shadow' => true,
 * ]) ?>
 */
class HeaderWidget extends Widget
{
    /**
     * @var bool Enable sticky header
     */
    public $sticky;

    /**
     * @var bool Enable shrink on scroll
     */
    public $shrinkOnScroll;

    /**
     * @var bool Enable glassmorphism effect
     */
    public $glassmorphism;

    /**
     * @var bool Enable shadow
     */
    public $shadow;

    /**
     * @var bool Enable border bottom
     */
    public $borderBottom;

    /**
     * @var bool Hide header on scroll down
     */
    public $hideOnScrollDown;

    /**
     * @var bool Transparent when at page top
     */
    public $transparentOnTop;

    /**
     * @var bool Elevated effect on scroll
     */
    public $elevated;

    /**
     * @var bool Always compact height
     */
    public $compact;

    /**
     * @var string Background variant (default, dark, light, gradient, transparent)
     */
    public $background;

    /**
     * @var string Bootstrap expand breakpoint
     */
    public $expandBreakpoint;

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
        if (!HeaderHelper::isEnabled()) {
            return;
        }

        // Generate unique ID for this instance
        $this->_widgetId = HeaderHelper::generateWidgetId();

        // Load defaults from config if not set
        if ($this->sticky === null) {
            $this->sticky = HeaderHelper::getUIConfig('sticky', true);
        }
        if ($this->shrinkOnScroll === null) {
            $this->shrinkOnScroll = HeaderHelper::getUIConfig('shrinkOnScroll', false);
        }
        if ($this->glassmorphism === null) {
            $this->glassmorphism = HeaderHelper::isGlassmorphismEnabled();
        }
        if ($this->shadow === null) {
            $this->shadow = HeaderHelper::getUIConfig('shadow', true);
        }
        if ($this->borderBottom === null) {
            $this->borderBottom = HeaderHelper::getUIConfig('borderBottom', false);
        }
        if ($this->hideOnScrollDown === null) {
            $this->hideOnScrollDown = HeaderHelper::getUIConfig('hideOnScrollDown', false);
        }
        if ($this->transparentOnTop === null) {
            $this->transparentOnTop = HeaderHelper::getUIConfig('transparentOnTop', false);
        }
        if ($this->elevated === null) {
            $this->elevated = HeaderHelper::getUIConfig('elevated', false);
        }
        if ($this->compact === null) {
            $this->compact = HeaderHelper::getUIConfig('compact', false);
        }
        if ($this->background === null) {
            $this->background = HeaderHelper::getUIConfig('background', 'default');
        }
        if ($this->expandBreakpoint === null) {
            $this->expandBreakpoint = HeaderHelper::getExpandBreakpoint();
        }

        // Register header assets
        HeaderAsset::register($this->getView());
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Check if feature is enabled
        if (!HeaderHelper::isEnabled()) {
            return '';
        }

        // Get menu items grouped by zone
        $itemsByZone = HeaderHelper::getMenuItemsByZone();

        // Get brand configuration
        $brandConfig = HeaderHelper::getBrandConfig();

        // Build CSS classes
        $classes = $this->buildCssClasses();

        // Get glassmorphism inline styles (for dynamic values)
        $glassmorphismStyles = HeaderHelper::getGlassmorphismStyles();

        // Get gradient inline styles (for dynamic values)
        $gradientStyles = HeaderHelper::getGradientStyles();

        // Check if gradient animation is enabled
        $gradientAnimationEnabled = HeaderHelper::isGradientAnimationEnabled();

        // Render header view
        return $this->render('header', [
            'widgetId' => $this->_widgetId,
            'classes' => $classes,
            'leftItems' => $itemsByZone['left'],
            'centerItems' => $itemsByZone['center'],
            'rightItems' => $itemsByZone['right'],
            'brandConfig' => $brandConfig,
            'expandBreakpoint' => $this->expandBreakpoint,
            'sticky' => $this->sticky,
            'shrinkOnScroll' => $this->shrinkOnScroll,
            'glassmorphismStyles' => $glassmorphismStyles,
            'gradientStyles' => $gradientStyles,
            'gradientAnimationEnabled' => $gradientAnimationEnabled,
        ]);
    }

    /**
     * Build CSS classes for the header
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['header-widget'];

        if ($this->sticky) {
            $classes[] = 'header-sticky';
        }

        if ($this->shrinkOnScroll) {
            $classes[] = 'header-shrink-on-scroll';
        }

        if ($this->glassmorphism) {
            $classes[] = 'header-glassmorphism';
        }

        if ($this->shadow) {
            $classes[] = 'header-shadow';
        }

        if ($this->borderBottom) {
            $classes[] = 'header-border-bottom';
        }

        if ($this->hideOnScrollDown) {
            $classes[] = 'header-hide-on-scroll';
        }

        if ($this->transparentOnTop) {
            $classes[] = 'header-transparent-top';
        }

        if ($this->elevated) {
            $classes[] = 'header-elevated';
        }

        if ($this->compact) {
            $classes[] = 'header-compact';
        }

        if ($this->background !== 'default') {
            $classes[] = 'header-bg-' . $this->background;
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
