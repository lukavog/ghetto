<?php

/**
 * Coupons Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\ShopHelper;
use app\models\ShopCoupon;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Coupons');

echo Html::beginTag('div', ['class' => 'admin-coupons-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage discount coupons and promo codes.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Coupon',
    ]);

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'code',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->code), ['class' => 'fs-6']);
                        },
                    ],
                    [
                        'attribute' => 'type',
                        'value' => function ($model) {
                            return $model->getTypeLabel();
                        },
                    ],
                    [
                        'attribute' => 'value',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->type === ShopCoupon::TYPE_PERCENTAGE) {
                                return $model->value . '%';
                            } elseif ($model->type === ShopCoupon::TYPE_FREE_SHIPPING) {
                                return T::t('Free');
                            }
                            return ShopHelper::formatPrice($model->value);
                        },
                    ],
                    [
                        'attribute' => 'used_count',
                        'label' => T::t('Usage'),
                        'format' => 'raw',
                        'value' => function ($model) {
                            $text = $model->used_count;
                            if ($model->usage_limit) {
                                $text .= ' / ' . $model->usage_limit;
                            }
                            return $text;
                        },
                    ],
                    [
                        'attribute' => 'expires_at',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if (!$model->expires_at) {
                                return Html::tag('span', T::t('Never'), ['class' => 'text-muted']);
                            }
                            $expired = $model->expires_at < time();
                            $class = $expired ? 'text-danger' : '';
                            return Html::tag('span', Yii::$app->formatter->asDatetime($model->expires_at), ['class' => $class]);
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $isActive = $model->status === ShopCoupon::STATUS_ACTIVE;
                            return $isActive
                                ? Html::tag('span', T::t('Active'), ['class' => 'badge bg-success'])
                                : Html::tag('span', T::t('Inactive'), ['class' => 'badge bg-secondary']);
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $isActive = $model->status === ShopCoupon::STATUS_ACTIVE;
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-status', 'id' => $model->id],
                                    $isActive
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure you want to delete this coupon?')]
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
