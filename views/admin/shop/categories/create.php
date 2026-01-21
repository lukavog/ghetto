<?php

/**
 * Create Category View
 *
 * @var yii\web\View $this
 * @var app\models\ProductCategory $model
 * @var array $parentCategories
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Category');

echo Html::beginTag('div', ['class' => 'admin-categories-create']);

    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to list'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    echo $this->render('_form', [
        'model' => $model,
        'parentCategories' => $parentCategories,
    ]);

echo Html::endTag('div');
