<?php

/**
 * Event Item View (for ListView)
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $model
 * @var int $index
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$content = $model->content;

echo Html::beginTag('div', ['class' => 'card mb-4']);
    echo Html::beginTag('div', ['class' => 'row g-0']);

        // Featured image
        if (!empty($content->featured_image)) {
            echo Html::beginTag('div', ['class' => 'col-md-3']);
                echo Html::a(
                    Html::img($content->getFeaturedImageThumbUrl(), [
                        'class' => 'img-fluid rounded-start h-100 w-100',
                        'style' => 'object-fit: cover; min-height: 200px;',
                        'alt' => Html::encode($content->title),
                    ]),
                    ['event/view', 'slug' => $content->slug]
                );
            echo Html::endTag('div');
        }

        echo Html::beginTag('div', ['class' => !empty($content->featured_image) ? 'col-md-9' : 'col-12']);
        echo Html::beginTag('div', ['class' => 'card-body']);

        // Title and featured badge
        echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-start mb-2']);
            echo Html::tag('h4',
                Html::a(Html::encode($content->title), ['event/view', 'slug' => $content->slug], ['class' => 'text-decoration-none']),
                ['class' => 'card-title mb-0']
            );
            if ($content->is_featured) {
                echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-star me-1']) . T::t('Featured'), ['class' => 'badge bg-warning text-dark']);
            }
        echo Html::endTag('div');

        // Meta info
        echo Html::beginTag('div', ['class' => 'mb-3']);
            // Date
            echo Html::beginTag('span', ['class' => 'me-3']);
                echo Html::tag('i', '', ['class' => 'far fa-calendar me-1']);
                echo Yii::$app->formatter->asDate($model->start_datetime);
                if ($model->start_datetime) {
                    echo ' ' . Yii::$app->formatter->asTime($model->start_datetime, 'short');
                }
            echo Html::endTag('span');

            // Location
            if ($model->is_online) {
                echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-video me-1']) . T::t('Online'), ['class' => 'text-info']);
            } elseif ($model->location_city) {
                echo Html::beginTag('span', ['class' => 'me-3']);
                    echo Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-1']);
                    echo Html::encode($model->location_city);
                echo Html::endTag('span');
            }
        echo Html::endTag('div');

        // Excerpt
        if ($content->excerpt) {
            echo Html::tag('p', Html::encode($content->excerpt), ['class' => 'card-text text-muted']);
        }

        // Tickets preview
        $tickets = $model->activeTickets;
        if (!empty($tickets)) {
            echo Html::beginTag('div', ['class' => 'mb-3']);
                foreach (array_slice($tickets, 0, 3) as $ticket) {
                    echo Html::tag('span', Html::encode($ticket->name) . ': ' . $ticket->getFormattedPrice(), ['class' => 'badge bg-light text-dark me-1']);
                }
                if (count($tickets) > 3) {
                    echo Html::tag('span', '+' . (count($tickets) - 3) . ' ' . T::t('more'), ['class' => 'badge bg-secondary']);
                }
            echo Html::endTag('div');
        }

        // Actions
        echo Html::beginTag('div', ['class' => 'd-flex gap-2']);
            echo Html::a(T::t('View Details'), ['event/view', 'slug' => $content->slug], ['class' => 'btn btn-outline-primary']);
            if ($model->isRegistrationOpen()) {
                echo Html::a(T::t('Register'), ['event/register', 'slug' => $content->slug], ['class' => 'btn btn-primary']);
            } else {
                echo Html::tag('span', T::t('Registration Closed'), ['class' => 'btn btn-secondary disabled']);
            }
        echo Html::endTag('div');

        echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');
echo Html::endTag('div');
