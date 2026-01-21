<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use app\helpers\PricingHelper;
use app\helpers\T;
use app\models\PricingPlan;

/**
 * PricingWidget
 *
 * Displays pricing plans in various layouts.
 *
 * Usage:
 *   // Default cards layout
 *   <?php echo PricingWidget::widget() ?>
 *
 *   // Table comparison layout
 *   <?php echo PricingWidget::widget(['layout' => 'table']) ?>
 *
 *   // With section title
 *   <?php echo PricingWidget::widget(['title' => 'Choose Your Plan', 'subtitle' => 'Simple pricing']) ?>
 */
class PricingWidget extends Widget
{
    /**
     * @var string Layout type: 'cards', 'table', 'minimal'
     */
    public $layout = 'cards';

    /**
     * @var string|null Section title
     */
    public $title;

    /**
     * @var string|null Section subtitle
     */
    public $subtitle;

    /**
     * @var bool Show billing period toggle
     */
    public $showBillingToggle;

    /**
     * @var string Additional CSS class
     */
    public $customClass = '';

    /**
     * @var PricingPlan[]|null Custom plans array (overrides query)
     */
    public $plans;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if ($this->showBillingToggle === null) {
            $this->showBillingToggle = PricingHelper::showBillingToggle();
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (!PricingHelper::isEnabled()) {
            return '';
        }

        // Get plans
        $plans = $this->plans ?? PricingHelper::getAll();

        if (empty($plans)) {
            return '';
        }

        // Register CSS
        $this->registerCss();

        // Build HTML
        return $this->renderWidget($plans);
    }

    /**
     * Render the widget
     *
     * @param PricingPlan[] $plans
     * @return string
     */
    protected function renderWidget($plans)
    {
        $output = '';

        // Widget container
        $classes = ['pricing-widget', 'pricing-layout-' . $this->layout];
        if (!empty($this->customClass)) {
            $classes[] = $this->customClass;
        }

        $output .= Html::beginTag('div', ['class' => implode(' ', $classes)]);

            // Title section
            if (!empty($this->title) || !empty($this->subtitle)) {
                $output .= Html::beginTag('div', ['class' => 'pricing-header text-center mb-5']);
                    if (!empty($this->title)) {
                        $output .= Html::tag('h2', Html::encode(T::t($this->title)), ['class' => 'pricing-title display-5 fw-bold']);
                    }
                    if (!empty($this->subtitle)) {
                        $output .= Html::tag('p', Html::encode(T::t($this->subtitle)), ['class' => 'pricing-subtitle text-muted lead']);
                    }
                $output .= Html::endTag('div');
            }

            // Render based on layout
            switch ($this->layout) {
                case 'table':
                    $output .= $this->renderTable($plans);
                    break;
                case 'minimal':
                    $output .= $this->renderMinimal($plans);
                    break;
                case 'cards':
                default:
                    $output .= $this->renderCards($plans);
                    break;
            }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render cards layout
     *
     * @param PricingPlan[] $plans
     * @return string
     */
    protected function renderCards($plans)
    {
        $count = count($plans);
        $colClass = $this->getColumnClass($count);
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'row g-4 justify-content-center']);

        foreach ($plans as $plan) {
            $cardClasses = ['card', 'h-100', 'pricing-card'];
            if ($plan->is_featured || $plan->is_popular) {
                $cardClasses[] = 'pricing-card-featured';
                $cardClasses[] = 'border-primary';
                $cardClasses[] = 'shadow-lg';
            } else {
                $cardClasses[] = 'shadow-sm';
            }

            $output .= Html::beginTag('div', ['class' => $colClass]);
                $output .= Html::beginTag('div', ['class' => implode(' ', $cardClasses)]);

                    // Popular badge
                    if ($plan->is_popular) {
                        $output .= Html::tag('div',
                            Html::tag('span', T::t('Most Popular'), ['class' => 'badge bg-primary']),
                            ['class' => 'pricing-badge text-center py-2']
                        );
                    }

                    // Card header
                    $output .= Html::beginTag('div', ['class' => 'card-header text-center py-4 bg-transparent']);
                        $output .= Html::tag('h3', Html::encode($plan->name), ['class' => 'h4 mb-2']);
                        if ($plan->description) {
                            $output .= Html::tag('p', Html::encode($plan->description), ['class' => 'text-muted small mb-0']);
                        }
                    $output .= Html::endTag('div');

                    // Card body - Price
                    $output .= Html::beginTag('div', ['class' => 'card-body text-center']);
                        $output .= Html::beginTag('div', ['class' => 'pricing-price mb-4']);
                            if ($plan->isCustomPricing()) {
                                $output .= Html::tag('span', T::t('Custom'), ['class' => 'display-5 fw-bold']);
                            } else {
                                $output .= Html::tag('span', $plan->getFormattedPrice(), ['class' => 'display-5 fw-bold']);
                                $output .= Html::tag('span', $plan->getBillingPeriodSuffix(), ['class' => 'text-muted']);
                            }
                        $output .= Html::endTag('div');

                        // Features list
                        $features = $plan->getFeaturesArray();
                        if (!empty($features)) {
                            $output .= Html::beginTag('ul', ['class' => 'list-unstyled pricing-features mb-4']);
                            foreach ($features as $feature) {
                                $output .= Html::tag('li',
                                    Html::tag('i', '', ['class' => 'fas fa-check text-success me-2']) .
                                    Html::encode(T::t($feature)),
                                    ['class' => 'py-2 border-bottom']
                                );
                            }
                            $output .= Html::endTag('ul');
                        }
                    $output .= Html::endTag('div');

                    // Card footer - CTA
                    $output .= Html::beginTag('div', ['class' => 'card-footer bg-transparent border-0 pb-4 text-center']);
                        $btnClass = ($plan->is_featured || $plan->is_popular) ? 'btn-primary' : 'btn-outline-primary';
                        $output .= Html::a(
                            Html::encode($plan->getCtaButtonText()),
                            $plan->getCtaButtonUrl(),
                            ['class' => 'btn ' . $btnClass . ' btn-lg w-100']
                        );
                    $output .= Html::endTag('div');

                $output .= Html::endTag('div');
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render comparison table layout
     *
     * @param PricingPlan[] $plans
     * @return string
     */
    protected function renderTable($plans)
    {
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'table-responsive']);
            $output .= Html::beginTag('table', ['class' => 'table table-bordered pricing-table']);

                // Header row with plan names
                $output .= Html::beginTag('thead');
                    $output .= Html::beginTag('tr');
                        $output .= Html::tag('th', '', ['class' => 'bg-light']);
                        foreach ($plans as $plan) {
                            $thClass = ($plan->is_featured || $plan->is_popular) ? 'bg-primary text-white' : 'bg-light';
                            $content = Html::tag('h5', Html::encode($plan->name), ['class' => 'mb-1']);
                            if ($plan->is_popular) {
                                $content .= Html::tag('span', T::t('Most Popular'), ['class' => 'badge bg-warning text-dark']);
                            }
                            $output .= Html::tag('th', $content, ['class' => $thClass . ' text-center']);
                        }
                    $output .= Html::endTag('tr');

                    // Price row
                    $output .= Html::beginTag('tr');
                        $output .= Html::tag('th', T::t('Price'), ['class' => 'bg-light']);
                        foreach ($plans as $plan) {
                            $priceHtml = $plan->isCustomPricing()
                                ? Html::tag('strong', T::t('Contact Us'))
                                : Html::tag('strong', $plan->getFormattedPrice()) . Html::tag('small', $plan->getBillingPeriodSuffix(), ['class' => 'text-muted']);
                            $output .= Html::tag('td', $priceHtml, ['class' => 'text-center align-middle']);
                        }
                    $output .= Html::endTag('tr');
                $output .= Html::endTag('thead');

                // Collect all unique features
                $allFeatures = [];
                foreach ($plans as $plan) {
                    foreach ($plan->getFeaturesArray() as $feature) {
                        if (!in_array($feature, $allFeatures)) {
                            $allFeatures[] = $feature;
                        }
                    }
                }

                // Feature rows
                $output .= Html::beginTag('tbody');
                foreach ($allFeatures as $feature) {
                    $output .= Html::beginTag('tr');
                        $output .= Html::tag('td', Html::encode(T::t($feature)));
                        foreach ($plans as $plan) {
                            $hasFeature = in_array($feature, $plan->getFeaturesArray());
                            $icon = $hasFeature
                                ? Html::tag('i', '', ['class' => 'fas fa-check text-success'])
                                : Html::tag('i', '', ['class' => 'fas fa-times text-muted']);
                            $output .= Html::tag('td', $icon, ['class' => 'text-center']);
                        }
                    $output .= Html::endTag('tr');
                }
                $output .= Html::endTag('tbody');

                // CTA row
                $output .= Html::beginTag('tfoot');
                    $output .= Html::beginTag('tr');
                        $output .= Html::tag('td', '', ['class' => 'bg-light']);
                        foreach ($plans as $plan) {
                            $btnClass = ($plan->is_featured || $plan->is_popular) ? 'btn-primary' : 'btn-outline-primary';
                            $btn = Html::a($plan->getCtaButtonText(), $plan->getCtaButtonUrl(), ['class' => 'btn ' . $btnClass]);
                            $output .= Html::tag('td', $btn, ['class' => 'text-center bg-light']);
                        }
                    $output .= Html::endTag('tr');
                $output .= Html::endTag('tfoot');

            $output .= Html::endTag('table');
        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Render minimal layout
     *
     * @param PricingPlan[] $plans
     * @return string
     */
    protected function renderMinimal($plans)
    {
        $output = '';

        $output .= Html::beginTag('div', ['class' => 'row g-4 justify-content-center']);

        foreach ($plans as $plan) {
            $output .= Html::beginTag('div', ['class' => 'col-md-4']);
                $output .= Html::beginTag('div', ['class' => 'text-center p-4']);

                    $output .= Html::tag('h4', Html::encode($plan->name), ['class' => 'mb-3']);

                    if ($plan->isCustomPricing()) {
                        $output .= Html::tag('div', T::t('Custom'), ['class' => 'h2 mb-3']);
                    } else {
                        $output .= Html::tag('div',
                            $plan->getFormattedPrice() . Html::tag('small', $plan->getBillingPeriodSuffix(), ['class' => 'text-muted']),
                            ['class' => 'h2 mb-3']
                        );
                    }

                    $btnClass = ($plan->is_featured || $plan->is_popular) ? 'btn-primary' : 'btn-outline-primary';
                    $output .= Html::a($plan->getCtaButtonText(), $plan->getCtaButtonUrl(), ['class' => 'btn ' . $btnClass]);

                $output .= Html::endTag('div');
            $output .= Html::endTag('div');
        }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Get Bootstrap column class based on plan count
     *
     * @param int $count
     * @return string
     */
    protected function getColumnClass($count)
    {
        $map = [
            1 => 'col-md-6 col-lg-4',
            2 => 'col-md-6',
            3 => 'col-md-6 col-lg-4',
            4 => 'col-md-6 col-lg-3',
        ];

        return $map[$count] ?? 'col-md-6 col-lg-4';
    }

    /**
     * Register widget CSS
     */
    protected function registerCss()
    {
        $css = <<<CSS
/* Pricing Widget */
.pricing-widget {
    padding: 3rem 0;
}

.pricing-card {
    border-radius: 1rem;
    transition: transform 0.2s, box-shadow 0.2s;
    overflow: hidden;
}

.pricing-card:hover {
    transform: translateY(-5px);
}

.pricing-card-featured {
    border-width: 2px;
    position: relative;
}

.pricing-badge {
    background: var(--bs-primary);
}

.pricing-price {
    padding: 1rem 0;
}

.pricing-features li {
    font-size: 0.95rem;
}

.pricing-features li:last-child {
    border-bottom: none !important;
}

/* Table layout */
.pricing-table th,
.pricing-table td {
    vertical-align: middle;
    padding: 1rem;
}

.pricing-table thead th {
    min-width: 150px;
}

/* Dark mode */
[data-theme="dark"] .pricing-card {
    background: var(--bs-dark);
}

[data-theme="dark"] .pricing-table {
    --bs-table-bg: var(--bs-dark);
}

/* Responsive */
@media (max-width: 768px) {
    .pricing-layout-table .table {
        font-size: 0.875rem;
    }

    .pricing-price .display-5 {
        font-size: 2rem;
    }
}
CSS;

        $this->getView()->registerCss($css);
    }
}
