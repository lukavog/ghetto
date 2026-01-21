<?php

/**
 * Deal Update View
 *
 * @var yii\web\View $this
 * @var app\models\crm\Deal $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Deal') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-deals-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Deals'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', ['model' => $model]);

echo Html::endTag('div');
