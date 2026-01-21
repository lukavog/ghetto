<?php

/**
 * Event Widget - Compact Layout
 *
 * Minimal layout for sidebars and tight spaces.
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
    if ($title) {
        echo Html::tag('h6', Html::encode($title), ['class' => 'event-widget-title mb-3 text-uppercase small fw-bold text-muted']);
    }

    // Items
    echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);

    foreach ($items as $event) {
        $content = $event->content;
        $eventUrl = EventHelper::getEventUrl($event);
        $startDate = new DateTime($event->start_datetime);

        echo Html::beginTag('li', ['class' => 'event-widget-compact-item d-flex align-items-center py-2 border-bottom']);

            // Date badge
            if ($showDate) {
                echo Html::beginTag('div', ['class' => 'flex-shrink-0 text-center me-3', 'style' => 'width: 45px;']);
                    echo Html::tag('div', $startDate->format('M'), ['class' => 'text-uppercase small', 'style' => 'font-size: 0.65rem; color: var(--bs-primary);']);
                    echo Html::tag('div', $startDate->format('d'), ['class' => 'fw-bold']);
                echo Html::endTag('div');
            }

            // Title and meta
            echo Html::beginTag('div', ['class' => 'flex-grow-1 min-width-0']);
                echo Html::a(Html::encode($content->title), $eventUrl, [
                    'class' => 'text-decoration-none text-truncate d-block',
                    'title' => Html::encode($content->title),
                ]);
                if ($showLocation) {
                    echo Html::beginTag('small', ['class' => 'text-muted']);
                        if ($event->is_online) {
                            echo Html::tag('i', '', ['class' => 'fas fa-video me-1']);
                            echo T::t('Online');
                        } elseif ($event->location_city) {
                            echo Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-1']);
                            echo Html::encode($event->location_city);
                        }
                    echo Html::endTag('small');
                }
            echo Html::endTag('div');

        echo Html::endTag('li');
    }

    echo Html::endTag('ul');

    // More link
    if ($moreLink && $moreLinkUrl) {
        echo Html::beginTag('div', ['class' => 'mt-3']);
            echo Html::a($moreLinkText . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']), $moreLinkUrl, [
                'class' => 'small',
            ]);
        echo Html::endTag('div');
    }

echo Html::endTag('div');
