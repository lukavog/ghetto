<?php

/**
 * Variable Update View
 *
 * @var yii\web\View $this
 * @var app\models\Variable $model
 * @var array $entityTypes
 * @var array $dataTypes
 * @var array $groups
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Variable') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-variables-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Variables'),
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
        'entityTypes' => $entityTypes,
        'dataTypes' => $dataTypes,
        'groups' => $groups,
    ]);

echo Html::endTag('div');
