<?php

/**
 * View Booking
 *
 * @var yii\web\View $this
 * @var app\models\Booking $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\RbacHelper;
use app\helpers\BookingHelper;
use app\models\Booking;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = T::t('Booking') . ': ' . $model->booking_number;

$statusClass = match ($model->status) {
    Booking::STATUS_CONFIRMED => 'success',
    Booking::STATUS_PENDING => 'warning',
    Booking::STATUS_CANCELED => 'danger',
    default => 'primary',
};

echo Html::beginTag('div', ['class' => 'admin-bookings-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => 'Bookings',
        'actions' => [
            [
                'label' => 'Confirm',
                'url' => ['confirm', 'id' => $model->id],
                'icon' => 'fas fa-check',
                'class' => 'btn-success',
                'visible' => $model->status === Booking::STATUS_PENDING && RbacHelper::checkAccess('confirmBooking'),
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Check In',
                'url' => ['check-in', 'id' => $model->id],
                'icon' => 'fas fa-user-check',
                'class' => 'btn-primary',
                'visible' => $model->status === Booking::STATUS_CONFIRMED && RbacHelper::checkAccess('checkInBooking'),
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Cancel',
                'url' => ['cancel', 'id' => $model->id],
                'icon' => 'fas fa-times',
                'class' => 'btn-danger',
                'visible' => in_array($model->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED]) && RbacHelper::checkAccess('cancelBooking'),
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure you want to cancel this booking?'),
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            echo AdminCard::widget([
                'title' => 'Booking Details',
                'icon' => 'fas fa-calendar-check',
                'headerActions' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'booking_number',
                            'format' => 'raw',
                            'value' => Html::tag('code', Html::encode($model->booking_number)),
                        ],
                        [
                            'attribute' => 'service_id',
                            'value' => $model->service ? $model->service->name : '-',
                        ],
                        'customer_name',
                        'customer_email:email',
                        'customer_phone',
                        [
                            'label' => T::t('Date & Time'),
                            'value' => Yii::$app->formatter->asDate($model->date) . ' ' . $model->start_time . ' - ' . $model->end_time,
                        ],
                        'participants',
                        [
                            'attribute' => 'price',
                            'value' => BookingHelper::formatPrice($model->price),
                        ],
                        'confirmed_at:datetime',
                        'check_in_at:datetime',
                        'created_at:datetime',
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            echo AdminCard::widget([
                'title' => 'Notes',
                'icon' => 'fas fa-sticky-note',
                'content' => $model->notes
                    ? Html::encode($model->notes)
                    : Html::tag('span', T::t('No notes'), ['class' => 'text-muted']),
            ]);

            if ($model->cancel_reason) {
                echo AdminCard::widget([
                    'title' => 'Cancellation Reason',
                    'icon' => 'fas fa-ban',
                    'options' => ['class' => 'card mb-4 border-danger'],
                    'headerOptions' => ['class' => 'card-header bg-danger text-white'],
                    'content' => Html::encode($model->cancel_reason),
                ]);
            }

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
