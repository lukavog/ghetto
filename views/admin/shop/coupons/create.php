<?php

/**
 * Create Coupon View
 *
 * @var yii\web\View $this
 * @var app\models\ShopCoupon $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Coupon');

echo Html::beginTag('div', ['class' => 'admin-coupons-create']);

    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to list'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
