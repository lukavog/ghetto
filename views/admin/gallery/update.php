<?php

/**
 * Update Gallery View
 *
 * @var yii\web\View $this
 * @var app\models\Gallery $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Update Gallery') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-gallery-update']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Galleries'), ['index'], ['class' => 'btn btn-outline-secondary']);
        echo Html::a(Html::tag('i', '', ['class' => 'fas fa-eye me-2']) . T::t('View Gallery'), ['view', 'id' => $model->id], ['class' => 'btn btn-outline-info']);
    echo Html::endTag('div');

    // Form
    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
