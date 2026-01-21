<?php

/**
 * Event-specific Registrations View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var string|null $status
 * @var int|null $ticketId
 * @var array $stats
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\ContentEventRegistration;

$this->title = T::t('Registrations: {event}', ['event' => $event->content->title]);

echo Html::beginTag('div', ['class' => 'admin-event-registrations-event']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::beginTag('div');
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Event'),
                ['/admin/events/view', 'id' => $event->id],
                ['class' => 'btn btn-outline-secondary me-2']
            );
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'd-flex gap-2']);
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-plus me-2']) . T::t('Add Registration'),
                ['create', 'event_id' => $event->id],
                ['class' => 'btn btn-success']
            );
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-qrcode me-2']) . T::t('Check-in Scanner'),
                ['scanner', 'event_id' => $event->id],
                ['class' => 'btn btn-primary']
            );
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-download me-2']) . T::t('Export'),
                ['/admin/events/export', 'id' => $event->id],
                ['class' => 'btn btn-outline-secondary']
            );
        echo Html::endTag('div');
    echo Html::endTag('div');

    // Statistics cards
    echo Html::beginTag('div', ['class' => 'row g-3 mb-4']);

        echo Html::beginTag('div', ['class' => 'col-md-2']);
            echo Html::beginTag('div', ['class' => 'card bg-primary text-white']);
                echo Html::beginTag('div', ['class' => 'card-body text-center py-2']);
                    echo Html::tag('h4', $stats['total_registrations'] ?? 0, ['class' => 'mb-0']);
                    echo Html::tag('small', T::t('Total'));
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-2']);
            echo Html::beginTag('div', ['class' => 'card bg-warning text-dark']);
                echo Html::beginTag('div', ['class' => 'card-body text-center py-2']);
                    echo Html::tag('h4', $stats['pending'] ?? 0, ['class' => 'mb-0']);
                    echo Html::tag('small', T::t('Pending'));
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-2']);
            echo Html::beginTag('div', ['class' => 'card bg-success text-white']);
                echo Html::beginTag('div', ['class' => 'card-body text-center py-2']);
                    echo Html::tag('h4', $stats['confirmed'] ?? 0, ['class' => 'mb-0']);
                    echo Html::tag('small', T::t('Confirmed'));
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-2']);
            echo Html::beginTag('div', ['class' => 'card bg-info text-white']);
                echo Html::beginTag('div', ['class' => 'card-body text-center py-2']);
                    echo Html::tag('h4', $stats['checked_in'] ?? 0, ['class' => 'mb-0']);
                    echo Html::tag('small', T::t('Checked In'));
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-2']);
            echo Html::beginTag('div', ['class' => 'card bg-secondary text-white']);
                echo Html::beginTag('div', ['class' => 'card-body text-center py-2']);
                    echo Html::tag('h4', $stats['waitlist'] ?? 0, ['class' => 'mb-0']);
                    echo Html::tag('small', T::t('Waitlist'));
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-2']);
            echo Html::beginTag('div', ['class' => 'card bg-danger text-white']);
                echo Html::beginTag('div', ['class' => 'card-body text-center py-2']);
                    echo Html::tag('h4', $stats['cancelled'] ?? 0, ['class' => 'mb-0']);
                    echo Html::tag('small', T::t('Cancelled'));
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');

    // Filter tabs
    echo Html::beginTag('ul', ['class' => 'nav nav-tabs mb-3']);
        $filters = [
            '' => T::t('All'),
            ContentEventRegistration::STATUS_PENDING => T::t('Pending'),
            ContentEventRegistration::STATUS_CONFIRMED => T::t('Confirmed'),
            ContentEventRegistration::STATUS_WAITLIST => T::t('Waitlist'),
            ContentEventRegistration::STATUS_CANCELLED => T::t('Cancelled'),
        ];
        foreach ($filters as $key => $label) {
            $active = ($status === $key || ($status === null && $key === '')) ? ' active' : '';
            echo Html::tag('li',
                Html::a($label, ['event', 'event_id' => $event->id, 'status' => $key ?: null], ['class' => 'nav-link' . $active]),
                ['class' => 'nav-item']
            );
        }
    echo Html::endTag('ul');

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
                        'label' => T::t('Attendee'),
                        'value' => function ($model) {
                            $name = Html::encode($model->getAttendeeName());
                            $email = Html::encode($model->getAttendeeEmail());
                            $output = $name . Html::tag('br') . Html::tag('small', $email, ['class' => 'text-muted']);
                            if ($model->user_id) {
                                $output .= ' ' . Html::tag('i', '', ['class' => 'fas fa-user-check text-success', 'title' => T::t('Registered User')]);
                            }
                            return $output;
                        },
                        'format' => 'raw',
                    ],
                    [
                        'label' => T::t('Ticket'),
                        'value' => function ($model) {
                            $ticket = Html::encode($model->ticket->name);
                            if ($model->quantity > 1) {
                                $ticket .= ' ' . Html::tag('span', 'x' . $model->quantity, ['class' => 'badge bg-secondary']);
                            }
                            return $ticket;
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
                    [
                        'label' => T::t('Seat'),
                        'value' => function ($model) {
                            if (!$model->seat_id || !$model->seat) {
                                return Html::tag('span', '-', ['class' => 'text-muted']);
                            }
                            $seat = $model->seat;
                            $output = Html::encode($seat->label);
                            if ($seat->category) {
                                $output = Html::tag('span', '', [
                                    'class' => 'd-inline-block rounded me-1',
                                    'style' => 'width: 10px; height: 10px; background-color: ' . $seat->category->color . ';'
                                ]) . $output;
                            }
                            return $output;
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'status',
                        'value' => function ($model) {
                            $statusClasses = [
                                ContentEventRegistration::STATUS_PENDING => 'bg-warning text-dark',
                                ContentEventRegistration::STATUS_CONFIRMED => 'bg-success',
                                ContentEventRegistration::STATUS_WAITLIST => 'bg-info',
                                ContentEventRegistration::STATUS_CANCELLED => 'bg-danger',
                                ContentEventRegistration::STATUS_ATTENDED => 'bg-primary',
                                ContentEventRegistration::STATUS_NO_SHOW => 'bg-secondary',
                            ];
                            $class = $statusClasses[$model->status] ?? 'bg-secondary';
                            $badge = Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $class]);

                            if ($model->checked_in_at) {
                                $badge .= ' ' . Html::tag('i', '', ['class' => 'fas fa-check-circle text-success', 'title' => T::t('Checked in')]);
                            }
                            return $badge;
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'created_at',
                        'value' => function ($model) {
                            return Yii::$app->formatter->asDatetime($model->created_at, 'short');
                        },
                        'headerOptions' => ['style' => 'width: 140px'],
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{view} {confirm} {checkin}',
                        'headerOptions' => ['style' => 'width: 120px'],
                        'buttons' => [
                            'view' => function ($url, $model) {
                                return Html::a(
                                    Html::tag('i', '', ['class' => 'fas fa-eye']),
                                    ['view', 'id' => $model->id],
                                    ['class' => 'btn btn-sm btn-outline-primary', 'title' => T::t('View')]
                                );
                            },
                            'confirm' => function ($url, $model) {
                                if ($model->status !== ContentEventRegistration::STATUS_PENDING) {
                                    return '';
                                }
                                return Html::a(
                                    Html::tag('i', '', ['class' => 'fas fa-check']),
                                    ['confirm', 'id' => $model->id],
                                    [
                                        'class' => 'btn btn-sm btn-outline-success',
                                        'title' => T::t('Confirm'),
                                        'data-method' => 'post',
                                    ]
                                );
                            },
                            'checkin' => function ($url, $model) {
                                if ($model->status !== ContentEventRegistration::STATUS_CONFIRMED || $model->checked_in_at) {
                                    return '';
                                }
                                return Html::a(
                                    Html::tag('i', '', ['class' => 'fas fa-user-check']),
                                    ['check-in', 'id' => $model->id],
                                    [
                                        'class' => 'btn btn-sm btn-outline-info',
                                        'title' => T::t('Check In'),
                                        'data-method' => 'post',
                                    ]
                                );
                            },
                        ],
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
