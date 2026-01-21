<?php

/**
 * Registration Confirmation View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEventRegistration $registration
 * @var app\models\ContentEvent $event
 * @var app\models\Content $content
 * @var bool $showInstructions
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\QrCodeHelper;
use app\models\ContentEventRegistration;

$this->title = T::t('Your Registration - {event}', ['event' => $content->title]);

echo Html::beginTag('div', ['class' => 'event-registration']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Status header
            $statusIcons = [
                ContentEventRegistration::STATUS_PENDING => ['icon' => 'fa-clock', 'class' => 'warning', 'text' => T::t('Pending Confirmation')],
                ContentEventRegistration::STATUS_CONFIRMED => ['icon' => 'fa-check-circle', 'class' => 'success', 'text' => T::t('Confirmed')],
                ContentEventRegistration::STATUS_WAITLIST => ['icon' => 'fa-hourglass-half', 'class' => 'info', 'text' => T::t('On Waitlist')],
                ContentEventRegistration::STATUS_CANCELLED => ['icon' => 'fa-times-circle', 'class' => 'danger', 'text' => T::t('Cancelled')],
                ContentEventRegistration::STATUS_ATTENDED => ['icon' => 'fa-check-double', 'class' => 'primary', 'text' => T::t('Attended')],
            ];
            $status = $statusIcons[$registration->status] ?? ['icon' => 'fa-question', 'class' => 'secondary', 'text' => $registration->status];

            echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                echo Html::tag('i', '', ['class' => 'fas ' . $status['icon'] . ' fa-4x text-' . $status['class'] . ' mb-3']);
                echo Html::tag('h1', $status['text'], ['class' => 'h2']);
                echo Html::tag('p', T::t('Registration #{id}', ['id' => $registration->id]), ['class' => 'text-muted']);
            echo Html::endTag('div');

            // Event card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', Html::encode($content->title), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['class' => 'row']);
                        echo Html::beginTag('div', ['class' => 'col-md-6 mb-3']);
                            echo Html::tag('i', '', ['class' => 'far fa-calendar me-2']);
                            echo Html::tag('strong', Yii::$app->formatter->asDate($event->start_datetime));
                            echo ' at ' . Yii::$app->formatter->asTime($event->start_datetime, 'short');
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'col-md-6 mb-3']);
                            if ($event->is_online) {
                                echo Html::tag('i', '', ['class' => 'fas fa-video me-2']);
                                echo T::t('Online Event');
                            } elseif ($event->location_name) {
                                echo Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-2']);
                                echo Html::encode($event->getFormattedLocation());
                            }
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Registration details
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', T::t('Registration Details'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('table', ['class' => 'table table-borderless mb-0']);
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Name:'), ['class' => 'w-25']) .
                            Html::tag('td', Html::encode($registration->getAttendeeName()))
                        );
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Email:')) .
                            Html::tag('td', Html::encode($registration->getAttendeeEmail()))
                        );
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Ticket:')) .
                            Html::tag('td', Html::encode($registration->ticket->name) . ($registration->quantity > 1 ? ' x' . $registration->quantity : ''))
                        );
                        if ($registration->seat_id && $registration->seat) {
                            $seatInfo = Html::encode($registration->seat->label);
                            if ($registration->seat->row_name) {
                                $seatInfo .= ' ' . Html::tag('span', T::t('Row {row}', ['row' => $registration->seat->row_name]), ['class' => 'text-muted']);
                            }
                            if ($registration->seat->category) {
                                $seatInfo = Html::tag('span', '', [
                                    'class' => 'd-inline-block rounded me-2',
                                    'style' => 'width: 12px; height: 12px; background-color: ' . $registration->seat->category->color . ';'
                                ]) . $seatInfo;
                            }
                            echo Html::tag('tr',
                                Html::tag('th', T::t('Seat:')) .
                                Html::tag('td', $seatInfo)
                            );
                        }
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Registered:')) .
                            Html::tag('td', Yii::$app->formatter->asDatetime($registration->created_at))
                        );
                        if ($registration->confirmed_at) {
                            echo Html::tag('tr',
                                Html::tag('th', T::t('Confirmed:')) .
                                Html::tag('td', Yii::$app->formatter->asDatetime($registration->confirmed_at))
                            );
                        }
                        if ($registration->checked_in_at) {
                            echo Html::tag('tr',
                                Html::tag('th', T::t('Checked In:')) .
                                Html::tag('td', Yii::$app->formatter->asDatetime($registration->checked_in_at))
                            );
                        }
                    echo Html::endTag('table');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Attendee instructions (if visible)
            if ($showInstructions && $event->attendee_instructions) {
                echo Html::beginTag('div', ['class' => 'card mb-4 border-success']);
                    echo Html::tag('div', Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']) . T::t('Important Information'), ['class' => 'mb-0 text-success']), ['class' => 'card-header bg-success bg-opacity-10']);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('p', nl2br(Html::encode($event->attendee_instructions)), ['class' => 'mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // QR Code for check-in (only for confirmed)
            if ($registration->status === ContentEventRegistration::STATUS_CONFIRMED) {
                echo Html::beginTag('div', ['class' => 'card mb-4']);
                    echo Html::tag('div', Html::tag('h5', T::t('Check-in QR Code'), ['class' => 'mb-0']), ['class' => 'card-header']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center']);
                        echo Html::tag('p', T::t('Show this QR code at the event for check-in:'), ['class' => 'text-muted']);
                        echo QrCodeHelper::forEventCheckIn($registration, 200, [], true);
                        echo Html::tag('p',
                            T::t('Or use code: {code}', ['code' => Html::tag('code', $registration->check_in_token)]),
                            ['class' => 'text-muted small mt-3 mb-0']
                        );
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Actions
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['class' => 'd-flex flex-wrap gap-2 justify-content-center']);

                        echo Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-calendar-plus me-2']) . T::t('Add to Calendar'),
                            ['event/calendar', 'slug' => $content->slug],
                            ['class' => 'btn btn-outline-primary']
                        );

                        echo Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-eye me-2']) . T::t('View Event'),
                            ['event/view', 'slug' => $content->slug],
                            ['class' => 'btn btn-outline-secondary']
                        );

                        if ($registration->canBeCancelled()) {
                            echo Html::a(
                                Html::tag('i', '', ['class' => 'fas fa-times me-2']) . T::t('Cancel Registration'),
                                ['event/cancel', 'token' => $registration->confirmation_token],
                                [
                                    'class' => 'btn btn-outline-danger',
                                    'data-confirm' => T::t('Are you sure you want to cancel your registration?'),
                                    'data-method' => 'post',
                                ]
                            );
                        }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
