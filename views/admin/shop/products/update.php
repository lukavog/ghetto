<?php

/**
 * Update Product View
 *
 * @var yii\web\View $this
 * @var app\models\Product $model
 * @var array $categories
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Product') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-products-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Products'),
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
        'categories' => $categories,
    ]);

echo Html::endTag('div');
