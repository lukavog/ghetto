<?php

/**
 * Product Categories Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Product Categories');

echo Html::beginTag('div', ['class' => 'admin-categories-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage product categories.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Category',
    ]);

    // Grid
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
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $indent = str_repeat('— ', $model->depth ?? 0);
                            return $indent . Html::encode($model->name);
                        },
                    ],
                    'slug',
                    [
                        'attribute' => 'parent_id',
                        'label' => T::t('Parent'),
                        'value' => function ($model) {
                            return $model->parent ? $model->parent->name : '-';
                        },
                    ],
                    'product_count',
                    'sort_order',
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure you want to delete this category?')]
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
