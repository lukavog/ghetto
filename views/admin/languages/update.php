<?php

/**
 * Update Language View
 *
 * @var yii\web\View $this
 * @var app\models\Language $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Edit Language') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-languages-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Languages'),
    ]);

    // Form card
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-globe me-2']) . T::t('Edit Language'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo $this->render('_form', ['model' => $model]);
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
