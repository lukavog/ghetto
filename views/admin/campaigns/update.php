<?php

/**
 * Update Campaign View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 * @var array $organizations
 * @var array $lists
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Campaign: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-campaigns-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Campaigns'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
            [
                'label' => 'Preview Email',
                'url' => ['preview', 'id' => $model->id],
                'icon' => 'fas fa-envelope',
                'class' => 'btn-outline-secondary',
                'target' => '_blank',
            ],
        ],
    ]);

    echo $this->render('_form', [
        'model' => $model,
        'organizations' => $organizations,
        'lists' => $lists,
    ]);

echo Html::endTag('div');
