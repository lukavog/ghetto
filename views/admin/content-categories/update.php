<?php

/**
 * Content Category Update View
 *
 * @var yii\web\View $this
 * @var app\models\ContentCategory $model
 * @var array $contentTypes
 * @var array $parents
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Edit: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-content-categories-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Categories'),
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
        'contentTypes' => $contentTypes,
        'parents' => $parents,
    ]);

echo Html::endTag('div');
