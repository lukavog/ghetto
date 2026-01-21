<?php

/**
 * View CRM Deal
 *
 * @var yii\web\View $this
 * @var app\models\CrmDeal $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\InvoiceHelper;
use app\models\CrmDeal;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Deal') . ': ' . $model->name;

// Determine status badge class
$statusClass = match ($model->stage) {
    CrmDeal::STAGE_WON => 'success',
    CrmDeal::STAGE_LOST => 'danger',
    default => 'primary',
};

echo Html::beginTag('div', ['class' => 'admin-crm-deals-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Deals'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure?'),
                ],
            ],
        ],
    ]);

    // Deal Details card
    echo AdminCard::widget([
        'title' => T::t('Deal Details'),
        'icon' => 'fas fa-handshake',
        'headerActions' => Html::tag('span', $model->getStageLabel(), ['class' => 'badge bg-' . $statusClass]),
        'content' => DetailView::widget([
            'model' => $model,
            'options' => ['class' => 'table table-striped'],
            'attributes' => [
                'id',
                'name',
                ['attribute' => 'contact_id', 'value' => $model->contact ? $model->contact->first_name . ' ' . $model->contact->last_name : '-'],
                ['attribute' => 'value', 'value' => InvoiceHelper::formatAmount($model->value)],
                ['attribute' => 'stage', 'value' => $model->getStageLabel()],
                'probability',
                'expected_close_date:date',
                'won_at:datetime',
                'lost_at:datetime',
                'lost_reason',
                'created_at:datetime',
            ],
        ]),
    ]);

echo Html::endTag('div');
