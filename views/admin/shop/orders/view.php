<?php

/**
 * View Order
 *
 * @var yii\web\View $this
 * @var app\models\ShopOrder $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\widgets\DetailView;
use yii\grid\GridView;
use yii\data\ArrayDataProvider;
use app\helpers\T;
use app\helpers\RbacHelper;
use app\helpers\ShopHelper;
use app\models\ShopOrder;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Order') . ': ' . $model->order_number;

$statusClass = match ($model->status) {
    ShopOrder::STATUS_PENDING => 'warning',
    ShopOrder::STATUS_COMPLETED => 'success',
    ShopOrder::STATUS_CANCELED => 'danger',
    default => 'primary',
};

echo Html::beginTag('div', ['class' => 'admin-orders-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => 'Orders',
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main details
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Order info
            echo AdminCard::widget([
                'title' => 'Order Details',
                'icon' => 'fas fa-shopping-cart',
                'headerActions' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'order_number',
                            'format' => 'raw',
                            'value' => Html::tag('code', Html::encode($model->order_number)),
                        ],
                        [
                            'attribute' => 'user_id',
                            'label' => T::t('Customer'),
                            'value' => $model->user ? $model->user->username : T::t('Guest'),
                        ],
                        'customer_name',
                        'customer_email:email',
                        'customer_phone',
                        [
                            'attribute' => 'total',
                            'value' => ShopHelper::formatPrice($model->total, $model->currency),
                        ],
                        'created_at:datetime',
                    ],
                ]),
            ]);

            // Order items
            $itemsProvider = new ArrayDataProvider([
                'allModels' => $model->items,
                'pagination' => false,
            ]);

            $itemsGridContent = GridView::widget([
                'dataProvider' => $itemsProvider,
                'tableOptions' => ['class' => 'table mb-0'],
                'layout' => '{items}',
                'columns' => [
                    [
                        'attribute' => 'name',
                        'label' => T::t('Product'),
                        'format' => 'raw',
                        'value' => function ($item) {
                            $html = Html::encode($item->name);
                            if ($item->variant_name) {
                                $html .= Html::tag('br');
                                $html .= Html::tag('small', Html::encode($item->variant_name), ['class' => 'text-muted']);
                            }
                            return $html;
                        },
                    ],
                    'sku',
                    [
                        'attribute' => 'unit_price',
                        'label' => T::t('Price'),
                        'value' => function ($item) {
                            return ShopHelper::formatPrice($item->unit_price);
                        },
                    ],
                    'quantity',
                    [
                        'label' => T::t('Subtotal'),
                        'value' => function ($item) {
                            return ShopHelper::formatPrice($item->unit_price * $item->quantity);
                        },
                    ],
                ],
            ]);

            echo AdminCard::widget([
                'title' => 'Order Items',
                'icon' => 'fas fa-list',
                'content' => $itemsGridContent,
            ]);

            // Shipping address
            if ($model->shipping_address) {
                $shippingAddress = $model->shipping_address;
                if (is_array($shippingAddress)) {
                    $shippingAddress = implode("\n", array_filter($shippingAddress));
                }
                echo AdminCard::widget([
                    'title' => 'Shipping Address',
                    'icon' => 'fas fa-shipping-fast',
                    'content' => Html::tag('pre', Html::encode($shippingAddress), ['class' => 'mb-0']),
                ]);
            }

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Update status
            if (RbacHelper::checkAccess('updateOrderStatus')) {
                ob_start();
                $form = ActiveForm::begin(['action' => ['update-status', 'id' => $model->id]]);

                    echo Html::dropDownList('status', $model->status, ShopOrder::getStatusOptions(), ['class' => 'form-select mb-3']);

                    echo Html::submitButton(
                        Html::tag('i', '', ['class' => 'fas fa-save me-2']) . T::t('Update Status'),
                        ['class' => 'btn btn-primary w-100']
                    );

                ActiveForm::end();
                $updateStatusContent = ob_get_clean();

                echo AdminCard::widget([
                    'title' => 'Update Status',
                    'icon' => 'fas fa-edit',
                    'content' => $updateStatusContent,
                ]);
            }

            // Payment info
            echo AdminCard::widget([
                'title' => 'Payment',
                'icon' => 'fas fa-credit-card',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-sm mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'payment_status',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                $class = $model->payment_status === ShopOrder::PAYMENT_PAID ? 'success' : 'warning';
                                return Html::tag('span', $model->getPaymentStatusLabel(), ['class' => 'badge bg-' . $class]);
                            },
                        ],
                        'payment_method',
                        [
                            'attribute' => 'subtotal',
                            'value' => ShopHelper::formatPrice($model->subtotal, $model->currency),
                        ],
                        [
                            'attribute' => 'shipping_cost',
                            'value' => ShopHelper::formatPrice($model->shipping_cost, $model->currency),
                        ],
                        [
                            'attribute' => 'tax_amount',
                            'value' => ShopHelper::formatPrice($model->tax_amount, $model->currency),
                        ],
                        [
                            'attribute' => 'discount_amount',
                            'value' => $model->discount_amount ? '-' . ShopHelper::formatPrice($model->discount_amount, $model->currency) : '-',
                        ],
                        [
                            'attribute' => 'total',
                            'format' => 'raw',
                            'value' => Html::tag('strong', ShopHelper::formatPrice($model->total, $model->currency)),
                        ],
                    ],
                ]),
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
