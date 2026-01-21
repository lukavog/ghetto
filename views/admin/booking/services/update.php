<?php

/**
 * Update Booking Service View
 *
 * @var yii\web\View $this
 * @var app\models\BookingService $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Booking Service') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-booking-services-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Booking Services'),
    ]);

    echo $this->render('_form', ['model' => $model]);

echo Html::endTag('div');
