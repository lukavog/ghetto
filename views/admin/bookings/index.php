<?php

/**
 * Bookings Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalBookings
 * @var int $todayBookings
 * @var int $pendingBookings
 * @var int $confirmedBookings
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Booking;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Bookings');

echo Html::beginTag('div', ['class' => 'admin-bookings-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage customer bookings and appointments.',
        'showCreate' => false,
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalBookings, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $todayBookings, 'label' => 'Today', 'color' => 'info'],
            ['value' => $pendingBookings, 'label' => 'Pending', 'color' => 'warning'],
            ['value' => $confirmedBookings, 'label' => 'Confirmed', 'color' => 'success'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'booking_number',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->booking_number));
                        },
                    ],
                    [
                        'attribute' => 'service_id',
                        'label' => T::t('Service'),
                        'value' => function ($model) {
                            return $model->service ? $model->service->name : '-';
                        },
                    ],
                    'customer_name',
                    [
                        'attribute' => 'date',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Yii::$app->formatter->asDate($model->date) . Html::tag('br') .
                                   Html::tag('small', $model->start_time . ' - ' . $model->end_time, ['class' => 'text-muted']);
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Booking::STATUS_PENDING => 'warning',
                                Booking::STATUS_CONFIRMED => 'success',
                                Booking::STATUS_COMPLETED => 'primary',
                                Booking::STATUS_CANCELED => 'danger',
                                Booking::STATUS_NO_SHOW => 'dark',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
