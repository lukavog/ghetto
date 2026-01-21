<?php

/**
 * Update Category View
 *
 * @var yii\web\View $this
 * @var app\models\ProductCategory $model
 * @var array $parentCategories
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Category') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-categories-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Categories'),
    ]);

    echo $this->render('_form', [
        'model' => $model,
        'parentCategories' => $parentCategories,
    ]);

echo Html::endTag('div');
