<?php

/**
 * Update Content Tag View
 *
 * @var yii\web\View $this
 * @var app\models\ContentTag $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Tag') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-content-tags-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Tags'),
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
