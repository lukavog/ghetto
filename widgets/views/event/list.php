<?php

/**
 * Event Widget - List Layout
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent[] $items
 * @var string $classes
 * @var string|null $title
 * @var bool $moreLink
 * @var string $moreLinkText
 * @var array|null $moreLinkUrl
 * @var bool $showImage
 * @var bool $showExcerpt
 * @var bool $showDate
 * @var bool $showLocation
 * @var bool $showRegisterButton
 * @var bool $showPrices
 * @var bool $showAvailability
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\EventHelper;

echo Html::beginTag('div', ['class' => $classes]);

    // Header
    if ($title || $moreLink) {
        echo Html::beginTag('div', ['class' => 'event-widget-header d-flex justify-content-between align-items-center mb-3']);
            if ($title) {
                echo Html::tag('h4', Html::encode($title), ['class' => 'event-widget-title mb-0']);
            }
            if ($moreLink && $moreLinkUrl) {
                echo Html::a($moreLinkText . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']), $moreLinkUrl, [
                    'class' => 'event-widget-more-link',
                ]);
            }
        echo Html::endTag('div');
    }

    // Items
    echo Html::beginTag('div', ['class' => 'event-widget-items']);

    foreach ($items as $event) {
        $content = $event->content;
        $eventUrl = EventHelper::getEventUrl($event);

        echo Html::beginTag('div', ['class' => 'event-widget-item d-flex mb-3 pb-3 border-bottom']);

            // Date badge
            if ($showDate) {
                $startDate = new DateTime($event->start_datetime);
                echo Html::beginTag('div', ['class' => 'event-widget-date flex-shrink-0 me-3 text-center', 'style' => 'min-width: 60px;']);
                    echo Html::tag('div', $startDate->format('M'), ['class' => 'text-uppercase text-primary small fw-bold']);
                    echo Html::tag('div', $startDate->format('d'), ['class' => 'display-6 fw-bold lh-1']);
                echo Html::endTag('div');
            }

            // Content
            echo Html::beginTag('div', ['class' => 'event-widget-item-body flex-grow-1']);

                // Title
                echo Html::tag('h6',
                    Html::a(Html::encode($content->title), $eventUrl, ['class' => 'text-decoration-none']),
                    ['class' => 'event-widget-item-title mb-1']
                );

                // Meta
                echo Html::beginTag('div', ['class' => 'event-widget-item-meta small text-muted mb-2']);
                    // Time
                    echo Html::tag('i', '', ['class' => 'far fa-clock me-1']);
                    echo Yii::$app->formatter->asTime($event->start_datetime, 'short');

                    // Location
                    if ($showLocation) {
                        if ($event->is_online) {
                            echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-video ms-3 me-1']) . T::t('Online'), ['class' => 'text-info']);
                        } elseif ($event->location_name) {
                            echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-map-marker-alt ms-3 me-1']) . Html::encode($event->location_name));
                        }
                    }
                echo Html::endTag('div');

                // Excerpt
                if ($showExcerpt && !empty($content->excerpt)) {
                    $excerpt = mb_strlen($content->excerpt) > 100
                        ? mb_substr($content->excerpt, 0, 100) . '...'
                        : $content->excerpt;
                    echo Html::tag('p', Html::encode($excerpt), ['class' => 'event-widget-item-excerpt text-muted small mb-0']);
                }

            echo Html::endTag('div');

            // Register button
            if ($showRegisterButton) {
                echo Html::beginTag('div', ['class' => 'event-widget-item-action flex-shrink-0 ms-3 align-self-center']);
                    if ($event->isRegistrationOpen()) {
                        echo Html::a(T::t('Register'), EventHelper::getRegistrationUrl($event), [
                            'class' => 'btn btn-sm btn-outline-primary',
                        ]);
                    } else {
                        echo Html::tag('span', T::t('Closed'), ['class' => 'badge bg-secondary']);
                    }
                echo Html::endTag('div');
            }

        echo Html::endTag('div');
    }

    echo Html::endTag('div');

echo Html::endTag('div');
