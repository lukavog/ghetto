<?php

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Variable;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

/** @var yii\web\View $this */
/** @var app\models\search\VariableSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $entityTypes */
/** @var array $dataTypes */
/** @var array $groups */
/** @var array $statuses */

$this->title = T::t('Variables');

echo Html::beginTag('div', ['class' => 'admin-variables-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage custom field definitions for users, organizations, and other entities.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Variable',
    ]);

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
                        'attribute' => 'variable_key',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->variable_key));
                        },
                    ],
                    [
                        'attribute' => 'name',
                        'value' => function ($model) {
                            return $model->name;
                        },
                    ],
                    [
                        'attribute' => 'entity_type',
                        'filter' => $entityTypes,
                        'value' => function ($model) use ($entityTypes) {
                            return $entityTypes[$model->entity_type] ?? $model->entity_type;
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'data_type',
                        'filter' => $dataTypes,
                        'value' => function ($model) use ($dataTypes) {
                            return $dataTypes[$model->data_type] ?? $model->data_type;
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'variable_group',
                        'filter' => $groups,
                        'value' => function ($model) use ($groups) {
                            return $groups[$model->variable_group] ?? $model->variable_group;
                        },
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'status',
                        'filter' => $statuses,
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = $model->status == Variable::STATUS_ACTIVE ? 'success' : 'secondary';
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'show_in_settings',
                        'filter' => [0 => T::t('No'), 1 => T::t('Yes')],
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->show_in_settings
                                ? Html::tag('i', '', ['class' => 'fas fa-check text-success'])
                                : Html::tag('i', '', ['class' => 'fas fa-times text-muted']);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $items = [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-status', 'id' => $model->id],
                                    $model->status == Variable::STATUS_ACTIVE
                                ),
                            ];

                            // Only show delete if not system variable
                            if (!$model->is_system) {
                                $items[] = AdminActionsDropdown::divider();
                                $items[] = AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure you want to delete this variable?')]
                                );
                            }

                            return $items;
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
