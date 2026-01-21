<?php

/**
 * Payments Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $stats
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\PaymentHelper;
use app\models\PaymentTransaction;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Payments');

echo Html::beginTag('div', ['class' => 'admin-payments-index']);

    echo AdminIndexHeader::widget([
        'description' => 'View and manage payment transactions.',
        'showCreate' => false,
        'actions' => [
            ['label' => 'Payment Providers', 'url' => ['providers'], 'icon' => 'fas fa-cog', 'class' => 'btn-outline-primary'],
        ],
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total_transactions'] ?? 0, 'label' => 'Transactions', 'color' => 'primary'],
            ['value' => PaymentHelper::formatAmount($stats['total_amount'] ?? 0), 'label' => 'Total Revenue', 'color' => 'success'],
            ['value' => $stats['pending_count'] ?? 0, 'label' => 'Pending', 'color' => 'warning'],
            ['value' => PaymentHelper::formatAmount($stats['refunded_amount'] ?? 0), 'label' => 'Refunded', 'color' => 'danger'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    [
                        'attribute' => 'transaction_id',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->transaction_id));
                        },
                    ],
                    [
                        'attribute' => 'provider',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $icon = $model->provider === 'stripe' ? 'fa-cc-stripe' : 'fa-cc-paypal';
                            return Html::tag('i', '', ['class' => 'fab ' . $icon . ' me-1']) . ucfirst($model->provider);
                        },
                    ],
                    [
                        'attribute' => 'amount',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', PaymentHelper::formatAmount($model->amount, $model->currency));
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                PaymentTransaction::STATUS_COMPLETED => 'success',
                                PaymentTransaction::STATUS_PENDING => 'warning',
                                PaymentTransaction::STATUS_FAILED => 'danger',
                                PaymentTransaction::STATUS_REFUNDED => 'info',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'entity_type',
                        'value' => function ($model) {
                            return $model->entity_type ? $model->entity_type . ' #' . $model->entity_id : '-';
                        },
                    ],
                    [
                        'attribute' => 'created_at',
                        'format' => 'datetime',
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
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
