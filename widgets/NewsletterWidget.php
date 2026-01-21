<?php

namespace app\widgets;

use app\assets\NewsletterAsset;
use app\helpers\SubscriberHelper;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/**
 * NewsletterWidget
 *
 * Newsletter subscription widget with multiple display types
 *
 * Usage examples:
 *
 * // Use default configuration from params.php
 * <?php echo NewsletterWidget::widget() ?>
 *
 * // Footer type (compact horizontal layout)
 * <?php echo NewsletterWidget::widget(['type' => 'footer']) ?>
 *
 * // Inline type (full form with description)
 * <?php echo NewsletterWidget::widget(['type' => 'inline']) ?>
 *
 * // Floating type (popup with delay)
 * <?php echo NewsletterWidget::widget(['type' => 'floating', 'position' => 'bottom-right']) ?>
 */
class NewsletterWidget extends Widget
{
    /**
     * @var string Widget type: 'footer', 'inline', 'floating'
     */
    public $type;

    /**
     * @var string Position for floating type: 'bottom-right', 'bottom-left', 'top-right', 'top-left'
     */
    public $position;

    /**
     * @var bool Show title
     */
    public $showTitle;

    /**
     * @var string Additional CSS classes
     */
    public $customClass;

    /**
     * @var string Size: 'sm', 'md', 'lg'
     */
    public $size;

    /**
     * @var string Unique widget ID
     */
    private $_widgetId;

    /**
     * @var int Widget counter for generating unique IDs
     */
    private static $_widgetCounter = 0;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        // Check if feature is enabled
        if (!SubscriberHelper::isEnabled()) {
            return;
        }

        // Generate unique widget ID
        self::$_widgetCounter++;
        $this->_widgetId = 'newsletter-widget-' . self::$_widgetCounter;

        // Load defaults from configuration if not set
        if ($this->type === null) {
            $this->type = SubscriberHelper::getConfig('defaultWidget', 'footer');
        }

        if ($this->position === null) {
            $this->position = SubscriberHelper::getWidgetConfig('floating', 'position', 'bottom-right');
        }

        if ($this->showTitle === null) {
            $this->showTitle = SubscriberHelper::getWidgetConfig($this->type, 'showTitle', true);
        }

        if ($this->size === null) {
            $this->size = SubscriberHelper::getWidgetConfig($this->type, 'size', 'md');
        }

        // Register asset bundle
        NewsletterAsset::register($this->getView());
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Early exit if disabled
        if (!SubscriberHelper::isEnabled()) {
            return '';
        }

        // Check if this specific widget type is enabled
        if (!SubscriberHelper::isWidgetEnabled($this->type)) {
            return '';
        }

        // Build CSS classes
        $classes = $this->buildCssClasses();

        // Get widget configuration
        $config = SubscriberHelper::getWidgetConfig($this->type, null, []);

        // Prepare configuration for JavaScript
        $this->registerJsConfig();

        // Render appropriate view based on type
        return $this->render("newsletter-{$this->type}", [
            'widgetId' => $this->_widgetId,
            'classes' => $classes,
            'config' => $config,
            'showTitle' => $this->showTitle,
            'size' => $this->size,
            'position' => $this->position,
        ]);
    }

    /**
     * Build CSS classes for the widget
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['newsletter-widget'];

        // Type
        $classes[] = 'newsletter-widget-' . $this->type;

        // Size
        $classes[] = 'newsletter-widget-size-' . $this->size;

        // Position (for floating type)
        if ($this->type === 'floating') {
            $classes[] = 'newsletter-widget-position-' . $this->position;
        }

        // Custom class
        if (!empty($this->customClass)) {
            $classes[] = $this->customClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Register JavaScript configuration for this widget instance
     *
     * @return void
     */
    protected function registerJsConfig()
    {
        // Merge widget-specific messages with general messages
        $generalMessages = SubscriberHelper::getConfig('messages', []);
        $widgetMessages = SubscriberHelper::getConfig("messages.{$this->type}", []);
        $messages = array_merge($generalMessages, $widgetMessages);

        // Prepare configuration object
        $jsConfig = [
            'messages' => $messages,
            'behavior' => SubscriberHelper::getConfig('behavior', []),
            'styling' => SubscriberHelper::getConfig('styling', []),
            'widgetType' => $this->type,
        ];

        // Register configuration globally for this widget instance
        $this->getView()->registerJs("
            if (typeof window.newsletterConfig === 'undefined') {
                window.newsletterConfig = {};
            }
            window.newsletterConfig['{$this->_widgetId}'] = " . Json::encode($jsConfig) . ";
        ", View::POS_HEAD);
    }
}
