<?php

/**
 * Pixel Create View
 *
 * @var yii\web\View $this
 * @var app\models\Pixel $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Add Pixel');
$this->params['breadcrumbs'][] = ['label' => T::t('Marketing Pixels'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'admin-pixels-create']);

    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::tag('h4', $this->title, ['class' => 'mb-0']);
    echo Html::endTag('div');

    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
