<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use app\helpers\ScrollNavigationHelper;
use app\helpers\T;

/**
 * SectionNavigationWidget
 *
 * Renders section navigation controls (dots, arrows) for navigating page sections.
 *
 * Usage:
 *   <?php echo SectionNavigationWidget::widget() ?>
 *   <?php echo SectionNavigationWidget::widget(['position' => 'left']) ?>
 *   <?php echo SectionNavigationWidget::widget(['showDots' => false, 'showArrows' => true]) ?>
 *
 * Section Markup:
 *   <section data-section="Hero">...</section>
 *   <section data-section="Features">...</section>
 */
class SectionNavigationWidget extends Widget
{
    /**
     * @var string|null Override position (none, left, right)
     */
    public $position = null;

    /**
     * @var string|null Override size (small, medium, large)
     */
    public $size = null;

    /**
     * @var bool|null Override showDots
     */
    public $showDots = null;

    /**
     * @var bool|null Override showArrows
     */
    public $showArrows = null;

    /**
     * @var bool|null Override showLabels
     */
    public $showLabels = null;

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

        if (!ScrollNavigationHelper::isSectionNavEnabled() && !$this->forceShow) {
            $this->enabled = false;
            return;
        }

        // Check if position is 'none'
        $position = $this->position ?? ScrollNavigationHelper::getSectionNavConfig('position', 'right');
        if ($position === 'none') {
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
        return $this->renderNavigation();
    }

    /**
     * Render the section navigation
     *
     * @return string
     */
    protected function renderNavigation()
    {
        $ariaLabel = T::t(ScrollNavigationHelper::getSectionNavConfig('ariaLabel', 'Navigate sections'));
        $zIndex = ScrollNavigationHelper::getSectionNavConfig('zIndex', 9997);
        $showDots = $this->showDots ?? ScrollNavigationHelper::getSectionNavConfig('showDots', true);
        $showArrows = $this->showArrows ?? ScrollNavigationHelper::getSectionNavConfig('showArrows', true);
        $showLabels = $this->showLabels ?? ScrollNavigationHelper::getSectionNavConfig('showLabels', false);

        // Mobile configuration
        $mobileConfig = ScrollNavigationHelper::getSectionNavMobileConfig();

        $options = [
            'position' => $this->position,
            'size' => $this->size,
            'customClass' => $this->cssClass,
        ];

        $cssClasses = ScrollNavigationHelper::buildSectionNavClasses($options);

        if ($showLabels) {
            $cssClasses .= ' show-labels';
        }

        // Add mobile-specific classes
        if ($mobileConfig['enabled']) {
            $cssClasses .= ' section-nav-mobile-enabled';
            $cssClasses .= ' section-nav-mobile-position-' . $mobileConfig['position'];
            if ($mobileConfig['compact']) {
                $cssClasses .= ' section-nav-mobile-compact';
            }
        }

        $content = '';

        // Up arrow
        if ($showArrows) {
            $content .= Html::button(
                Html::tag('i', '', ['class' => 'fas fa-chevron-up']),
                [
                    'class' => 'section-nav-arrow section-nav-up',
                    'type' => 'button',
                    'aria-label' => T::t('Previous section'),
                    'title' => T::t('Previous section'),
                    'disabled' => true,
                ]
            );
        }

        // Dots container (populated by JS)
        if ($showDots) {
            $content .= Html::tag('div', '', ['class' => 'section-nav-dots']);
        }

        // Down arrow
        if ($showArrows) {
            $content .= Html::button(
                Html::tag('i', '', ['class' => 'fas fa-chevron-down']),
                [
                    'class' => 'section-nav-arrow section-nav-down',
                    'type' => 'button',
                    'aria-label' => T::t('Next section'),
                    'title' => T::t('Next section'),
                ]
            );
        }

        // Build inline styles
        $styles = "z-index: {$zIndex};";
        if ($mobileConfig['enabled']) {
            $styles .= ' ' . ScrollNavigationHelper::getSectionNavMobileStyles();
        }

        return Html::tag('nav', $content, [
            'class' => $cssClasses,
            'id' => 'section-nav',
            'aria-label' => $ariaLabel,
            'style' => $styles,
        ]);
    }

    /**
     * Register JavaScript and CSS assets
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // Register CSS (shared with scroll-to-top)
        $view->registerCssFile('@web/css/scroll-navigation.css', [
            'depends' => [\yii\bootstrap5\BootstrapAsset::class],
        ]);

        // Register JS
        $view->registerJsFile('@web/js/scroll-navigation.js', [
            'depends' => [\yii\web\YiiAsset::class],
        ]);

        // Initialize with configuration
        $config = Json::htmlEncode(ScrollNavigationHelper::getSectionNavClientConfig());
        $view->registerJs("
            if (typeof ScrollNavigation !== 'undefined') {
                ScrollNavigation.initSectionNav({$config});
            }
        ", \yii\web\View::POS_READY);
    }
}
