<?php

/**
 * My Registrations View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEventRegistration[] $registrations
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\models\ContentEventRegistration;

$this->title = T::t('My Event Registrations');

echo Html::beginTag('div', ['class' => 'event-my-registrations']);

    // Header
    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::tag('h1', T::t('My Registrations'), ['class' => 'h2']);
        echo Html::tag('p', T::t('View and manage your event registrations.'), ['class' => 'text-muted']);
    echo Html::endTag('div');

    if (empty($registrations)) {
        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-body text-center py-5']);
                echo Html::tag('i', '', ['class' => 'fas fa-calendar-times fa-3x text-muted mb-3']);
                echo Html::tag('h4', T::t('No Registrations Yet'), ['class' => 'text-muted']);
                echo Html::tag('p', T::t('You haven\'t registered for any events.'), ['class' => 'text-muted']);
                echo Html::a(T::t('Browse Events'), ['event/index'], ['class' => 'btn btn-primary']);
            echo Html::endTag('div');
        echo Html::endTag('div');
    } else {
        // Group by upcoming/past
        $upcoming = [];
        $past = [];
        $now = time();

        foreach ($registrations as $reg) {
            $eventTime = strtotime($reg->event->start_datetime);
            if ($eventTime > $now) {
                $upcoming[] = $reg;
            } else {
                $past[] = $reg;
            }
        }

        // Upcoming events
        if (!empty($upcoming)) {
            echo Html::tag('h4', T::t('Upcoming Events'), ['class' => 'mb-3']);
            foreach ($upcoming as $registration) {
                echo $this->render('_registration-card', ['registration' => $registration]);
            }
        }

        // Past events
        if (!empty($past)) {
            echo Html::tag('h4', T::t('Past Events'), ['class' => 'mb-3 mt-4']);
            foreach ($past as $registration) {
                echo $this->render('_registration-card', ['registration' => $registration]);
            }
        }
    }

echo Html::endTag('div');
