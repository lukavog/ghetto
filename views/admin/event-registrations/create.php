<?php

/**
 * Create Registration (Admin)
 *
 * @var yii\web\View $this
 * @var app\models\ContentEventRegistration $model
 * @var app\models\ContentEvent $event
 * @var array $ticketOptions
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Add Registration');

echo Html::beginTag('div', ['class' => 'admin-event-registrations-create']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::beginTag('div');
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Registrations'),
                ['event', 'event_id' => $event->id],
                ['class' => 'btn btn-outline-secondary']
            );
        echo Html::endTag('div');
        echo Html::beginTag('div');
            echo Html::tag('h4', Html::encode($event->content->title), ['class' => 'mb-0 text-muted']);
        echo Html::endTag('div');
    echo Html::endTag('div');

    // Info alert
    echo Html::beginTag('div', ['class' => 'alert alert-info mb-4']);
        echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
        echo T::t('This form allows you to manually register a guest for this event. The registration will be created with the selected status.');
    echo Html::endTag('div');

    // Form
    echo $this->render('_form', [
        'model' => $model,
        'event' => $event,
        'ticketOptions' => $ticketOptions,
    ]);

echo Html::endTag('div');
