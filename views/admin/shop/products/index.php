<?php

/**
 * Products Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalProducts
 * @var int $activeProducts
 * @var int $lowStockProducts
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\ShopHelper;
use app\models\Product;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Products');

echo Html::beginTag('div', ['class' => 'admin-products-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage shop products and inventory.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Product',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalProducts, 'label' => 'Total Products', 'color' => 'primary'],
            ['value' => $activeProducts, 'label' => 'Active', 'color' => 'success'],
            ['value' => $lowStockProducts, 'label' => 'Low Stock', 'color' => 'warning'],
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
                        'label' => T::t('Image'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            if ($model->hasFeaturedImage()) {
                                return Html::img($model->getFeaturedImageThumbUrl(), [
                                    'class' => 'img-thumbnail',
                                    'style' => 'width: 60px; height: 45px; object-fit: cover;',
                                    'alt' => Html::encode($model->name),
                                ]);
                            }
                            return Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-image text-muted']), [
                                'class' => 'd-flex align-items-center justify-content-center bg-light rounded',
                                'style' => 'width: 60px; height: 45px;',
                            ]);
                        },
                    ],
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $html = Html::tag('strong', Html::encode($model->name));
                            if ($model->sku) {
                                $html .= Html::tag('br');
                                $html .= Html::tag('small', 'SKU: ' . Html::encode($model->sku), ['class' => 'text-muted']);
                            }
                            return $html;
                        },
                    ],
                    [
                        'attribute' => 'type',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $icons = [
                                Product::TYPE_PHYSICAL => 'fa-box',
                                Product::TYPE_DIGITAL => 'fa-download',
                                Product::TYPE_SERVICE => 'fa-concierge-bell',
                            ];
                            $icon = $icons[$model->type] ?? 'fa-box';
                            return Html::tag('i', '', ['class' => 'fas ' . $icon . ' me-1']) . $model->getTypeLabel();
                        },
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'price',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $html = Html::tag('strong', ShopHelper::formatPrice($model->price));
                            if ($model->compare_price && $model->compare_price > $model->price) {
                                $html .= Html::tag('br');
                                $html .= Html::tag('small', Html::tag('s', ShopHelper::formatPrice($model->compare_price)), ['class' => 'text-muted']);
                            }
                            return $html;
                        },
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'quantity',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if (!$model->track_inventory) {
                                return Html::tag('span', T::t('Unlimited'), ['class' => 'text-muted']);
                            }
                            $class = $model->quantity < 10 ? 'text-danger' : 'text-success';
                            return Html::tag('span', $model->quantity, ['class' => $class]);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'is_featured',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->is_featured
                                ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-warning text-dark'])
                                : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Product::STATUS_ACTIVE => 'success',
                                Product::STATUS_DRAFT => 'warning',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $items = [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::publishItem(
                                    ['toggle-status', 'id' => $model->id],
                                    $model->status === Product::STATUS_ACTIVE
                                ),
                                AdminActionsDropdown::featuredItem(
                                    ['toggle-featured', 'id' => $model->id],
                                    $model->is_featured
                                ),
                            ];
                            if ($model->status !== Product::STATUS_DELETED) {
                                $items[] = AdminActionsDropdown::archiveItem(
                                    ['hide', 'id' => $model->id]
                                );
                            }
                            $items[] = AdminActionsDropdown::divider();
                            $items[] = AdminActionsDropdown::deleteItem(
                                ['delete', 'id' => $model->id],
                                ['confirm' => T::t('Are you sure you want to delete this product?')]
                            );
                            return $items;
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
