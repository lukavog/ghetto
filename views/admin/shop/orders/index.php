<?php

/**
 * Orders Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalOrders
 * @var int $pendingOrders
 * @var int $processingOrders
 * @var float $totalRevenue
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\ShopHelper;
use app\models\ShopOrder;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Orders');

echo Html::beginTag('div', ['class' => 'admin-orders-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage customer orders.',
        'showCreate' => false,
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalOrders, 'label' => 'Total Orders', 'color' => 'primary'],
            ['value' => $pendingOrders, 'label' => 'Pending', 'color' => 'warning'],
            ['value' => $processingOrders, 'label' => 'Processing', 'color' => 'info'],
            ['value' => ShopHelper::formatPrice($totalRevenue), 'label' => 'Revenue', 'color' => 'success'],
        ],
    ]);

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'order_number',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->order_number));
                        },
                    ],
                    [
                        'attribute' => 'customer_email',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $html = Html::encode($model->customer_name ?: $model->customer_email);
                            if ($model->user_id) {
                                $html .= Html::tag('br');
                                $html .= Html::tag('small', T::t('Registered user'), ['class' => 'text-muted']);
                            }
                            return $html;
                        },
                    ],
                    [
                        'attribute' => 'total',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', ShopHelper::formatPrice($model->total, $model->currency));
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                ShopOrder::STATUS_PENDING => 'warning',
                                ShopOrder::STATUS_CONFIRMED => 'info',
                                ShopOrder::STATUS_PROCESSING => 'primary',
                                ShopOrder::STATUS_SHIPPED => 'secondary',
                                ShopOrder::STATUS_DELIVERED => 'success',
                                ShopOrder::STATUS_COMPLETED => 'success',
                                ShopOrder::STATUS_CANCELED => 'danger',
                                ShopOrder::STATUS_REFUNDED => 'dark',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    [
                        'attribute' => 'payment_status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->payment_status) {
                                ShopOrder::PAYMENT_PAID => 'success',
                                ShopOrder::PAYMENT_PENDING => 'warning',
                                ShopOrder::PAYMENT_FAILED => 'danger',
                                ShopOrder::PAYMENT_REFUNDED => 'info',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getPaymentStatusLabel(), ['class' => 'badge bg-' . $class]);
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
