<?php

/**
 * Create Campaign View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 * @var array $organizations
 * @var array $lists
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Campaign');

echo Html::beginTag('div', ['class' => 'admin-campaigns-create']);

    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Campaigns'),
            ['index'],
            ['class' => 'btn btn-outline-secondary']
        );
    echo Html::endTag('div');

    echo $this->render('_form', [
        'model' => $model,
        'organizations' => $organizations,
        'lists' => $lists,
    ]);

echo Html::endTag('div');
