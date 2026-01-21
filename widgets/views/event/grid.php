<?php

/**
 * Event Widget - Grid Layout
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
 * @var int $columns
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\EventHelper;

$colClass = 'col-md-' . (12 / $columns);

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

    // Items Grid
    echo Html::beginTag('div', ['class' => 'row g-3']);

    foreach ($items as $event) {
        $content = $event->content;
        $eventUrl = EventHelper::getEventUrl($event);
        $startDate = new DateTime($event->start_datetime);

        echo Html::beginTag('div', ['class' => $colClass]);
            echo Html::beginTag('div', ['class' => 'event-widget-grid-item border rounded p-3 h-100']);

                // Date and Online badge row
                echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-start mb-2']);
                    if ($showDate) {
                        echo Html::beginTag('div', ['class' => 'event-date']);
                            echo Html::tag('span', $startDate->format('M d'), ['class' => 'badge bg-light text-dark']);
                            echo Html::tag('span', Yii::$app->formatter->asTime($event->start_datetime, 'short'), ['class' => 'text-muted small ms-1']);
                        echo Html::endTag('div');
                    }
                    if ($event->is_online) {
                        echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-video']), ['class' => 'badge bg-info', 'title' => T::t('Online Event')]);
                    }
                echo Html::endTag('div');

                // Title
                echo Html::tag('h6',
                    Html::a(Html::encode($content->title), $eventUrl, ['class' => 'text-decoration-none']),
                    ['class' => 'mb-2']
                );

                // Location
                if ($showLocation && !$event->is_online && $event->location_city) {
                    echo Html::tag('p',
                        Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-1 text-muted']) . Html::encode($event->location_city),
                        ['class' => 'small text-muted mb-2']
                    );
                }

                // Price or Register
                if ($showPrices || $showRegisterButton) {
                    echo Html::beginTag('div', ['class' => 'mt-auto pt-2']);
                        if ($showPrices) {
                            $tickets = $event->tickets;
                            $hasFree = false;
                            foreach ($tickets as $ticket) {
                                if ($ticket->type === 'free') {
                                    $hasFree = true;
                                    break;
                                }
                            }
                            if ($hasFree) {
                                echo Html::tag('span', T::t('Free'), ['class' => 'badge bg-success']);
                            }
                        }
                    echo Html::endTag('div');
                }

            echo Html::endTag('div');
        echo Html::endTag('div');
    }

    echo Html::endTag('div');

echo Html::endTag('div');
