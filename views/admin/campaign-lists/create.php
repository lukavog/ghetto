<?php

/**
 * Create Campaign List View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaignList $model
 * @var array $organizations
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create List');

echo Html::beginTag('div', ['class' => 'admin-campaign-lists-create']);

    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Lists'),
            ['index'],
            ['class' => 'btn btn-outline-secondary']
        );
    echo Html::endTag('div');

    echo $this->render('_form', [
        'model' => $model,
        'organizations' => $organizations,
    ]);

echo Html::endTag('div');
