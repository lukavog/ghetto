<?php

/**
 * Create Pricing Plan View
 *
 * @var yii\web\View $this
 * @var app\models\PricingPlan $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Pricing Plan');

echo Html::beginTag('div', ['class' => 'admin-pricing-create']);

    echo Html::tag('p', T::t('Add a new pricing plan.'), ['class' => 'text-muted mb-4']);

    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
