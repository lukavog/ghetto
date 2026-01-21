<?php

/**
 * Registration View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEventRegistration $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\QrCodeHelper;
use app\models\ContentEventRegistration;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = T::t('Registration #{id}', ['id' => $model->id]);

// Status classes
$statusClasses = [
    ContentEventRegistration::STATUS_PENDING => 'warning',
    ContentEventRegistration::STATUS_CONFIRMED => 'success',
    ContentEventRegistration::STATUS_WAITLIST => 'info',
    ContentEventRegistration::STATUS_CANCELLED => 'danger',
    ContentEventRegistration::STATUS_ATTENDED => 'primary',
    ContentEventRegistration::STATUS_NO_SHOW => 'secondary',
];
$statusClass = $statusClasses[$model->status] ?? 'secondary';

echo Html::beginTag('div', ['class' => 'admin-event-registrations-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['event', 'event_id' => $model->event_id],
        'backLabel' => T::t('Registrations'),
        'actions' => [
            [
                'label' => 'Resend Email',
                'url' => ['resend-confirmation', 'id' => $model->id],
                'icon' => 'fas fa-envelope',
                'class' => 'btn-outline-secondary',
                'options' => ['data-method' => 'post'],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main Details
        echo Html::beginTag('div', ['class' => 'col-md-8']);

            // Registration Details card
            echo AdminCard::widget([
                'title' => T::t('Registration Details'),
                'icon' => 'fas fa-ticket-alt',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        'id',
                        [
                            'label' => T::t('Event'),
                            'format' => 'raw',
                            'value' => Html::a(Html::encode($model->event->content->title), ['/admin/events/view', 'id' => $model->event_id]),
                        ],
                        [
                            'label' => T::t('Ticket'),
                            'value' => $model->ticket->name . ' (' . $model->ticket->getFormattedPrice() . ')',
                        ],
                        [
                            'attribute' => 'quantity',
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => function () use ($model, $statusClasses) {
                                $class = $statusClasses[$model->status] ?? 'secondary';
                                if ($model->status === ContentEventRegistration::STATUS_PENDING) {
                                    $class = 'warning text-dark';
                                } else {
                                    $class = $statusClasses[$model->status] ?? 'secondary';
                                }
                                return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                            },
                        ],
                        [
                            'label' => T::t('Checked In'),
                            'format' => 'raw',
                            'value' => $model->checked_in_at
                                ? Html::tag('span', Yii::$app->formatter->asDatetime($model->checked_in_at), ['class' => 'text-success'])
                                : Html::tag('span', T::t('Not checked in'), ['class' => 'text-muted']),
                        ],
                        [
                            'attribute' => 'created_at',
                            'value' => Yii::$app->formatter->asDatetime($model->created_at),
                        ],
                        [
                            'label' => T::t('Confirmed At'),
                            'value' => $model->confirmed_at ? Yii::$app->formatter->asDatetime($model->confirmed_at) : '-',
                        ],
                    ],
                ]),
            ]);

            // Attendee Information card
            echo AdminCard::widget([
                'title' => T::t('Attendee Information'),
                'icon' => 'fas fa-user',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        [
                            'label' => T::t('Type'),
                            'format' => 'raw',
                            'value' => $model->user_id
                                ? Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-user-check me-1']) . T::t('Registered User'), ['class' => 'text-success'])
                                : Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-user me-1']) . T::t('Guest'), ['class' => 'text-muted']),
                        ],
                        [
                            'label' => T::t('Name'),
                            'value' => $model->getAttendeeName(),
                        ],
                        [
                            'label' => T::t('Email'),
                            'value' => $model->getAttendeeEmail(),
                        ],
                        [
                            'label' => T::t('User Account'),
                            'format' => 'raw',
                            'value' => $model->user_id
                                ? Html::a($model->user->username, ['/admin/users/view', 'id' => $model->user_id])
                                : '-',
                        ],
                    ],
                ]),
            ]);

            // Custom Answers
            $customAnswers = $model->getCustomAnswersArray();
            if (!empty($customAnswers)) {
                $customAnswersContent = Html::beginTag('table', ['class' => 'table table-striped']);
                $customAnswersContent .= Html::beginTag('tbody');
                foreach ($customAnswers as $questionId => $answer) {
                    $customAnswersContent .= Html::beginTag('tr');
                    $customAnswersContent .= Html::tag('th', Html::encode($questionId), ['style' => 'width: 40%']);
                    $customAnswersContent .= Html::tag('td', Html::encode($answer));
                    $customAnswersContent .= Html::endTag('tr');
                }
                $customAnswersContent .= Html::endTag('tbody');
                $customAnswersContent .= Html::endTag('table');

                echo AdminCard::widget([
                    'title' => T::t('Custom Answers'),
                    'icon' => 'fas fa-question-circle',
                    'content' => $customAnswersContent,
                ]);
            }

            // Admin Notes card
            $notesContent = Html::beginForm(['update-notes', 'id' => $model->id], 'post');
            $notesContent .= Html::textarea('notes', $model->notes, ['class' => 'form-control mb-2', 'rows' => 3, 'placeholder' => T::t('Add notes about this registration...')]);
            $notesContent .= Html::submitButton(T::t('Save Notes'), ['class' => 'btn btn-sm btn-primary']);
            $notesContent .= Html::endForm();

            echo AdminCard::widget([
                'title' => T::t('Admin Notes'),
                'icon' => 'fas fa-sticky-note',
                'content' => $notesContent,
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-md-4']);

            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => 'Confirm',
                        'url' => ['confirm', 'id' => $model->id],
                        'icon' => 'fas fa-check',
                        'class' => 'btn-success',
                        'visible' => $model->status === ContentEventRegistration::STATUS_PENDING,
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Cancel',
                        'url' => ['cancel', 'id' => $model->id],
                        'icon' => 'fas fa-times',
                        'class' => 'btn-danger',
                        'visible' => $model->status === ContentEventRegistration::STATUS_PENDING,
                        'options' => [
                            'data-method' => 'post',
                            'data-confirm' => T::t('Are you sure?'),
                        ],
                    ],
                    [
                        'label' => 'Check In',
                        'url' => ['check-in', 'id' => $model->id],
                        'icon' => 'fas fa-user-check',
                        'class' => 'btn-primary',
                        'visible' => $model->status === ContentEventRegistration::STATUS_CONFIRMED && !$model->checked_in_at,
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'No Show',
                        'url' => ['no-show', 'id' => $model->id],
                        'icon' => 'fas fa-user-times',
                        'class' => 'btn-warning',
                        'visible' => $model->status === ContentEventRegistration::STATUS_CONFIRMED && !$model->checked_in_at,
                        'options' => ['data-method' => 'post'],
                    ],
                ],
            ]);

            // Status Card
            $statusContent = Html::tag('h2', Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]), ['class' => 'text-center']);
            if ($model->checked_in_at) {
                $statusContent .= Html::tag('p', Html::tag('i', '', ['class' => 'fas fa-check-circle text-success me-1']) . T::t('Checked in at {time}', ['time' => Yii::$app->formatter->asTime($model->checked_in_at)]), ['class' => 'mt-2 mb-0 text-center']);
            }

            echo AdminCard::widget([
                'title' => T::t('Status'),
                'icon' => 'fas fa-info-circle',
                'content' => $statusContent,
            ]);

            // Check-in QR Code card
            $qrContent = Html::beginTag('div', ['class' => 'text-center']);
            $qrContent .= QrCodeHelper::forEventCheckIn($model, 160, [], true);
            $qrContent .= Html::tag('code', $model->check_in_token, ['class' => 'd-block small text-muted mt-2', 'style' => 'word-break: break-all;']);
            $qrContent .= Html::endTag('div');

            echo AdminCard::widget([
                'title' => T::t('Check-in QR Code'),
                'icon' => 'fas fa-qrcode',
                'content' => $qrContent,
            ]);

            // Seat assignment (if event has seat layout)
            if ($model->event->hasSeatLayout()) {
                if ($model->seat_id && $model->seat) {
                    $seat = $model->seat;
                    $seatContent = Html::beginTag('div', ['class' => 'text-center']);
                    if ($seat->category) {
                        $seatContent .= Html::tag('span', '', [
                            'class' => 'd-inline-block rounded mb-2',
                            'style' => 'width: 40px; height: 40px; background-color: ' . $seat->category->color . ';'
                        ]);
                    }
                    $seatContent .= Html::tag('h4', Html::encode($seat->label), ['class' => 'mb-1']);
                    if ($seat->row_name) {
                        $seatContent .= Html::tag('p', T::t('Row: {row}', ['row' => $seat->row_name]), ['class' => 'text-muted mb-1']);
                    }
                    if ($seat->category) {
                        $seatContent .= Html::tag('p', Html::encode($seat->category->name), ['class' => 'text-muted mb-0']);
                    }
                    $seatContent .= Html::endTag('div');

                    echo AdminCard::widget([
                        'title' => T::t('Assigned Seat'),
                        'icon' => 'fas fa-chair',
                        'content' => $seatContent,
                    ]);
                } else {
                    // Event has seat layout but no seat assigned
                    $seatContent = Html::beginTag('div', ['class' => 'text-center']);
                    $seatContent .= Html::tag('i', '', ['class' => 'fas fa-chair fa-3x text-muted mb-2 d-block']);
                    $seatContent .= Html::tag('p', T::t('No seat assigned'), ['class' => 'text-muted mb-2']);
                    $seatContent .= Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-plus me-1']) . T::t('Assign Seat'),
                        ['update', 'id' => $model->id],
                        ['class' => 'btn btn-sm btn-outline-primary']
                    );
                    $seatContent .= Html::endTag('div');

                    echo AdminCard::widget([
                        'title' => T::t('Seat'),
                        'icon' => 'fas fa-chair',
                        'content' => $seatContent,
                    ]);
                }
            }

            // Payment (if applicable)
            if ($model->amount_paid > 0) {
                $paymentContent = Html::beginTag('table', ['class' => 'table table-sm mb-0']);
                $paymentContent .= Html::tag('tr', Html::tag('th', T::t('Amount')) . Html::tag('td', $model->amount_paid . ' ' . $model->currency));
                $paymentContent .= Html::tag('tr', Html::tag('th', T::t('Status')) . Html::tag('td', $model->getPaymentStatusLabel()));
                $paymentContent .= Html::endTag('table');

                echo AdminCard::widget([
                    'title' => T::t('Payment'),
                    'icon' => 'fas fa-credit-card',
                    'content' => $paymentContent,
                ]);
            }

            // Cancellation reason
            if ($model->status === ContentEventRegistration::STATUS_CANCELLED && $model->cancellation_reason) {
                echo AdminCard::widget([
                    'title' => T::t('Cancellation Reason'),
                    'icon' => 'fas fa-ban',
                    'options' => ['class' => 'card mb-4 border-danger'],
                    'headerOptions' => ['class' => 'card-header bg-danger bg-opacity-10'],
                    'content' => Html::tag('p', Html::encode($model->cancellation_reason), ['class' => 'mb-0 text-danger']),
                ]);
            }

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
