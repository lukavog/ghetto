<?php

namespace app\widgets;

use app\assets\BackgroundAsset;
use app\assets\CanvasAnimationsAsset;
use app\helpers\CanvasAnimationsHelper;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;

/**
 * CanvasAnimationsWidget
 *
 * Background infrastructure supporting Three.js animations, images, and videos.
 * Provides per-page configurable background element.
 *
 * Usage:
 * // Use default configuration
 * echo CanvasAnimationsWidget::widget();
 *
 * // Override route
 * echo CanvasAnimationsWidget::widget(['route' => 'site/about']);
 *
 * // Override config
 * echo CanvasAnimationsWidget::widget(['config' => ['type' => 'image', ...]]);
 */
class CanvasAnimationsWidget extends Widget
{
    /**
     * @var string Route to use for configuration (null = auto-detect)
     */
    public $route;

    /**
     * @var string Additional CSS classes
     */
    public $customClass;

    /**
     * @var string Canvas/element ID override
     */
    public $canvasId;

    /**
     * @var array Configuration override
     */
    public $config;

    /**
     * @var string Current route
     */
    private $_currentRoute;

    /**
     * @var array Page configuration
     */
    private $_pageConfig;

    /**
     * @var string Background type (animation, image, video)
     */
    private $_backgroundType;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        // Check if feature is enabled globally
        if (!CanvasAnimationsHelper::isEnabled()) {
            return;
        }

        // Get current route
        $this->_currentRoute = $this->route ?? CanvasAnimationsHelper::getCurrentRoute();

        // Get page-specific configuration
        $this->_pageConfig = $this->config ?? CanvasAnimationsHelper::getPageConfig($this->_currentRoute);

        // Check if enabled for this specific page
        if (!($this->_pageConfig['enabled'] ?? true)) {
            return;
        }

        // Get background type
        $this->_backgroundType = $this->_pageConfig['type'] ?? 'animation';

        // Register appropriate asset based on type
        if ($this->_backgroundType === 'animation') {
            // Full asset with Three.js for animations
            CanvasAnimationsAsset::register($this->getView());
        } else {
            // CSS-only asset for image/video backgrounds
            BackgroundAsset::register($this->getView());
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Early exit if disabled
        if (!CanvasAnimationsHelper::isEnabled()) {
            return '';
        }

        // Early exit if disabled for this page
        if (!($this->_pageConfig['enabled'] ?? true)) {
            return '';
        }

        // Get element ID
        $elementId = $this->canvasId ?? ($this->_pageConfig['canvasId'] ?? 'background-canvas');

        // Build CSS classes based on type
        $classes = $this->buildCssClasses();

        // Prepare data based on background type
        $viewData = [
            'elementId' => $elementId,
            'classes' => $classes,
            'currentRoute' => $this->_currentRoute,
            'backgroundType' => $this->_backgroundType,
        ];

        // Add type-specific data
        switch ($this->_backgroundType) {
            case 'image':
                $viewData['imageConfig'] = $this->prepareImageConfig();
                $viewData['overlay'] = CanvasAnimationsHelper::getOverlay($this->_currentRoute);
                break;

            case 'video':
                $viewData['videoConfig'] = $this->prepareVideoConfig();
                $viewData['overlay'] = CanvasAnimationsHelper::getOverlay($this->_currentRoute);
                $viewData['mobileDisabled'] = CanvasAnimationsHelper::isVideoMobileDisabled($this->_currentRoute);
                break;

            case 'animation':
            default:
                $viewData['config'] = $this->prepareJsConfig();
                break;
        }

        // Render appropriate element
        return $this->render('canvas-animations', $viewData);
    }

    /**
     * Build CSS classes based on background type
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        // Base class depends on type
        switch ($this->_backgroundType) {
            case 'image':
                $classes = ['background-image'];
                break;
            case 'video':
                $classes = ['background-video'];
                break;
            case 'animation':
            default:
                $classes = ['background-canvas'];
                break;
        }

        // Add custom class from config
        $configClass = $this->_pageConfig['customClass'] ?? '';
        if (!empty($configClass)) {
            $classes[] = $configClass;
        }

        // Add custom class from widget property
        if (!empty($this->customClass)) {
            $classes[] = $this->customClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Prepare image configuration
     *
     * @return array Image config with resolved URLs
     */
    protected function prepareImageConfig()
    {
        $imageConfig = CanvasAnimationsHelper::getImageConfig($this->_currentRoute);

        // Resolve URL aliases for theme-aware values
        if (!empty($imageConfig['src_light'])) {
            $imageConfig['src_light'] = CanvasAnimationsHelper::resolveUrl($imageConfig['src_light']);
        }
        if (!empty($imageConfig['src_dark'])) {
            $imageConfig['src_dark'] = CanvasAnimationsHelper::resolveUrl($imageConfig['src_dark']);
        }

        // Resolve URL alias for current src
        if (!empty($imageConfig['src'])) {
            $imageConfig['src'] = CanvasAnimationsHelper::resolveUrl($imageConfig['src']);
        }

        return $imageConfig;
    }

    /**
     * Prepare video configuration
     *
     * @return array Video config with resolved URLs
     */
    protected function prepareVideoConfig()
    {
        $videoConfig = CanvasAnimationsHelper::getVideoConfig($this->_currentRoute);

        // Resolve URL aliases for theme-aware src
        if (!empty($videoConfig['src_light'])) {
            $videoConfig['src_light'] = CanvasAnimationsHelper::resolveUrl($videoConfig['src_light']);
        }
        if (!empty($videoConfig['src_dark'])) {
            $videoConfig['src_dark'] = CanvasAnimationsHelper::resolveUrl($videoConfig['src_dark']);
        }

        // Resolve URL aliases for theme-aware poster
        if (!empty($videoConfig['poster_light'])) {
            $videoConfig['poster_light'] = CanvasAnimationsHelper::resolveUrl($videoConfig['poster_light']);
        }
        if (!empty($videoConfig['poster_dark'])) {
            $videoConfig['poster_dark'] = CanvasAnimationsHelper::resolveUrl($videoConfig['poster_dark']);
        }

        // Resolve URL aliases for current values
        if (!empty($videoConfig['src'])) {
            $videoConfig['src'] = CanvasAnimationsHelper::resolveUrl($videoConfig['src']);
        }
        if (!empty($videoConfig['poster'])) {
            $videoConfig['poster'] = CanvasAnimationsHelper::resolveUrl($videoConfig['poster']);
        }

        return $videoConfig;
    }

    /**
     * Prepare configuration for JavaScript (animation type)
     *
     * @return string JSON-encoded configuration
     */
    protected function prepareJsConfig()
    {
        // Remove internal keys that aren't needed in JS
        $config = $this->_pageConfig;
        unset($config['canvasId']);
        unset($config['customClass']);
        unset($config['enabled']);
        unset($config['type']);
        unset($config['image']);
        unset($config['video']);

        return Json::encode($config);
    }
}
