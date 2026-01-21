<?php

/**
 * Booking Services Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\BookingHelper;
use app\models\BookingService;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Booking Services');

echo Html::beginTag('div', ['class' => 'admin-booking-services-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage bookable services and their availability.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Service',
    ]);

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    'id',
                    'name',
                    [
                        'attribute' => 'duration',
                        'value' => function ($model) {
                            return BookingHelper::formatDuration($model->duration);
                        },
                    ],
                    [
                        'attribute' => 'price',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', BookingHelper::formatPrice($model->price));
                        },
                    ],
                    'max_capacity',
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = $model->status === BookingService::STATUS_ACTIVE ? 'success' : 'secondary';
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $isActive = $model->status === BookingService::STATUS_ACTIVE;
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
