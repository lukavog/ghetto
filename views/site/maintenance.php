<?php

/**
 * Enhanced Maintenance Mode Page
 *
 * Displayed when the site is in maintenance mode.
 * Users with bypass roles (admin, superadmin) will not see this page.
 *
 * Features:
 * - Background options (animation, image, video, color/gradient)
 * - Countdown timer with auto-disable
 * - Progress bar
 * - Social links
 * - Subscribe form
 *
 * @var yii\web\View $this
 */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;
use app\helpers\MaintenanceHelper;
use app\helpers\ConfigHelper;
use app\models\SubscribeForm;

$this->title = T::t('Under Maintenance');
SeoHelper::setTitle($this->title);
SeoHelper::setRobots('noindex, nofollow');

// Get all configuration
$message = MaintenanceHelper::getMessage();
$endTime = MaintenanceHelper::getFormattedEndTime();
$viewConfig = MaintenanceHelper::getViewConfig();
$contactEmail = MaintenanceHelper::getContactEmail();
$showEndTime = $viewConfig['showEndTime'] ?? true;
$showContactEmail = $viewConfig['showContactEmail'] ?? true;

// Background configuration
$bgType = MaintenanceHelper::getBackgroundType();
$bgConfig = MaintenanceHelper::getBackgroundConfig();
$bgEnabled = MaintenanceHelper::isBackgroundEnabled();

// Feature flags
$isCountdownEnabled = MaintenanceHelper::isCountdownEnabled();
$isProgressBarEnabled = MaintenanceHelper::isProgressBarEnabled();
$isSocialLinksEnabled = MaintenanceHelper::isSocialLinksEnabled();
$isSubscribeFormEnabled = MaintenanceHelper::isSubscribeFormEnabled();

// ============================================================
// BACKGROUND RENDERING
// ============================================================

if ($bgEnabled) {
    if ($bgType === 'animation') {
        // Render Three.js animation via CanvasAnimationsWidget
        // Note: Widget expects config in params, so we render it directly here
        // with our maintenance-specific settings

        // Option 1: Try to use the widget (if it supports direct config override)
        // Option 2: Inline rendering (safer for now)

        // For simplicity, we'll render animation background using inline approach
        // similar to other background types, but register the CanvasAnimationsAsset

        // Register the CanvasAnimationsAsset for Three.js animations
        \app\assets\CanvasAnimationsAsset::register($this);

        // Prepare animation config as JSON for JavaScript
        $animConfig = [
            'canvasId' => 'maintenance-bg-canvas',
            'animation' => $bgConfig['type'] ?? 'cubes',
            'cubeCount' => $bgConfig['cubeCount'] ?? 3,
            'opacity' => $bgConfig['opacity'] ?? 0.3,
            'speed' => $bgConfig['speed'] ?? 0.003,
            'particleCount' => $bgConfig['particleCount'] ?? 800,
            'particleSize' => $bgConfig['particleSize'] ?? 0.015,
            'spread' => $bgConfig['spread'] ?? 15,
            'segments' => $bgConfig['segments'] ?? 50,
            'waveHeight' => $bgConfig['waveHeight'] ?? 0.3,
            'waveSpeed' => $bgConfig['waveSpeed'] ?? 0.02,
            'starCount' => $bgConfig['starCount'] ?? 1000,
            'depth' => $bgConfig['depth'] ?? 50,
            'shapeCount' => $bgConfig['shapeCount'] ?? 5,
            'nodeCount' => $bgConfig['nodeCount'] ?? 30,
            'connectionDistance' => $bgConfig['connectionDistance'] ?? 3,
        ];

        $animConfigJson = json_encode($animConfig);

        $this->registerJs(<<<JS
        // Initialize Three.js animation for maintenance page
        if (typeof initCanvasAnimation === 'function') {
            initCanvasAnimation($animConfigJson);
        }
JS, \yii\web\View::POS_READY);

        // Render canvas element
        echo Html::tag('canvas', '', [
            'id' => 'maintenance-bg-canvas',
            'style' => 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;',
        ]);

    } elseif ($bgType === 'image') {
        // Inline CSS background image
        $src = Yii::getAlias($bgConfig['src'] ?? '@web/images/backgrounds/bird.jpg');
        $position = $bgConfig['position'] ?? 'center center';
        $size = $bgConfig['size'] ?? 'cover';
        $repeat = $bgConfig['repeat'] ?? 'no-repeat';
        $fixed = $bgConfig['fixed'] ?? true;
        $overlay = $bgConfig['overlay'] ?? '';

        $this->registerCss(<<<CSS
        body {
            background-image: url('$src');
            background-size: $size;
            background-position: $position;
            background-repeat: $repeat;
            background-attachment: {($fixed ? 'fixed' : 'scroll')};
        }
CSS);

    } elseif ($bgType === 'video') {
        // HTML5 video element
        $src = Yii::getAlias($bgConfig['src'] ?? '@web/videos/spaceship.mp4');
        $poster = Yii::getAlias($bgConfig['poster'] ?? '@web/images/backgrounds/bird.jpg');
        $loop = $bgConfig['loop'] ?? true;
        $muted = $bgConfig['muted'] ?? true;
        $autoplay = $bgConfig['autoplay'] ?? true;
        $playsinline = $bgConfig['playsinline'] ?? true;
        $mobileDisabled = $bgConfig['mobileDisabled'] ?? false;

        echo Html::beginTag('video', [
            'id' => 'maintenance-bg-video',
            'autoplay' => $autoplay,
            'loop' => $loop,
            'muted' => $muted,
            'playsinline' => $playsinline,
            'poster' => $poster,
            'class' => 'maintenance-bg-video',
        ]);
            echo Html::tag('source', '', ['src' => $src, 'type' => 'video/mp4']);
        echo Html::endTag('video');

        $this->registerCss(<<<CSS
        .maintenance-bg-video {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
        }
CSS);

    } elseif ($bgType === 'color') {
        // Solid color or gradient
        $value = $bgConfig['value'] ?? 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';

        $this->registerCss(<<<CSS
        body {
            background: $value;
        }
CSS);
    }

    // Add overlay if specified (for image/video types)
    if (($bgType === 'image' || $bgType === 'video') && !empty($bgConfig['overlay'])) {
        $overlay = $bgConfig['overlay'];
        $this->registerCss(<<<CSS
        .maintenance-overlay {
            background: $overlay;
        }
CSS);
    }
}

// ============================================================
// MAIN PAGE STYLES
// ============================================================

$this->registerCss(<<<CSS
.maintenance-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100vh;
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow-y: auto;
}

.maintenance-card {
    background: var(--bg-secondary);
    color: var(--text-primary);
    border: 1px solid var(--border-default);
    backdrop-filter: blur(10px);
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    max-height: 90vh;
    overflow-y: auto;
}

.maintenance-icon i {
    color: var(--color-warning-500);
    animation: maintenanceIconPulse 2s ease-in-out infinite;
}

@keyframes maintenanceIconPulse {
    0%, 100% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.7;
        transform: scale(1.05);
    }
}

.site-maintenance h1 {
    color: var(--text-primary);
}

.site-maintenance .lead {
    color: var(--text-secondary);
}

.site-maintenance .alert-info {
    background: var(--bg-tertiary);
    border: 1px solid var(--border-default);
    color: var(--text-primary);
}

.site-maintenance hr {
    border-color: var(--border-default);
    opacity: 0.5;
}

.site-maintenance .contact-info p {
    color: var(--text-muted);
}

/* Countdown Timer Styles */
.countdown-timer {
    display: flex;
    justify-content: center;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.countdown-item {
    text-align: center;
    min-width: 80px;
}

.countdown-value {
    font-size: 2.5rem;
    font-weight: bold;
    color: var(--color-primary-500);
    line-height: 1;
    font-family: 'Courier New', monospace;
}

.countdown-label {
    font-size: 0.875rem;
    color: var(--text-muted);
    text-transform: uppercase;
    margin-top: 0.5rem;
}

/* Progress Bar Styles */
.progress-section .progress {
    background-color: var(--bg-tertiary);
    border: 1px solid var(--border-default);
}

/* Social Links Styles */
.social-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: var(--bg-tertiary);
    color: var(--text-primary);
    font-size: 1.25rem;
    transition: all 0.3s ease;
    text-decoration: none;
    border: 1px solid var(--border-default);
}

.social-icon:hover {
    background: var(--color-primary-500);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

/* Subscribe Form Styles */
.maintenance-subscribe .input-group {
    max-width: 500px;
    margin: 0 auto;
}

.maintenance-subscribe .form-control {
    background: var(--bg-primary);
    border: 1px solid var(--border-default);
    color: var(--text-primary);
}

.maintenance-subscribe .form-control:focus {
    background: var(--bg-primary);
    border-color: var(--color-primary-500);
    color: var(--text-primary);
}

@media (prefers-reduced-motion: reduce) {
    .maintenance-icon i {
        animation: none;
    }
}

@media (max-width: 576px) {
    .countdown-value {
        font-size: 2rem;
    }

    .countdown-item {
        min-width: 60px;
    }
}
CSS);

// ============================================================
// MAIN CONTENT RENDERING
// ============================================================

echo Html::beginTag('div', ['class' => 'site-maintenance maintenance-overlay']);

    echo Html::beginTag('div', ['class' => 'container py-4']);

        echo Html::beginTag('div', ['class' => 'row justify-content-center']);

            echo Html::beginTag('div', ['class' => 'col-lg-6 col-md-8 col-sm-10']);

                echo Html::beginTag('div', ['class' => 'card maintenance-card']);

                    echo Html::beginTag('div', ['class' => 'card-body text-center p-4 p-md-5']);

                        // Icon
                        echo Html::beginTag('div', ['class' => 'maintenance-icon mb-4']);
                            echo Html::tag('i', '', ['class' => 'fas fa-tools fa-5x']);
                        echo Html::endTag('div');

                        // Title
                        echo Html::tag('h1', Html::encode($this->title), ['class' => 'display-4 mb-4 fw-bold']);

                        // Message
                        echo Html::tag('p', Html::encode($message), ['class' => 'lead mb-4']);

                        // End time (existing feature - only show if countdown is disabled)
                        if ($endTime && $showEndTime && !$isCountdownEnabled) {
                            echo Html::beginTag('div', ['class' => 'alert alert-info d-inline-block px-4 py-3 mb-4']);
                                echo Html::tag('i', '', ['class' => 'fas fa-clock me-2']);
                                echo Html::tag('strong', T::t('Estimated return:') . ' ');
                                echo Html::tag('span', Html::encode($endTime));
                            echo Html::endTag('div');
                        }

                        // NEW: Countdown Timer
                        if ($isCountdownEnabled) {
                            $countdownEndTime = MaintenanceHelper::getCountdownEndTime();
                            $countdownConfig = MaintenanceHelper::getConfig('countdown', []);

                            if (!empty($countdownEndTime)) {
                                echo Html::beginTag('div', ['class' => 'countdown-section my-4']);
                                    echo Html::tag('h5', T::t('Estimated Return Time'), ['class' => 'mb-3 fw-semibold']);
                                    echo Html::beginTag('div', [
                                        'class' => 'countdown-timer',
                                        'data-end-time' => $countdownEndTime,
                                        'data-auto-disable' => MaintenanceHelper::shouldAutoDisable() ? '1' : '0',
                                    ]);
                                        if ($countdownConfig['showDays'] ?? true) {
                                            echo Html::beginTag('div', ['class' => 'countdown-item']);
                                                echo Html::tag('div', '0', ['class' => 'countdown-value', 'id' => 'countdown-days']);
                                                echo Html::tag('div', T::t('Days'), ['class' => 'countdown-label']);
                                            echo Html::endTag('div');
                                        }
                                        if ($countdownConfig['showHours'] ?? true) {
                                            echo Html::beginTag('div', ['class' => 'countdown-item']);
                                                echo Html::tag('div', '0', ['class' => 'countdown-value', 'id' => 'countdown-hours']);
                                                echo Html::tag('div', T::t('Hours'), ['class' => 'countdown-label']);
                                            echo Html::endTag('div');
                                        }
                                        if ($countdownConfig['showMinutes'] ?? true) {
                                            echo Html::beginTag('div', ['class' => 'countdown-item']);
                                                echo Html::tag('div', '0', ['class' => 'countdown-value', 'id' => 'countdown-minutes']);
                                                echo Html::tag('div', T::t('Minutes'), ['class' => 'countdown-label']);
                                            echo Html::endTag('div');
                                        }
                                        if ($countdownConfig['showSeconds'] ?? true) {
                                            echo Html::beginTag('div', ['class' => 'countdown-item']);
                                                echo Html::tag('div', '0', ['class' => 'countdown-value', 'id' => 'countdown-seconds']);
                                                echo Html::tag('div', T::t('Seconds'), ['class' => 'countdown-label']);
                                            echo Html::endTag('div');
                                        }
                                    echo Html::endTag('div');
                                echo Html::endTag('div');

                                // Countdown JavaScript
                                $homeUrl = Yii::$app->homeUrl;
                                $this->registerJs(<<<JS
                                const countdownTimer = document.querySelector('.countdown-timer');
                                if (countdownTimer) {
                                    const endTime = new Date(countdownTimer.dataset.endTime).getTime();
                                    const autoDisable = countdownTimer.dataset.autoDisable === '1';

                                    const updateCountdown = () => {
                                        const now = new Date().getTime();
                                        const distance = endTime - now;

                                        if (distance <= 0) {
                                            // Countdown finished
                                            ['days', 'hours', 'minutes', 'seconds'].forEach(unit => {
                                                const elem = document.getElementById('countdown-' + unit);
                                                if (elem) elem.textContent = '0';
                                            });

                                            if (autoDisable) {
                                                // Show success message
                                                const card = document.querySelector('.maintenance-card .card-body');
                                                card.innerHTML = '<div class="alert alert-success">' +
                                                    '<h4>{T::t('Maintenance Complete!')}</h4>' +
                                                    '<p>{T::t('The site is now available. Redirecting...')}</p>' +
                                                    '</div>';

                                                // Redirect to homepage after 3 seconds
                                                setTimeout(() => {
                                                    window.location.href = '$homeUrl';
                                                }, 3000);
                                            }

                                            clearInterval(interval);
                                            return;
                                        }

                                        // Calculate time units
                                        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                                        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                                        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                                        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                                        // Update display
                                        const daysElem = document.getElementById('countdown-days');
                                        if (daysElem) daysElem.textContent = days;

                                        const hoursElem = document.getElementById('countdown-hours');
                                        if (hoursElem) hoursElem.textContent = hours;

                                        const minutesElem = document.getElementById('countdown-minutes');
                                        if (minutesElem) minutesElem.textContent = minutes;

                                        const secondsElem = document.getElementById('countdown-seconds');
                                        if (secondsElem) secondsElem.textContent = seconds;
                                    };

                                    // Update immediately and then every second
                                    updateCountdown();
                                    const interval = setInterval(updateCountdown, 1000);
                                }
JS, \yii\web\View::POS_READY);
                            }
                        }

                        // NEW: Progress Bar
                        if ($isProgressBarEnabled) {
                            $percentage = MaintenanceHelper::getProgressPercentage();
                            $progressConfig = MaintenanceHelper::getConfig('progressBar', []);
                            $showLabel = $progressConfig['showLabel'] ?? true;
                            $label = $progressConfig['label'] ?? T::t('Maintenance Progress');
                            $color = $progressConfig['color'] ?? 'primary';

                            echo Html::beginTag('div', ['class' => 'progress-section my-4']);
                                if ($showLabel) {
                                    echo Html::tag('p', Html::encode($label), ['class' => 'mb-2 fw-semibold']);
                                }
                                echo Html::beginTag('div', ['class' => 'progress', 'style' => 'height: 25px;']);
                                    echo Html::beginTag('div', [
                                        'class' => "progress-bar bg-{$color} progress-bar-striped progress-bar-animated",
                                        'role' => 'progressbar',
                                        'style' => "width: {$percentage}%",
                                        'aria-valuenow' => $percentage,
                                        'aria-valuemin' => '0',
                                        'aria-valuemax' => '100',
                                    ]);
                                        echo "{$percentage}%";
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        }

                        // Divider
                        echo Html::tag('hr', '', ['class' => 'my-4 w-75 mx-auto']);

                        // NEW: Social Links
                        if ($isSocialLinksEnabled) {
                            $socialConfig = MaintenanceHelper::getSocialLinksConfig();
                            $socialLinks = MaintenanceHelper::getSocialLinks();
                            $socialTitle = $socialConfig['title'] ?? T::t('Stay Connected');
                            $socialAlignment = $socialConfig['alignment'] ?? 'center';

                            if (!empty($socialLinks)) {
                                echo Html::beginTag('div', ['class' => "social-links-section my-4 text-{$socialAlignment}"]);
                                    echo Html::tag('p', Html::encode($socialTitle), ['class' => 'mb-3 fw-semibold']);
                                    echo Html::beginTag('div', ['class' => 'social-icons d-flex justify-content-center gap-3 flex-wrap']);
                                        foreach ($socialLinks as $link) {
                                            $url = $link['url'] ?? '#';
                                            $icon = $link['icon'] ?? 'fas fa-link';
                                            $platform = $link['platform'] ?? 'Link';

                                            echo Html::a(
                                                Html::tag('i', '', ['class' => $icon]),
                                                $url,
                                                [
                                                    'class' => 'social-icon',
                                                    'target' => '_blank',
                                                    'rel' => 'noopener noreferrer',
                                                    'title' => ucfirst($platform),
                                                ]
                                            );
                                        }
                                    echo Html::endTag('div');
                                echo Html::endTag('div');

                                echo Html::tag('hr', '', ['class' => 'my-4 w-75 mx-auto']);
                            }
                        }

                        // NEW: Subscribe Form
                        if ($isSubscribeFormEnabled) {
                            $subscribeConfig = MaintenanceHelper::getSubscribeFormConfig();
                            $subscribeTitle = $subscribeConfig['title'] ?? T::t('Get Notified When We\'re Back');
                            $subscribeSubtitle = $subscribeConfig['subtitle'] ?? '';
                            $subscribeButtonText = $subscribeConfig['buttonText'] ?? T::t('Notify Me');

                            echo Html::beginTag('div', ['class' => 'maintenance-subscribe my-4']);
                                echo Html::tag('h5', Html::encode($subscribeTitle), ['class' => 'mb-3']);

                                if (!empty($subscribeSubtitle)) {
                                    echo Html::tag('p', Html::encode($subscribeSubtitle), ['class' => 'text-muted small mb-3']);
                                }

                                // AJAX form (use existing site/subscribe action)
                                echo Html::beginForm(['site/subscribe'], 'post', ['id' => 'maintenance-subscribe-form']);
                                    echo Html::beginTag('div', ['class' => 'input-group mb-3']);
                                        echo Html::textInput('email', '', [
                                            'class' => 'form-control',
                                            'placeholder' => T::t('Enter your email'),
                                            'required' => true,
                                            'type' => 'email',
                                        ]);
                                        echo Html::submitButton(
                                            Html::encode($subscribeButtonText),
                                            ['class' => 'btn btn-primary', 'id' => 'subscribe-btn']
                                        );
                                    echo Html::endTag('div');
                                    echo Html::tag('div', '', ['id' => 'subscribe-message']);
                                echo Html::endForm();
                            echo Html::endTag('div');

                            // AJAX handler JavaScript
                            $this->registerJs(<<<JS
                            $('#maintenance-subscribe-form').on('submit', function(e) {
                                e.preventDefault();

                                const form = $(this);
                                const btn = $('#subscribe-btn');
                                const originalText = btn.text();

                                btn.prop('disabled', true).text('{T::t('Sending...')}');

                                $.ajax({
                                    url: form.attr('action'),
                                    method: 'POST',
                                    data: form.serialize(),
                                    success: function(response) {
                                        $('#subscribe-message').html(
                                            '<div class="alert alert-' + (response.success ? 'success' : 'danger') + ' alert-dismissible fade show">' +
                                            '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                                            response.message +
                                            '</div>'
                                        );

                                        if (response.success) {
                                            form[0].reset();
                                        }

                                        btn.prop('disabled', false).text(originalText);
                                    },
                                    error: function() {
                                        $('#subscribe-message').html(
                                            '<div class="alert alert-danger alert-dismissible fade show">' +
                                            '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                                            '{T::t('An error occurred. Please try again.')}' +
                                            '</div>'
                                        );
                                        btn.prop('disabled', false).text(originalText);
                                    }
                                });
                            });
JS, \yii\web\View::POS_READY);

                            echo Html::tag('hr', '', ['class' => 'my-4 w-75 mx-auto']);
                        }

                        // Contact info (existing feature)
                        if ($showContactEmail && !empty($contactEmail)) {
                            echo Html::beginTag('div', ['class' => 'contact-info']);
                                echo Html::tag('p', T::t('If you need immediate assistance, please contact us:'), ['class' => 'text-muted mb-3 small']);
                                echo Html::mailto(
                                    Html::tag('i', '', ['class' => 'fas fa-envelope me-2']) . Html::encode($contactEmail),
                                    $contactEmail,
                                    ['class' => 'btn btn-outline-primary btn-sm']
                                );
                            echo Html::endTag('div');
                        }

                        // Back to home link (for users who got here somehow)
                        echo Html::beginTag('div', ['class' => 'mt-4']);
                            echo Html::a(
                                Html::tag('i', '', ['class' => 'fas fa-home me-2']) . T::t('Back to Home'),
                                Yii::$app->homeUrl,
                                ['class' => 'btn btn-link text-muted btn-sm']
                            );
                        echo Html::endTag('div');

                    echo Html::endTag('div');

                echo Html::endTag('div');

            echo Html::endTag('div');

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
