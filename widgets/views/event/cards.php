<?php

/**
 * Event Widget - Cards Layout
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
    echo Html::beginTag('div', ['class' => 'row g-4']);

    foreach ($items as $event) {
        $content = $event->content;
        $eventUrl = EventHelper::getEventUrl($event);
        $startDate = new DateTime($event->start_datetime);

        echo Html::beginTag('div', ['class' => $colClass]);
            echo Html::beginTag('div', ['class' => 'card h-100 event-widget-card']);

                // Card Image or Date Header
                if ($showImage && !empty($content->featured_image)) {
                    echo Html::beginTag('div', ['class' => 'position-relative']);
                        echo Html::a(
                            Html::img($content->getFeaturedImageUrl(), [
                                'class' => 'card-img-top',
                                'style' => 'height: 160px; object-fit: cover;',
                                'alt' => Html::encode($content->title),
                                'loading' => 'lazy',
                            ]),
                            $eventUrl
                        );
                        // Date overlay
                        if ($showDate) {
                            echo Html::beginTag('div', ['class' => 'position-absolute top-0 start-0 m-2']);
                                echo Html::beginTag('div', ['class' => 'bg-white rounded text-center shadow-sm px-2 py-1']);
                                    echo Html::tag('div', $startDate->format('M'), ['class' => 'text-uppercase text-primary small fw-bold', 'style' => 'font-size: 0.7rem;']);
                                    echo Html::tag('div', $startDate->format('d'), ['class' => 'fw-bold lh-1']);
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        }
                        // Online badge
                        if ($event->is_online) {
                            echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-video me-1']) . T::t('Online'), [
                                'class' => 'position-absolute top-0 end-0 m-2 badge bg-info',
                            ]);
                        }
                    echo Html::endTag('div');
                } else {
                    // No image - show date header
                    if ($showDate) {
                        echo Html::beginTag('div', ['class' => 'card-header bg-primary text-white text-center py-2']);
                            echo Html::tag('div', $startDate->format('M d, Y'), ['class' => 'small']);
                            echo Html::tag('div', Yii::$app->formatter->asTime($event->start_datetime, 'short'), ['class' => 'fw-bold']);
                        echo Html::endTag('div');
                    }
                }

                // Card Body
                echo Html::beginTag('div', ['class' => 'card-body']);

                    // Title
                    echo Html::tag('h5',
                        Html::a(Html::encode($content->title), $eventUrl, ['class' => 'text-decoration-none stretched-link']),
                        ['class' => 'card-title']
                    );

                    // Location
                    if ($showLocation) {
                        echo Html::beginTag('p', ['class' => 'card-text small text-muted mb-2']);
                            if ($event->is_online) {
                                echo Html::tag('i', '', ['class' => 'fas fa-video me-1']);
                                echo T::t('Online Event');
                            } elseif ($event->location_name) {
                                echo Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-1']);
                                echo Html::encode($event->location_name);
                                if ($event->location_city) {
                                    echo ', ' . Html::encode($event->location_city);
                                }
                            }
                        echo Html::endTag('p');
                    }

                    // Excerpt
                    if ($showExcerpt && !empty($content->excerpt)) {
                        $excerpt = mb_strlen($content->excerpt) > 80
                            ? mb_substr($content->excerpt, 0, 80) . '...'
                            : $content->excerpt;
                        echo Html::tag('p', Html::encode($excerpt), ['class' => 'card-text small']);
                    }

                    // Price
                    if ($showPrices) {
                        $tickets = $event->tickets;
                        if (!empty($tickets)) {
                            $minPrice = null;
                            foreach ($tickets as $ticket) {
                                if ($ticket->type === 'free') {
                                    $minPrice = 0;
                                    break;
                                } elseif ($ticket->price !== null && ($minPrice === null || $ticket->price < $minPrice)) {
                                    $minPrice = $ticket->price;
                                }
                            }
                            if ($minPrice === 0) {
                                echo Html::tag('span', T::t('Free'), ['class' => 'badge bg-success']);
                            } elseif ($minPrice !== null) {
                                echo Html::tag('span', T::t('From {price}', ['price' => Yii::$app->formatter->asCurrency($minPrice)]), ['class' => 'badge bg-primary']);
                            }
                        }
                    }

                echo Html::endTag('div');

                // Card Footer
                if ($showRegisterButton || $showAvailability) {
                    echo Html::beginTag('div', ['class' => 'card-footer bg-transparent border-top-0']);
                        if ($showAvailability && $event->capacity) {
                            $remaining = $event->getRemainingCapacity();
                            if ($remaining !== null && $remaining <= 10) {
                                echo Html::tag('small', T::t('{n} spots left', ['n' => $remaining]), ['class' => 'text-warning']);
                            }
                        }
                    echo Html::endTag('div');
                }

            echo Html::endTag('div');
        echo Html::endTag('div');
    }

    echo Html::endTag('div');

echo Html::endTag('div');
