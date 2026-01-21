<?php

/** @var yii\web\View $this */
/** @var array $widget */
/** @var string $widgetId */
/** @var array $allWidgets */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;
use app\widgets\ThemeWidget;
use app\widgets\LanguageWidget;
use app\widgets\ScrollToTopWidget;
use app\widgets\PricingWidget;
use app\widgets\TestimonialWidget;
use app\widgets\NewsletterWidget;
use app\widgets\ContentWidget;
use app\widgets\EventWidget;
use app\widgets\AttachmentsWidget;
use app\widgets\SectionNavigationWidget;
use app\widgets\NotificationBellWidget;
use app\widgets\CookieConsentWidget;
use app\widgets\CanvasAnimationsWidget;
use app\widgets\SeatMapWidget;

$this->title = $widget['title'];
SeoHelper::setTitle($this->title);
SeoHelper::setDescription($widget['description']);
$this->params['breadcrumbs'][] = ['label' => T::t('Widgets'), 'url' => ['/widget/theme']];
$this->params['breadcrumbs'][] = $this->title;

// Group widgets by category for sidebar
$categories = [];
foreach ($allWidgets as $id => $w) {
    $cat = $w['category'];
    if (!isset($categories[$cat])) {
        $categories[$cat] = [];
    }
    $categories[$cat][$id] = $w;
}

// Widget class mapping
$widgetClasses = [
    'ThemeWidget' => ThemeWidget::class,
    'LanguageWidget' => LanguageWidget::class,
    'ScrollToTopWidget' => ScrollToTopWidget::class,
    'PricingWidget' => PricingWidget::class,
    'TestimonialWidget' => TestimonialWidget::class,
    'NewsletterWidget' => NewsletterWidget::class,
    'ContentWidget' => ContentWidget::class,
    'EventWidget' => EventWidget::class,
    'AttachmentsWidget' => AttachmentsWidget::class,
    'SectionNavigationWidget' => SectionNavigationWidget::class,
    'NotificationBellWidget' => NotificationBellWidget::class,
    'CookieConsentWidget' => CookieConsentWidget::class,
    'CanvasAnimationsWidget' => CanvasAnimationsWidget::class,
    'SeatMapWidget' => SeatMapWidget::class,
];

// Check if widget's feature is enabled
$featureEnabled = true;
if (!empty($widget['feature'])) {
    $featureEnabled = Yii::$app->params['features'][$widget['feature']] ?? false;
}
?>
<?php
echo Html::beginTag('div', ['class' => 'site-widget']);
    echo Html::beginTag('div', ['class' => 'container py-4']);
        echo Html::beginTag('div', ['class' => 'row']);

            // Sidebar Navigation
            echo Html::beginTag('div', ['class' => 'col-lg-3 mb-4']);
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm sticky-top', 'style' => 'top: 100px; z-index: 1;']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h6', T::t('Widget Demos'), ['class' => 'text-uppercase text-muted mb-3 small']);

                        foreach ($categories as $categoryName => $categoryWidgets) {
                            echo Html::tag('div', Html::encode(T::t($categoryName)), ['class' => 'fw-bold small text-primary-brand mb-2 mt-3']);
                            echo Html::beginTag('nav', ['class' => 'nav flex-column']);
                            foreach ($categoryWidgets as $id => $w) {
                                $isActive = ($id === $widgetId) ? ' active fw-bold text-primary-brand' : ' text-link';
                                echo Html::a(
                                    '<i class="' . $w['icon'] . ' me-2"></i>' . Html::encode(T::t($w['title'])),
                                    ['/widget/' . $id],
                                    ['class' => 'nav-link py-1 small' . $isActive]
                                );
                            }
                            echo Html::endTag('nav');
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Main Content
            echo Html::beginTag('div', ['class' => 'col-lg-9']);

                // Hero Section
                echo Html::beginTag('div', ['class' => 'mb-5']);
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-start mb-3']);
                        echo Html::beginTag('div', ['class' => 'd-flex align-items-center']);
                            echo Html::tag('span', '<i class="' . $widget['icon'] . ' fa-2x text-primary-brand"></i>', ['class' => 'me-3']);
                            echo Html::beginTag('div');
                                echo Html::tag('span', Html::encode(T::t($widget['category'])), ['class' => 'badge bg-primary mb-1']);
                                echo Html::tag('h1', Html::encode(T::t($widget['title'])), ['class' => 'h2 mb-0']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                        if (!empty($widget['featurePage'])) {
                            echo Html::a(
                                '<i class="fas fa-book me-2"></i>' . T::t('Feature Docs'),
                                ['/site/feature', 'id' => $widget['featurePage']],
                                ['class' => 'btn btn-outline-primary']
                            );
                        }
                    echo Html::endTag('div');
                    echo Html::tag('p', Html::encode(T::t($widget['description'])), ['class' => 'lead text-muted']);
                echo Html::endTag('div');

                // Feature Status Alert
                if (!$featureEnabled) {
                    echo Html::beginTag('div', ['class' => 'alert alert-warning border-0 shadow-sm mb-4']);
                        echo Html::beginTag('div', ['class' => 'd-flex']);
                            echo Html::tag('div', '<i class="fas fa-exclamation-triangle me-2"></i>', ['class' => 'flex-shrink-0']);
                            echo Html::beginTag('div');
                                echo Html::tag('strong', T::t('Feature Disabled'));
                                echo Html::tag('p', T::t('The {feature} feature is currently disabled. Enable it in params.php to see live demos.', ['feature' => $widget['feature']]), ['class' => 'mb-0 mt-1']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                }

                // Demo Sections
                if (!empty($widget['demos'])) {
                    foreach ($widget['demos'] as $index => $demo) {
                        echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm mb-4']);
                            echo Html::beginTag('div', ['class' => 'card-header bg-light border-0']);
                                echo Html::tag('h3', Html::encode(T::t($demo['title'])), ['class' => 'h5 mb-0']);
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'card-body']);
                                // Description
                                if (!empty($demo['description'])) {
                                    echo Html::tag('p', Html::encode(T::t($demo['description'])), ['class' => 'text-muted mb-3']);
                                }

                                // Note/Warning
                                if (!empty($demo['note'])) {
                                    echo Html::beginTag('div', ['class' => 'alert alert-info py-2 mb-3']);
                                        echo Html::tag('small', '<i class="fas fa-info-circle me-1"></i> ' . Html::encode(T::t($demo['note'])));
                                    echo Html::endTag('div');
                                }

                                // Code Example
                                echo Html::tag('h6', T::t('Code'), ['class' => 'text-muted mb-2']);
                                echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded mb-3']);
                                    echo Html::tag('code', Html::encode($demo['code']), ['class' => 'small']);
                                echo Html::endTag('div');

                                // Live Demo
                                echo Html::tag('h6', T::t('Live Demo'), ['class' => 'text-muted mb-2']);
                                echo Html::beginTag('div', ['class' => 'border rounded p-3 bg-body-secondary']);
                                    if ($featureEnabled && isset($widgetClasses[$widget['widget']])) {
                                        $widgetClass = $widgetClasses[$widget['widget']];
                                        $config = $demo['config'];

                                        // Special handling for widgets that need data or context
                                        $canRender = true;
                                        $skipMessage = null;

                                        // Skip certain widgets that need specific context
                                        if ($widget['widget'] === 'NotificationBellWidget' && Yii::$app->user->isGuest) {
                                            $canRender = false;
                                            $skipMessage = T::t('Login required to see this widget.');
                                        } elseif ($widget['widget'] === 'SeatMapWidget') {
                                            $canRender = false;
                                            $skipMessage = T::t('Requires an event with seat layout. See event registration pages for live example.');
                                        } elseif ($widget['widget'] === 'AttachmentsWidget') {
                                            $canRender = false;
                                            $skipMessage = T::t('Requires an entity with attachments. See content or event pages for live example.');
                                        } elseif ($widget['widget'] === 'CookieConsentWidget') {
                                            // Only show the first demo to avoid multiple banners
                                            if ($index > 0) {
                                                $canRender = false;
                                                $skipMessage = T::t('Additional cookie consent demos hidden to prevent multiple banners.');
                                            }
                                        } elseif ($widget['widget'] === 'CanvasAnimationsWidget') {
                                            $canRender = false;
                                            $skipMessage = T::t('Background animations render behind page content. See homepage for live example.');
                                        } elseif ($widget['widget'] === 'SectionNavigationWidget') {
                                            $canRender = false;
                                            $skipMessage = T::t('Section navigation requires page sections with data-section attributes. See landing pages for live example.');
                                        }

                                        if ($canRender) {
                                            try {
                                                echo $widgetClass::widget($config);
                                            } catch (\Exception $e) {
                                                echo Html::tag('p', T::t('Could not render widget: {error}', ['error' => $e->getMessage()]), ['class' => 'text-muted mb-0']);
                                            }
                                        } else {
                                            echo Html::tag('p', $skipMessage, ['class' => 'text-muted mb-0 fst-italic']);
                                        }
                                    } else {
                                        echo Html::tag('p', T::t('Enable the feature to see live demo.'), ['class' => 'text-muted mb-0 fst-italic']);
                                    }
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    }
                }

                // Configuration Options Table
                if (!empty($widget['options'])) {
                    echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm mb-4']);
                        echo Html::beginTag('div', ['class' => 'card-header bg-light border-0']);
                            echo Html::tag('h3', T::t('Configuration Options'), ['class' => 'h5 mb-0']);
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'card-body p-0']);
                            echo Html::beginTag('div', ['class' => 'table-responsive']);
                                echo Html::beginTag('table', ['class' => 'table table-striped mb-0']);
                                    echo Html::beginTag('thead', ['class' => 'table-light']);
                                        echo Html::beginTag('tr');
                                            echo Html::tag('th', T::t('Option'), ['class' => 'ps-3']);
                                            echo Html::tag('th', T::t('Type'));
                                            echo Html::tag('th', T::t('Default'));
                                            echo Html::tag('th', T::t('Description'), ['class' => 'pe-3']);
                                        echo Html::endTag('tr');
                                    echo Html::endTag('thead');
                                    echo Html::beginTag('tbody');
                                        foreach ($widget['options'] as $option) {
                                            echo Html::beginTag('tr');
                                                echo Html::tag('td', Html::tag('code', Html::encode($option['name'])), ['class' => 'ps-3']);
                                                echo Html::tag('td', Html::tag('span', Html::encode($option['type']), ['class' => 'badge bg-secondary']));
                                                echo Html::tag('td', Html::tag('code', Html::encode($option['default']), ['class' => 'small']));
                                                echo Html::tag('td', Html::encode(T::t($option['description'])), ['class' => 'pe-3 small']);
                                            echo Html::endTag('tr');
                                        }
                                    echo Html::endTag('tbody');
                                echo Html::endTag('table');
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                }

                // Navigation
                echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mt-5 pt-4 border-top']);
                    // Previous widget
                    $widgetIds = array_keys($allWidgets);
                    $currentIndex = array_search($widgetId, $widgetIds);
                    $prevId = $currentIndex > 0 ? $widgetIds[$currentIndex - 1] : null;
                    $nextId = $currentIndex < count($widgetIds) - 1 ? $widgetIds[$currentIndex + 1] : null;

                    if ($prevId) {
                        echo Html::a(
                            '<i class="fas fa-arrow-left me-2"></i><i class="' . $allWidgets[$prevId]['icon'] . ' me-1"></i> ' . Html::encode($allWidgets[$prevId]['title']),
                            ['/widget/' . $prevId],
                            ['class' => 'btn btn-outline-secondary']
                        );
                    } else {
                        echo Html::tag('div');
                    }

                    // Feature docs link (center)
                    if (!empty($widget['featurePage'])) {
                        echo Html::a(
                            '<i class="fas fa-book me-2"></i>' . T::t('Feature Docs'),
                            ['/site/feature', 'id' => $widget['featurePage']],
                            ['class' => 'btn btn-brand-primary']
                        );
                    }

                    if ($nextId) {
                        echo Html::a(
                            Html::encode($allWidgets[$nextId]['title']) . ' <i class="' . $allWidgets[$nextId]['icon'] . ' ms-1"></i> <i class="fas fa-arrow-right ms-2"></i>',
                            ['/widget/' . $nextId],
                            ['class' => 'btn btn-outline-secondary']
                        );
                    } else {
                        echo Html::tag('div');
                    }
                echo Html::endTag('div');

            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');
echo Html::endTag('div');
?>
