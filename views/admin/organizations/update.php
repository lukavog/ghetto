<?php

/**
 * Update Organization View
 *
 * @var yii\web\View $this
 * @var app\models\Organization $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Organization') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-organizations-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Organizations'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
