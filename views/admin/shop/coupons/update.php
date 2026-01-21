<?php

/**
 * Update Coupon View
 *
 * @var yii\web\View $this
 * @var app\models\ShopCoupon $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Coupon') . ': ' . $model->code;

echo Html::beginTag('div', ['class' => 'admin-coupons-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Coupons'),
    ]);

    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
