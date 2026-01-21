<?php

/**
 * Create Language View
 *
 * @var yii\web\View $this
 * @var app\models\Language $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Add Language');

echo Html::beginTag('div', ['class' => 'admin-languages-create']);

    // Back button
    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Languages'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    // Form card
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-globe me-2']) . T::t('Add New Language'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo $this->render('_form', ['model' => $model]);
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
