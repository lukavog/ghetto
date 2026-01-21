<?php

/**
 * Content Categories Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\ContentCategorySearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $contentTypes
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use app\helpers\T;
use app\models\ContentCategory;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Categories');

echo Html::beginTag('div', ['class' => 'admin-content-categories-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage content categories.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Category',
    ]);

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    [
                        'attribute' => 'name',
                        'value' => function ($model) {
                            $prefix = str_repeat('— ', $model->getDepth());
                            return $prefix . Html::encode($model->name);
                        },
                        'format' => 'raw',
                    ],
                    'slug',
                    [
                        'attribute' => 'content_type_id',
                        'label' => T::t('Type'),
                        'filter' => $contentTypes,
                        'value' => function ($model) {
                            return $model->contentType ? Html::encode($model->contentType->label) : T::t('All Types');
                        },
                    ],
                    [
                        'label' => T::t('Content'),
                        'value' => function ($model) {
                            return $model->getContentCount();
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'status',
                        'filter' => ContentCategory::getStatusOptions(),
                        'value' => function ($model) {
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . ($model->status == ContentCategory::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary')]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(['delete', 'id' => $model->id]),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
