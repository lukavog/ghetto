<?php

/**
 * Registration Card (for my-registrations list)
 *
 * @var yii\web\View $this
 * @var app\models\ContentEventRegistration $registration
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\models\ContentEventRegistration;

$event = $registration->event;
$content = $event->content;

$statusClasses = [
    ContentEventRegistration::STATUS_PENDING => 'warning',
    ContentEventRegistration::STATUS_CONFIRMED => 'success',
    ContentEventRegistration::STATUS_WAITLIST => 'info',
    ContentEventRegistration::STATUS_CANCELLED => 'danger',
    ContentEventRegistration::STATUS_ATTENDED => 'primary',
    ContentEventRegistration::STATUS_NO_SHOW => 'secondary',
];
$statusClass = $statusClasses[$registration->status] ?? 'secondary';

echo Html::beginTag('div', ['class' => 'card mb-3']);
    echo Html::beginTag('div', ['class' => 'card-body']);
        echo Html::beginTag('div', ['class' => 'row align-items-center']);

            // Event info
            echo Html::beginTag('div', ['class' => 'col-md-8']);
                echo Html::tag('h5',
                    Html::a(Html::encode($content->title), ['event/view', 'slug' => $content->slug], ['class' => 'text-decoration-none']),
                    ['class' => 'card-title mb-2']
                );

                echo Html::beginTag('div', ['class' => 'text-muted small']);
                    echo Html::tag('i', '', ['class' => 'far fa-calendar me-1']);
                    echo Yii::$app->formatter->asDate($event->start_datetime) . ' at ' . Yii::$app->formatter->asTime($event->start_datetime, 'short');

                    if ($event->is_online) {
                        echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-video ms-3 me-1']) . T::t('Online'), ['class' => 'text-info']);
                    } elseif ($event->location_city) {
                        echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-map-marker-alt ms-3 me-1']) . Html::encode($event->location_city));
                    }
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'mt-2']);
                    echo Html::tag('span', Html::encode($registration->ticket->name), ['class' => 'badge bg-light text-dark me-1']);
                    echo Html::tag('span', $registration->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]);
                    if ($registration->checked_in_at) {
                        echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-check me-1']) . T::t('Checked In'), ['class' => 'badge bg-success ms-1']);
                    }
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Actions
            echo Html::beginTag('div', ['class' => 'col-md-4 text-md-end mt-3 mt-md-0']);
                echo Html::a(
                    T::t('View Details'),
                    ['event/registration', 'token' => $registration->confirmation_token],
                    ['class' => 'btn btn-sm btn-outline-primary']
                );
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');
echo Html::endTag('div');
