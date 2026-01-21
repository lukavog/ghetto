<?php
use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Community');

echo Html::beginTag('div', ['class' => 'mb-4']);
    echo Html::a(Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']);
echo Html::endTag('div');

echo $this->render('_form', ['model' => $model, 'organizations' => $organizations]);
