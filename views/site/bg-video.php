<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Background Video Demo');
SeoHelper::setTitle($this->title);
SeoHelper::setDescription(T::t('Demonstration of the background video feature with autoplay and overlay support'));
$this->params['breadcrumbs'][] = ['label' => T::t('Bg'), 'url' => '#'];
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'site-bg-video']);
    echo Html::beginTag('div', ['class' => 'container py-5']);

        // Hero Section
        echo Html::beginTag('div', ['class' => 'text-center mb-5']);
            echo Html::tag('span', T::t('Background Demo'), ['class' => 'badge badge-accent mb-3 px-3 py-2']);
            echo Html::tag('h1', T::t('Background Video'), ['class' => 'display-4 fw-bold mb-3']);
            echo Html::tag('p', T::t('This page demonstrates the background video feature with autoplay, looping, and overlay support. The video plays automatically in the background while you scroll.'), ['class' => 'lead text-muted mx-auto', 'style' => 'max-width: 700px;']);
        echo Html::endTag('div');

        // Feature Cards
        echo Html::beginTag('div', ['class' => 'row g-4 mb-5']);

            // Autoplay
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '', ['class' => 'display-5 mb-3 fas fa-play-circle']);
                        echo Html::tag('h3', T::t('Autoplay'), ['class' => 'h5 mb-3']);
                        echo Html::tag('p', T::t('Videos start playing automatically when the page loads. Muted by default to comply with browser autoplay policies.'), ['class' => 'text-muted small mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Loop
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '', ['class' => 'display-5 mb-3 fas fa-sync-alt']);
                        echo Html::tag('h3', T::t('Seamless Loop'), ['class' => 'h5 mb-3']);
                        echo Html::tag('p', T::t('Videos loop seamlessly, creating a continuous ambient background that enhances the visual experience.'), ['class' => 'text-muted small mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Mobile Fallback
            echo Html::beginTag('div', ['class' => 'col-md-4']);
                echo Html::beginTag('div', ['class' => 'card h-100 border-0 shadow-sm']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4']);
                        echo Html::tag('div', '', ['class' => 'display-5 mb-3 fas fa-mobile-alt']);
                        echo Html::tag('h3', T::t('Mobile Fallback'), ['class' => 'h5 mb-3']);
                        echo Html::tag('p', T::t('Option to show a poster image on mobile devices instead of video to save bandwidth and battery.'), ['class' => 'text-muted small mb-0']);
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
                        echo Html::tag('p', T::t('Configure per-page background videos in') . ' ' . Html::tag('code', 'config/params/canvasAnimations.php') . ':', ['class' => 'mb-3']);
                        echo Html::beginTag('div', ['class' => 'bg-dark text-light p-3 rounded']);
                            echo Html::tag('code', "'site/bg-video' => [", ['class' => 'd-block text-info']);
                            echo Html::tag('code', "    'enabled' => true,", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "    'type' => 'video',", ['class' => 'd-block ps-3 text-warning']);
                            echo Html::tag('code', "    'video' => [", ['class' => 'd-block ps-3']);
                            echo Html::tag('code', "        'src' => '@web/videos/spaceship.mp4',", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'poster' => '@web/images/backgrounds/background-1.jpg',", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'loop' => true,", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'muted' => true,", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'autoplay' => true,", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'overlay' => 'rgba(0,0,0,0.4)',", ['class' => 'd-block ps-4']);
                            echo Html::tag('code', "        'mobileDisabled' => false,", ['class' => 'd-block ps-4']);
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
                                        echo Html::tag('td', T::t('Video path (MP4). Use array with light/dark keys for theme-aware videos.'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'poster'));
                                        echo Html::tag('td', T::t('string|array'));
                                        echo Html::tag('td', T::t('Poster image shown before video loads or on mobile fallback.'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'loop'));
                                        echo Html::tag('td', T::t('boolean'));
                                        echo Html::tag('td', T::t('If true, video loops continuously.'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'muted'));
                                        echo Html::tag('td', T::t('boolean'));
                                        echo Html::tag('td', T::t('If true, video plays muted. Required for autoplay in most browsers.'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'autoplay'));
                                        echo Html::tag('td', T::t('boolean'));
                                        echo Html::tag('td', T::t('If true, video starts playing automatically on page load.'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'playsinline'));
                                        echo Html::tag('td', T::t('boolean'));
                                        echo Html::tag('td', T::t('If true, video plays inline on mobile (not fullscreen).'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'overlay'));
                                        echo Html::tag('td', T::t('string'));
                                        echo Html::tag('td', T::t('Optional overlay color for text readability.'));
                                    echo Html::endTag('tr');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('td', Html::tag('code', 'mobileDisabled'));
                                        echo Html::tag('td', T::t('boolean'));
                                        echo Html::tag('td', T::t('If true, shows poster image on mobile instead of video.'));
                                    echo Html::endTag('tr');
                                echo Html::endTag('tbody');
                            echo Html::endTag('table');
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Theme-Aware Note
        echo Html::beginTag('div', ['class' => 'row mb-5']);
            echo Html::beginTag('div', ['class' => 'col-lg-10 mx-auto']);
                echo Html::beginTag('div', ['class' => 'alert alert-info border-0 shadow-sm']);
                    echo Html::tag('h5', T::t('Theme-Aware Videos'), ['class' => 'alert-heading h6']);
                    echo Html::tag('p', T::t('Like images, videos can also be theme-aware. Use an array with light/dark keys to serve different videos based on the current theme:'), ['class' => 'mb-2']);
                    echo Html::beginTag('div', ['class' => 'bg-dark text-light p-2 rounded small']);
                        echo Html::tag('code', "'src' => [", ['class' => 'd-block']);
                        echo Html::tag('code', "    'light' => '@web/videos/light-theme.mp4',", ['class' => 'd-block ps-3']);
                        echo Html::tag('code', "    'dark' => '@web/videos/dark-theme.mp4',", ['class' => 'd-block ps-3']);
                        echo Html::tag('code', "],", ['class' => 'd-block']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Navigation
        echo Html::beginTag('div', ['class' => 'text-center']);
            echo Html::tag('span', '', ['class' => 'fas fa-arrow-left me-2']);
            echo Html::a(' ' . T::t('View Image Demo'), ['/site/bg-image'], ['class' => 'btn btn-outline-secondary btn-lg px-4 me-3']);
            echo Html::a(T::t('Canvas Animations') . ' ', ['/widget/canvas-animations'], ['class' => 'btn btn-brand-primary btn-lg px-4']);
            echo Html::tag('span', '', ['class' => 'fas fa-magic ms-2']);
        echo Html::endTag('div');

    echo Html::endTag('div');
echo Html::endTag('div');
