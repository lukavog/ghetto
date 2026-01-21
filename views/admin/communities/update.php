<?php

/**
 * Community Update View
 *
 * @var yii\web\View $this
 * @var app\models\Community $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Community') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-communities-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Communities'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', ['model' => $model, 'organizations' => $organizations]);

echo Html::endTag('div');
