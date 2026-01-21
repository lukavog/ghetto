<?php

/**
 * View Affiliate
 *
 * @var yii\web\View $this
 * @var app\models\Affiliate $model
 * @var array $stats
 * @var yii\data\ActiveDataProvider $commissionsProvider
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\RbacHelper;
use app\helpers\AffiliateHelper;
use app\models\Affiliate;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = T::t('Affiliate') . ': ' . ($model->user ? $model->user->username : $model->code);

// Determine status badge class
$statusClass = match ($model->status) {
    Affiliate::STATUS_ACTIVE => 'success',
    Affiliate::STATUS_PENDING => 'warning',
    default => 'secondary',
};

echo Html::beginTag('div', ['class' => 'admin-affiliates-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Affiliates'),
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Affiliate Details card
            echo AdminCard::widget([
                'title' => T::t('Affiliate Details'),
                'icon' => 'fas fa-users',
                'headerActions' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped'],
                    'attributes' => [
                        'id',
                        ['attribute' => 'user_id', 'value' => $model->user ? $model->user->username : '-'],
                        ['attribute' => 'code', 'format' => 'raw', 'value' => Html::tag('code', Html::encode($model->code))],
                        ['attribute' => 'commission_rate', 'value' => $model->commission_rate . '%'],
                        'cookie_days',
                        'total_clicks',
                        'total_conversions',
                        ['attribute' => 'conversion_rate', 'value' => ($stats['conversion_rate'] ?? 0) . '%'],
                        ['attribute' => 'total_earned', 'value' => AffiliateHelper::getConfig('currencySymbol', '$') . number_format($model->total_earned, 2)],
                        ['attribute' => 'total_paid', 'value' => AffiliateHelper::getConfig('currencySymbol', '$') . number_format($model->total_paid, 2)],
                        ['attribute' => 'available_balance', 'format' => 'raw', 'value' => Html::tag('strong', AffiliateHelper::getConfig('currencySymbol', '$') . number_format($stats['available_balance'] ?? 0, 2))],
                        'approved_at:datetime',
                        'created_at:datetime',
                    ],
                ]),
            ]);

            // Recent Commissions card
            echo AdminCard::widget([
                'title' => T::t('Recent Commissions'),
                'icon' => 'fas fa-coins',
                'content' => GridView::widget([
                    'dataProvider' => $commissionsProvider,
                    'tableOptions' => ['class' => 'table table-sm'],
                    'layout' => '{items}',
                    'columns' => [
                        'type',
                        [
                            'attribute' => 'order_amount',
                            'value' => function ($model) {
                                return AffiliateHelper::getConfig('currencySymbol', '$') . number_format($model->order_amount, 2);
                            },
                        ],
                        [
                            'attribute' => 'commission_amount',
                            'format' => 'raw',
                            'value' => function ($model) {
                                return Html::tag('strong', AffiliateHelper::getConfig('currencySymbol', '$') . number_format($model->commission_amount, 2));
                            },
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => function ($model) {
                                return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-secondary']);
                            },
                        ],
                        'created_at:datetime',
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => 'Approve',
                        'url' => ['approve', 'id' => $model->id],
                        'icon' => 'fas fa-check',
                        'class' => 'btn-success',
                        'visible' => $model->status === Affiliate::STATUS_PENDING && RbacHelper::checkAccess('approveAffiliates'),
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Suspend',
                        'url' => ['suspend', 'id' => $model->id],
                        'icon' => 'fas fa-ban',
                        'class' => 'btn-danger',
                        'visible' => $model->status === Affiliate::STATUS_ACTIVE,
                        'options' => [
                            'data-method' => 'post',
                            'data-confirm' => T::t('Are you sure?'),
                        ],
                    ],
                ],
            ]);

            // Referral URL card
            echo AdminCard::widget([
                'title' => T::t('Referral URL'),
                'icon' => 'fas fa-link',
                'content' => Html::tag('code', $model->getReferralUrl(), ['class' => 'd-block p-2 bg-light rounded text-break']),
            ]);

            // Payment Info card
            echo AdminCard::widget([
                'title' => T::t('Payment Info'),
                'icon' => 'fas fa-credit-card',
                'content' => Html::tag('p', Html::tag('strong', T::t('Method') . ': ') . ($model->payment_method ?: T::t('Not set'))) .
                             Html::tag('p', Html::tag('strong', T::t('Email') . ': ') . ($model->payment_email ?: T::t('Not set')), ['class' => 'mb-0']),
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
