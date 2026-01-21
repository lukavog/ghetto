<?php

/**
 * Event Registrations Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int|null $eventId
 * @var string|null $status
 * @var string|null $search
 * @var array $eventOptions
 * @var array $stats
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\ContentEventRegistration;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Event Registrations');

echo Html::beginTag('div', ['class' => 'admin-event-registrations-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage all event registrations.',
        'showCreate' => false,
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total'], 'label' => 'Total Registrations', 'color' => 'primary'],
            ['value' => $stats['pending'], 'label' => 'Pending', 'color' => 'warning'],
            ['value' => $stats['confirmed'], 'label' => 'Confirmed', 'color' => 'success'],
        ],
    ]);

    // Filters
    echo Html::beginTag('div', ['class' => 'card mb-4']);
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo Html::beginForm(['index'], 'get', ['class' => 'row g-3']);

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::label(T::t('Event'), 'event_id', ['class' => 'form-label']);
                    echo Html::dropDownList('event_id', $eventId, $eventOptions, ['class' => 'form-select', 'prompt' => T::t('All Events')]);
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-3']);
                    echo Html::label(T::t('Status'), 'status', ['class' => 'form-label']);
                    echo Html::dropDownList('status', $status, [
                        ContentEventRegistration::STATUS_PENDING => T::t('Pending'),
                        ContentEventRegistration::STATUS_CONFIRMED => T::t('Confirmed'),
                        ContentEventRegistration::STATUS_WAITLIST => T::t('Waitlist'),
                        ContentEventRegistration::STATUS_CANCELLED => T::t('Cancelled'),
                        ContentEventRegistration::STATUS_ATTENDED => T::t('Attended'),
                        ContentEventRegistration::STATUS_NO_SHOW => T::t('No Show'),
                    ], ['class' => 'form-select', 'prompt' => T::t('All Statuses')]);
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-3']);
                    echo Html::label(T::t('Search'), 'search', ['class' => 'form-label']);
                    echo Html::textInput('search', $search, ['class' => 'form-control', 'placeholder' => T::t('Name or email...')]);
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-2 d-flex align-items-end']);
                    echo Html::submitButton(T::t('Filter'), ['class' => 'btn btn-primary w-100']);
                echo Html::endTag('div');

            echo Html::endForm();
        echo Html::endTag('div');
    echo Html::endTag('div');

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
                        'label' => T::t('Event'),
                        'value' => function ($model) {
                            return Html::a(Html::encode($model->event->content->title), ['/admin/events/view', 'id' => $model->event_id]);
                        },
                        'format' => 'raw',
                    ],
                    [
                        'label' => T::t('Attendee'),
                        'value' => function ($model) {
                            $name = Html::encode($model->getAttendeeName());
                            $email = Html::encode($model->getAttendeeEmail());
                            return $name . Html::tag('br') . Html::tag('small', $email, ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                    ],
                    [
                        'label' => T::t('Ticket'),
                        'value' => function ($model) {
                            return Html::encode($model->ticket->name);
                        },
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
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $class]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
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
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
