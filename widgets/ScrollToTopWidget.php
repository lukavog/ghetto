<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use app\helpers\ScrollNavigationHelper;
use app\helpers\T;

/**
 * ScrollToTopWidget
 *
 * Renders a floating scroll-to-top button with configurable position and appearance.
 *
 * Usage:
 *   <?php echo ScrollToTopWidget::widget() ?>
 *   <?php echo ScrollToTopWidget::widget(['position' => 'bottom-left']) ?>
 *   <?php echo ScrollToTopWidget::widget(['size' => 'large', 'shape' => 'rounded']) ?>
 */
class ScrollToTopWidget extends Widget
{
    /**
     * @var string|null Override position (bottom-right, bottom-left, top-right, top-left)
     */
    public $position = null;

    /**
     * @var string|null Override size (small, medium, large)
     */
    public $size = null;

    /**
     * @var string|null Override shape (circle, rounded, square)
     */
    public $shape = null;

    /**
     * @var string|null Override icon class
     */
    public $icon = null;

    /**
     * @var string Additional CSS class
     */
    public $cssClass = '';

    /**
     * @var bool Force show even if feature is disabled
     */
    public $forceShow = false;

    /**
     * @var bool Whether widget is enabled
     */
    protected $enabled = true;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        if (!ScrollNavigationHelper::isScrollToTopEnabled() && !$this->forceShow) {
            $this->enabled = false;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        if (!$this->enabled) {
            return '';
        }

        $this->registerAssets();
        return $this->renderButton();
    }

    /**
     * Render the scroll-to-top button
     *
     * @return string
     */
    protected function renderButton()
    {
        $icon = $this->icon ?? ScrollNavigationHelper::getScrollToTopConfig('icon', 'fas fa-chevron-up');
        $ariaLabel = T::t(ScrollNavigationHelper::getScrollToTopConfig('ariaLabel', 'Scroll to top'));
        $zIndex = ScrollNavigationHelper::getScrollToTopConfig('zIndex', 9998);

        $options = [
            'position' => $this->position,
            'size' => $this->size,
            'shape' => $this->shape,
            'customClass' => $this->cssClass,
        ];

        $cssClasses = ScrollNavigationHelper::buildScrollToTopClasses($options);

        return Html::button(
            Html::tag('i', '', ['class' => $icon]),
            [
                'class' => $cssClasses,
                'id' => 'scroll-to-top-btn',
                'type' => 'button',
                'aria-label' => $ariaLabel,
                'title' => $ariaLabel,
                'style' => "z-index: {$zIndex};",
            ]
        );
    }

    /**
     * Register JavaScript and CSS assets
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // Register CSS
        $view->registerCssFile('@web/css/scroll-navigation.css', [
            'depends' => [\yii\bootstrap5\BootstrapAsset::class],
        ]);

        // Register JS
        $view->registerJsFile('@web/js/scroll-navigation.js', [
            'depends' => [\yii\web\YiiAsset::class],
        ]);

        // Initialize with configuration
        $config = Json::htmlEncode(ScrollNavigationHelper::getScrollToTopClientConfig());
        $view->registerJs("
            if (typeof ScrollNavigation !== 'undefined') {
                ScrollNavigation.initScrollToTop({$config});
            }
        ", \yii\web\View::POS_READY);
    }
}
