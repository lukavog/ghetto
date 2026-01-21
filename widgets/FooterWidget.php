<?php

namespace app\widgets;

use app\assets\FooterAsset;
use app\helpers\FooterHelper;
use yii\base\Widget;

/**
 * FooterWidget
 *
 * Configurable footer widget with columns, social links, and copyright
 *
 * Usage:
 * // Use default configuration from params.php
 * <?php echo FooterWidget::widget() ?>
 *
 * // Override configuration
 * <?php echo FooterWidget::widget([
 *     'showCopyright' => true,
 * ]) ?>
 */
class FooterWidget extends Widget
{
    /**
     * @var bool Show copyright section
     */
    public $showCopyright;

    /**
     * @var bool Show social links
     */
    public $showSocial;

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
        if (!FooterHelper::isEnabled()) {
            return;
        }

        // Generate unique ID for this instance
        $this->_widgetId = FooterHelper::generateWidgetId();

        // Load defaults from config if not set
        if ($this->showCopyright === null) {
            $this->showCopyright = FooterHelper::getCopyrightConfig('enabled', true);
        }
        if ($this->showSocial === null) {
            $this->showSocial = FooterHelper::getSocialConfig('enabled', false);
        }

        // Register footer assets
        FooterAsset::register($this->getView());
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Check if feature is enabled
        if (!FooterHelper::isEnabled()) {
            return '';
        }

        // Get configuration
        $columns = FooterHelper::getColumnsConfig();
        $columnWidths = FooterHelper::getColumnWidths();
        $containerClass = FooterHelper::getContainerClass();
        $footerCssClasses = FooterHelper::getFooterCssClasses();
        $copyrightText = FooterHelper::getCopyrightText();
        $copyrightConfig = FooterHelper::getCopyrightConfig();
        $socialLinks = FooterHelper::getSocialLinks();
        $socialConfig = FooterHelper::getSocialConfig();

        // Get glassmorphism inline styles (for dynamic values)
        $glassmorphismStyles = FooterHelper::getGlassmorphismStyles();

        // Render footer view
        return $this->render('footer', [
            'widgetId' => $this->_widgetId,
            'classes' => $footerCssClasses,
            'containerClass' => $containerClass,
            'columns' => $columns,
            'columnWidths' => $columnWidths,
            'showCopyright' => $this->showCopyright,
            'copyrightText' => $copyrightText,
            'copyrightConfig' => $copyrightConfig,
            'showSocial' => $this->showSocial,
            'socialLinks' => $socialLinks,
            'socialConfig' => $socialConfig,
            'glassmorphismStyles' => $glassmorphismStyles,
        ]);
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
