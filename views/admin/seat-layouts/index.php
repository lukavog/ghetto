<?php

/**
 * Seat Layouts Index
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $stats
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\EventSeatLayout;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Seat Layouts');

echo Html::beginTag('div', ['class' => 'admin-seat-layouts-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage seat layouts for events.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Layout',
    ]);

    // Stats
    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total'], 'label' => T::t('Total Layouts'), 'color' => 'primary', 'icon' => 'fas fa-th'],
            ['value' => $stats['templates'], 'label' => T::t('Active Templates'), 'color' => 'success', 'icon' => 'fas fa-copy'],
            ['value' => $stats['total_seats'], 'label' => T::t('Total Seats'), 'color' => 'info', 'icon' => 'fas fa-chair'],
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
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $name = Html::a(Html::encode($model->name), ['view', 'id' => $model->id], ['class' => 'fw-medium']);
                            if ($model->description) {
                                $name .= Html::tag('br') . Html::tag('small', Html::encode(mb_substr($model->description, 0, 50)) . '...', ['class' => 'text-muted']);
                            }
                            return $name;
                        },
                    ],
                    [
                        'attribute' => 'layout_type',
                        'value' => function ($model) {
                            return $model->getTypeLabel();
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'total_seats',
                        'headerOptions' => ['style' => 'width: 100px'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            return Html::tag('span', $model->total_seats, ['class' => 'badge bg-secondary']);
                        },
                        'format' => 'raw',
                    ],
                    [
                        'attribute' => 'is_template',
                        'label' => T::t('Template'),
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            return $model->is_template
                                ? Html::tag('i', '', ['class' => 'fas fa-check text-success'])
                                : Html::tag('i', '', ['class' => 'fas fa-times text-muted']);
                        },
                        'format' => 'raw',
                    ],
                    [
                        'attribute' => 'status',
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            $class = $model->status === EventSeatLayout::STATUS_ACTIVE ? 'bg-success' : 'bg-warning';
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $class]);
                        },
                        'format' => 'raw',
                    ],
                    [
                        'attribute' => 'created_at',
                        'value' => function ($model) {
                            return Yii::$app->formatter->asDatetime($model->created_at, 'short');
                        },
                        'headerOptions' => ['style' => 'width: 140px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure you want to delete this layout?')]
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
