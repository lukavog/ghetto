<?php

/**
 * Create Event View
 *
 * @var yii\web\View $this
 * @var app\models\Content $content
 * @var app\models\ContentEvent $event
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Event');

echo Html::beginTag('div', ['class' => 'admin-events-create']);

    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Events'),
            ['index'],
            ['class' => 'btn btn-outline-secondary']
        );
    echo Html::endTag('div');

    echo $this->render('_form', [
        'content' => $content,
        'event' => $event,
    ]);

echo Html::endTag('div');
