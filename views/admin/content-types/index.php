<?php

/**
 * Content Types Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\ContentTypeSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\ContentType;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Content Types');

echo Html::beginTag('div', ['class' => 'admin-content-types-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage content templates (blog, page, news, etc.).',
        'createUrl' => ['create'],
        'createLabel' => 'Create Type',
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
                        'attribute' => 'icon',
                        'label' => '',
                        'value' => function ($model) {
                            return Html::tag('i', '', ['class' => $model->icon ?? 'fas fa-file-alt', 'style' => 'font-size: 1.5rem']);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 50px'],
                        'filter' => false,
                    ],
                    'name',
                    'label',
                    'slug',
                    [
                        'label' => T::t('Content Count'),
                        'value' => function ($model) {
                            return $model->getContentCount();
                        },
                        'headerOptions' => ['style' => 'width: 100px'],
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'status',
                        'filter' => ContentType::getStatusOptions(),
                        'value' => function ($model) {
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]);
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
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-status', 'id' => $model->id],
                                    $model->status == ContentType::STATUS_ACTIVE
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure? This will fail if content exists.')]
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
