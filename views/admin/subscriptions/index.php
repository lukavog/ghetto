<?php

/**
 * Subscriptions Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalSubscriptions
 * @var int $activeSubscriptions
 * @var int $trialSubscriptions
 * @var float $mrr
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\InvoiceHelper;
use app\models\Subscription;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Subscriptions');

echo Html::beginTag('div', ['class' => 'admin-subscriptions-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage recurring subscriptions.',
        'showCreate' => false,
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalSubscriptions, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $activeSubscriptions, 'label' => 'Active', 'color' => 'success'],
            ['value' => $trialSubscriptions, 'label' => 'Trialing', 'color' => 'warning'],
            ['value' => InvoiceHelper::formatAmount($mrr), 'label' => 'MRR', 'color' => 'info'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    'id',
                    [
                        'attribute' => 'user_id',
                        'label' => T::t('Customer'),
                        'value' => function ($model) {
                            return $model->user ? $model->user->username : '-';
                        },
                    ],
                    'plan_name',
                    [
                        'attribute' => 'amount',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', InvoiceHelper::formatAmount($model->amount, $model->currency));
                        },
                    ],
                    'billing_period',
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Subscription::STATUS_ACTIVE => 'success',
                                Subscription::STATUS_TRIALING => 'warning',
                                Subscription::STATUS_PAST_DUE => 'danger',
                                Subscription::STATUS_CANCELED => 'secondary',
                                Subscription::STATUS_PAUSED => 'info',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    'next_billing_date:date',
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
