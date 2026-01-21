<?php
use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('CRM Tags');

echo Html::beginTag('div', ['class' => 'admin-crm-tags-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage contact tags for segmentation.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Tag',
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    'id',
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('span', Html::encode($model->name), ['class' => 'badge', 'style' => 'background-color: ' . $model->color]);
                        },
                    ],
                    'description',
                    'usage_count',
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure?')]
                                ),
                            ];
                        },
                    ],
                ],
            ]);
        echo Html::endTag('div');
    echo Html::endTag('div');
echo Html::endTag('div');
