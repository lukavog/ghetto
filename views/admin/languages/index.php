<?php

/**
 * Languages Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\LanguageSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Languages');

echo Html::beginTag('div', ['class' => 'admin-languages-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage supported languages for your application.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Language',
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
                        'attribute' => 'lang_code',
                        'label' => T::t('Code'),
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->lang_code));
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    'name',
                    [
                        'attribute' => 'enabled',
                        'filter' => [1 => T::t('Yes'), 0 => T::t('No')],
                        'value' => function ($model) {
                            $class = $model->enabled ? 'success' : 'secondary';
                            $text = $model->enabled ? T::t('Yes') : T::t('No');
                            return Html::tag('span', $text, ['class' => 'badge bg-' . $class]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'is_default',
                        'label' => T::t('Default'),
                        'filter' => [1 => T::t('Yes'), 0 => T::t('No')],
                        'value' => function ($model) {
                            if ($model->is_default) {
                                return Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-star']) . ' ' . T::t('Default'), ['class' => 'badge bg-warning text-dark']);
                            }
                            return Html::tag('span', '-', ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'sort_order',
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $items = [
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-enabled', 'id' => $model->id],
                                    $model->enabled
                                ),
                            ];

                            // Set as default (if not already default)
                            if (!$model->is_default) {
                                $items[] = AdminActionsDropdown::item(
                                    'Set as Default',
                                    ['set-default', 'id' => $model->id],
                                    'fas fa-star',
                                    ['type' => 'ajax', 'class' => 'text-warning']
                                );
                            }

                            // Delete (if not default)
                            if (!$model->is_default) {
                                $items[] = AdminActionsDropdown::divider();
                                $items[] = AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this language?']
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
