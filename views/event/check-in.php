<?php

/**
 * Public Check-in Verification View
 *
 * Shows ticket info to everyone.
 * Shows check-in result if viewer has permission.
 *
 * @var yii\web\View $this
 * @var app\models\ContentEventRegistration $registration
 * @var app\models\ContentEvent $event
 * @var app\models\Content $content
 * @var bool $checkedIn Whether check-in was just processed
 * @var bool $alreadyCheckedIn Whether already checked in before
 * @var bool $canCheckIn Whether viewer has check-in permission
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\models\ContentEventRegistration;

$this->title = T::t('Event Check-in');

echo Html::beginTag('div', ['class' => 'event-check-in']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-6 col-md-8']);

            // Check-in result header (for admins with permission)
            if ($canCheckIn) {
                if ($checkedIn) {
                    // Just checked in successfully
                    echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                        echo Html::tag('i', '', ['class' => 'fas fa-check-circle fa-5x text-success mb-3']);
                        echo Html::tag('h1', T::t('Checked In!'), ['class' => 'h2 text-success']);
                        echo Html::tag('p', T::t('Attendee has been checked in successfully.'), ['class' => 'text-muted']);
                    echo Html::endTag('div');
                } elseif ($alreadyCheckedIn) {
                    // Was already checked in
                    echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                        echo Html::tag('i', '', ['class' => 'fas fa-exclamation-circle fa-5x text-warning mb-3']);
                        echo Html::tag('h1', T::t('Already Checked In'), ['class' => 'h2 text-warning']);
                        echo Html::tag('p', T::t('This attendee was checked in at {time}', [
                            'time' => Yii::$app->formatter->asDatetime($registration->checked_in_at)
                        ]), ['class' => 'text-muted']);
                    echo Html::endTag('div');
                } elseif ($registration->status === ContentEventRegistration::STATUS_CANCELLED) {
                    // Cancelled registration
                    echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                        echo Html::tag('i', '', ['class' => 'fas fa-times-circle fa-5x text-danger mb-3']);
                        echo Html::tag('h1', T::t('Registration Cancelled'), ['class' => 'h2 text-danger']);
                        echo Html::tag('p', T::t('This registration has been cancelled and cannot be checked in.'), ['class' => 'text-muted']);
                    echo Html::endTag('div');
                } elseif ($registration->status === ContentEventRegistration::STATUS_PENDING) {
                    // Pending registration
                    echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                        echo Html::tag('i', '', ['class' => 'fas fa-clock fa-5x text-warning mb-3']);
                        echo Html::tag('h1', T::t('Pending Confirmation'), ['class' => 'h2 text-warning']);
                        echo Html::tag('p', T::t('This registration is not yet confirmed and cannot be checked in.'), ['class' => 'text-muted']);
                    echo Html::endTag('div');
                } elseif ($registration->status === ContentEventRegistration::STATUS_WAITLIST) {
                    // On waitlist
                    echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                        echo Html::tag('i', '', ['class' => 'fas fa-hourglass-half fa-5x text-info mb-3']);
                        echo Html::tag('h1', T::t('On Waitlist'), ['class' => 'h2 text-info']);
                        echo Html::tag('p', T::t('This registration is on the waitlist and cannot be checked in.'), ['class' => 'text-muted']);
                    echo Html::endTag('div');
                } elseif ($registration->status === ContentEventRegistration::STATUS_NO_SHOW) {
                    // No show
                    echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                        echo Html::tag('i', '', ['class' => 'fas fa-user-slash fa-5x text-secondary mb-3']);
                        echo Html::tag('h1', T::t('Marked as No-Show'), ['class' => 'h2 text-secondary']);
                        echo Html::tag('p', T::t('This registration was marked as no-show.'), ['class' => 'text-muted']);
                    echo Html::endTag('div');
                }
            } else {
                // Regular user (no check-in permission) - just show ticket info header
                $statusIcons = [
                    ContentEventRegistration::STATUS_PENDING => ['icon' => 'fa-clock', 'class' => 'warning', 'text' => T::t('Pending')],
                    ContentEventRegistration::STATUS_CONFIRMED => ['icon' => 'fa-check-circle', 'class' => 'success', 'text' => T::t('Confirmed')],
                    ContentEventRegistration::STATUS_WAITLIST => ['icon' => 'fa-hourglass-half', 'class' => 'info', 'text' => T::t('Waitlist')],
                    ContentEventRegistration::STATUS_CANCELLED => ['icon' => 'fa-times-circle', 'class' => 'danger', 'text' => T::t('Cancelled')],
                    ContentEventRegistration::STATUS_ATTENDED => ['icon' => 'fa-check-double', 'class' => 'primary', 'text' => T::t('Attended')],
                    ContentEventRegistration::STATUS_NO_SHOW => ['icon' => 'fa-user-slash', 'class' => 'secondary', 'text' => T::t('No Show')],
                ];
                $status = $statusIcons[$registration->status] ?? ['icon' => 'fa-ticket', 'class' => 'secondary', 'text' => T::t('Ticket')];

                echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                    echo Html::tag('i', '', ['class' => 'fas ' . $status['icon'] . ' fa-4x text-' . $status['class'] . ' mb-3']);
                    echo Html::tag('h1', T::t('Ticket Information'), ['class' => 'h2']);
                    echo Html::tag('span', $status['text'], ['class' => 'badge bg-' . $status['class']]);
                echo Html::endTag('div');
            }

            // Event info card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', Html::encode($content->title), ['class' => 'mb-0']), ['class' => 'card-header bg-primary text-white']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['class' => 'row']);
                        echo Html::beginTag('div', ['class' => 'col-sm-6 mb-3']);
                            echo Html::tag('i', '', ['class' => 'far fa-calendar me-2 text-primary']);
                            echo Html::tag('strong', Yii::$app->formatter->asDate($event->start_datetime));
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'col-sm-6 mb-3']);
                            echo Html::tag('i', '', ['class' => 'far fa-clock me-2 text-primary']);
                            echo Html::tag('strong', Yii::$app->formatter->asTime($event->start_datetime, 'short'));
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                    if ($event->is_online) {
                        echo Html::tag('div',
                            Html::tag('i', '', ['class' => 'fas fa-video me-2']) . T::t('Online Event'),
                            ['class' => 'text-muted']
                        );
                    } elseif ($event->location_name) {
                        echo Html::tag('div',
                            Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-2']) . Html::encode($event->getFormattedLocation()),
                            ['class' => 'text-muted']
                        );
                    }
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Attendee info card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', T::t('Attendee'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('table', ['class' => 'table table-borderless mb-0']);
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Name:'), ['class' => 'w-25 text-muted']) .
                            Html::tag('td', Html::tag('strong', Html::encode($registration->getAttendeeName())))
                        );
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Email:'), ['class' => 'text-muted']) .
                            Html::tag('td', Html::encode($registration->getAttendeeEmail()))
                        );
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Ticket:'), ['class' => 'text-muted']) .
                            Html::tag('td', Html::encode($registration->ticket->name) . ($registration->quantity > 1 ? ' x' . $registration->quantity : ''))
                        );
                        echo Html::tag('tr',
                            Html::tag('th', T::t('Registered:'), ['class' => 'text-muted']) .
                            Html::tag('td', Yii::$app->formatter->asDatetime($registration->created_at))
                        );
                        if ($registration->checked_in_at) {
                            echo Html::tag('tr',
                                Html::tag('th', T::t('Checked In:'), ['class' => 'text-muted']) .
                                Html::tag('td', Yii::$app->formatter->asDatetime($registration->checked_in_at))
                            );
                        }
                    echo Html::endTag('table');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Validity info
            $now = time();
            $eventStart = strtotime($event->start_datetime);
            $eventEnd = $event->end_datetime ? strtotime($event->end_datetime) : null;

            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-body text-center']);
                    if ($registration->status === ContentEventRegistration::STATUS_CANCELLED) {
                        echo Html::tag('p', Html::tag('i', '', ['class' => 'fas fa-ban me-2']) . T::t('This ticket is no longer valid.'), ['class' => 'text-danger mb-0']);
                    } elseif ($eventEnd && $now > $eventEnd) {
                        echo Html::tag('p', Html::tag('i', '', ['class' => 'fas fa-calendar-times me-2']) . T::t('This event has ended.'), ['class' => 'text-muted mb-0']);
                    } elseif ($now > $eventStart) {
                        echo Html::tag('p', Html::tag('i', '', ['class' => 'fas fa-play-circle me-2']) . T::t('This event is currently in progress.'), ['class' => 'text-success mb-0']);
                    } else {
                        $daysUntil = ceil(($eventStart - $now) / 86400);
                        if ($daysUntil == 0) {
                            echo Html::tag('p', Html::tag('i', '', ['class' => 'fas fa-star me-2']) . T::t('This event is today!'), ['class' => 'text-primary mb-0']);
                        } elseif ($daysUntil == 1) {
                            echo Html::tag('p', Html::tag('i', '', ['class' => 'fas fa-calendar-day me-2']) . T::t('This event is tomorrow.'), ['class' => 'text-info mb-0']);
                        } else {
                            echo Html::tag('p', Html::tag('i', '', ['class' => 'fas fa-calendar me-2']) . T::t('Event starts in {days} days.', ['days' => $daysUntil]), ['class' => 'text-muted mb-0']);
                        }
                    }
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Admin action button (if has permission but couldn't auto-check-in)
            if ($canCheckIn && !$checkedIn && !$alreadyCheckedIn && $registration->status === ContentEventRegistration::STATUS_CONFIRMED) {
                echo Html::beginTag('div', ['class' => 'mt-4 text-center']);
                    echo Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-check me-2']) . T::t('Manual Check-in'),
                        ['/admin/event-registrations/check-in', 'id' => $registration->id],
                        ['class' => 'btn btn-success btn-lg', 'data-method' => 'post']
                    );
                echo Html::endTag('div');
            }

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
