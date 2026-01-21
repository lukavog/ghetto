<?php

/**
 * Update Campaign List View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaignList $model
 * @var array $organizations
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update List: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-campaign-lists-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Campaign Lists'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
            [
                'label' => 'Preview Recipients',
                'url' => ['preview-recipients', 'id' => $model->id],
                'icon' => 'fas fa-users',
                'class' => 'btn-outline-secondary',
            ],
        ],
    ]);

    echo $this->render('_form', [
        'model' => $model,
        'organizations' => $organizations,
    ]);

echo Html::endTag('div');
