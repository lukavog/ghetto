<?php

/**
 * View Subscription
 *
 * @var yii\web\View $this
 * @var app\models\Subscription $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\InvoiceHelper;
use app\models\Subscription;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Subscription') . ': ' . $model->plan_name;

$statusClass = match ($model->status) {
    Subscription::STATUS_ACTIVE => 'success',
    Subscription::STATUS_TRIALING => 'warning',
    Subscription::STATUS_CANCELED => 'secondary',
    default => 'primary',
};

echo Html::beginTag('div', ['class' => 'admin-subscriptions-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => 'Subscriptions',
        'actions' => [
            [
                'label' => 'Pause',
                'url' => ['pause', 'id' => $model->id],
                'icon' => 'fas fa-pause',
                'class' => 'btn-warning',
                'visible' => $model->status === Subscription::STATUS_ACTIVE,
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Resume',
                'url' => ['resume', 'id' => $model->id],
                'icon' => 'fas fa-play',
                'class' => 'btn-success',
                'visible' => $model->status === Subscription::STATUS_PAUSED,
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Cancel',
                'url' => ['cancel', 'id' => $model->id],
                'icon' => 'fas fa-times',
                'class' => 'btn-danger',
                'visible' => !in_array($model->status, [Subscription::STATUS_CANCELED]),
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure you want to cancel this subscription?'),
                ],
            ],
        ],
    ]);

    echo AdminCard::widget([
        'title' => 'Subscription Details',
        'icon' => 'fas fa-sync-alt',
        'headerActions' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]),
        'content' => DetailView::widget([
            'model' => $model,
            'options' => ['class' => 'table table-striped mb-0'],
            'attributes' => [
                'id',
                [
                    'attribute' => 'user_id',
                    'value' => $model->user ? $model->user->username : '-',
                ],
                'plan_name',
                [
                    'attribute' => 'amount',
                    'value' => InvoiceHelper::formatAmount($model->amount, $model->currency) . ' / ' . $model->billing_period,
                ],
                'trial_ends_at:datetime',
                'current_period_start:datetime',
                'current_period_end:datetime',
                'next_billing_date:date',
                'canceled_at:datetime',
                'created_at:datetime',
            ],
        ]),
    ]);

echo Html::endTag('div');
