<?php

/**
 * Update Invoice View
 *
 * @var yii\web\View $this
 * @var app\models\Invoice $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Invoice') . ': ' . $model->invoice_number;

echo Html::beginTag('div', ['class' => 'admin-invoices-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Invoices'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', ['model' => $model]);

echo Html::endTag('div');
