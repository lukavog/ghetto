<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Background Image Demo');
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Demonstration of the background image feature with theme-aware support'));
$this->params['breadcrumbs'][] = ['label' => T::t('Bg'), 'url' => '#'];
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'site-bg-image']);
    echo Html::beginTag('div', ['class' => 'container py-5']);

        // Hero Section
        echo Html::beginTag('div', ['class' => 'text-center mb-5']);
            echo Html::tag('span', T::t('Background Demo'), ['class' => 'badge badge-accent mb-3 px-3 py-2']);
            echo Html::tag('h1', T::t('Background Image'), ['class' => 'display-4 fw-bold mb-3']);
            echo Html::tag('p', T::t('This page demonstrates the background image feature with theme-aware support. Toggle between light and dark themes to see different background images.'), ['class' => 'lead text-muted mx-auto', 'style' => 'max-width: 700px;']);
        echo Html::endTag('div');

        // Feature Cards
        echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

            // Theme-Aware
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '', ['class' => 'display-5 mb-3 fas fa-palette']);
                        echo Html::tag('h3', T::t('Theme-Aware'), ['class' => 'h5 mb-3']);
                        echo Html::tag('p', T::t('Different images can be set for light and dark themes. The background automatically switches when you change the theme.'), ['class' => 'text-muted small mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Fixed Position
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '', ['class' => 'display-5 mb-3 fas fa-thumbtack']);
                        echo Html::tag('h3', T::t('Fixed Position'), ['class' => 'h5 mb-3']);
                        echo Html::tag('p', T::t('The background stays fixed while you scroll, creating a subtle parallax effect that adds depth to the page.'), ['class' => 'text-muted small mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Overlay Support
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '', ['class' => 'display-5 mb-3 fas fa-layer-group']);
                        echo Html::tag('h3', T::t('Overlay Support'), ['class' => 'h5 mb-3']);
                        echo Html::tag('p', T::t('Add a semi-transparent overlay to ensure text readability while keeping the visual appeal of your background.'), ['class' => 'text-muted small mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

        // Configuration Example
        echo Html::beginTag('div', ['class' => 'row mb-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-10 mx-auto']);
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4']);
                        echo Html::tag('h2', T::t('Configuration'), ['class' => 'h4 mb-4']);
                        echo Html::tag('p', T::t('Configure per-page background images in') . ' ' . Html::tag('code', 'config/params/canvasAnimations.php') . ':', ['class' => 'mb-3']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded']);
                            echo Html::tag('code', "'site/bg-image' => [", ['class' => 'd-block text-info']);
                            echo Html::tag('code', "    'enabled' => true,", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'type' => 'image',", ['class' => 'd-block ps-3 text-warning']);
                            echo Html::tag('code', "    'image' => [", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "        'src' => [", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "            'light' => '@web/images/backgrounds/background-1.jpg',", ['class' => 'd-block ps-5']);
                            echo Html::tag('code', "            'dark' => '@web/images/backgrounds/background-2.jpg',", ['class' => 'd-block ps-5']);
                            echo Html::tag('code', "        ],", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'position' => 'center center',", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'size' => 'cover',", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'fixed' => true,", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'overlay' => 'rgba(0,0,0,0.3)',", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "    ],", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "],", ['class' => 'd-block text-info']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Options Table
        echo Html::beginTag('div', ['class' => 'row mb-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-10 mx-auto']);
                echo Html::beginTag('div', ['class' => 'card border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body p-4']);
                        echo Html::tag('h2', T::t('Available Options'), ['class' => 'h4 mb-4']);
                        echo Html::beginTag('div', ['class' => 'table-responsive']);
                            echo Html::beginTag('table', ['class' => 'table table-bordered mb-0']);
                                echo Html::beginTag('thead', ['class' => 'table-light']);
                                    echo Html::beginTag('tr');
                                        echo Html::tag('th', T::t('Option'), ['style' => 'width: 20%;']);
                                        echo Html::tag('th', T::t('Type'), ['style' => 'width: 15%;']);
                                        echo Html::tag('th', T::t('Description'));
                                    echo Html::endTag('tr');
                                echo Html::endTag('thead');
                                echo Html::beginTag('tbody');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'src'));
                                        echo Html::tag('td', T::t('string|array'));
                                        echo Html::tag('td', T::t('Image path. Use array with light/dark keys for theme-aware images.'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'position'));
                                        echo Html::tag('td', T::t('string'));
                                        echo Html::tag('td', T::t('CSS background-position (e.g., "center center", "top left")'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'size'));
                                        echo Html::tag('td', T::t('string'));
                                        echo Html::tag('td', T::t('CSS background-size: "cover", "contain", or "auto"'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'repeat'));
                                        echo Html::tag('td', T::t('string'));
                                        echo Html::tag('td', T::t('CSS background-repeat: "no-repeat", "repeat", "repeat-x", "repeat-y"'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'fixed'));
                                        echo Html::tag('td', T::t('boolean'));
                                        echo Html::tag('td', T::t('If true, background stays fixed on scroll (parallax effect)'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'overlay'));
                                        echo Html::tag('td', T::t('string'));
                                        echo Html::tag('td', T::t('Optional overlay color (e.g., "rgba(0,0,0,0.3)")'));
                                    echo Html::endTag('tr');
                                echo Html::endTag('tbody');
                            echo Html::endTag('table');
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Navigation
        echo Html::beginTag('div', ['class' => 'text-center']);
            echo Html::a(T::t('View Video Demo') . ' ', ['/site/bg-video'], ['class' => 'btn btn-brand-primary btn-lg px-4']);
            echo Html::tag('span', '', ['class' => 'fas fa-arrow-right ms-2']);
        echo Html::endTag('div');

    echo Html::endTag('div');
echo Html::endTag('div');
