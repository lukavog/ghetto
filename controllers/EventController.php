<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\data\ActiveDataProvider;
use app\models\Content;
use app\models\ContentType;
use app\models\ContentEvent;
use app\models\ContentEventTicket;
use app\models\ContentEventRegistration;
use app\models\EventSeat;
use app\models\ActivityLog;
use app\helpers\EventHelper;
use app\helpers\SeoHelper;
use app\helpers\FlashHelper;
use app\helpers\RbacHelper;
use app\helpers\T;

/**
 * EventController handles public event display and registration
 */
class EventController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (!EventHelper::isEnabled()) {
            throw new NotFoundHttpException(T::t('Events feature is not enabled.'));
        }

        return parent::beforeAction($action);
    }

    /**
     * Events listing
     *
     * @param string|null $filter Filter: upcoming, past, online
     * @return string
     */
    public function actionIndex($filter = 'upcoming')
    {
        $query = ContentEvent::find()
            ->joinWith('content')
            ->andWhere(['{{%content}}.status' => Content::STATUS_PUBLISHED])
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->andWhere(['{{%content_event}}.visibility' => ContentEvent::VISIBILITY_PUBLIC]);

        // Apply filter
        switch ($filter) {
            case 'past':
                $query->andWhere(['<', '{{%content_event}}.start_datetime', date('Y-m-d H:i:s')])
                      ->orderBy(['{{%content_event}}.start_datetime' => SORT_DESC]);
                $filterLabel = T::t('Past Events');
                break;

            case 'online':
                $query->andWhere(['>', '{{%content_event}}.start_datetime', date('Y-m-d H:i:s')])
                      ->andWhere(['{{%content_event}}.is_online' => 1])
                      ->andWhere(['{{%content_event}}.event_status' => ContentEvent::EVENT_STATUS_SCHEDULED])
                      ->orderBy(['{{%content_event}}.start_datetime' => SORT_ASC]);
                $filterLabel = T::t('Online Events');
                break;

            case 'upcoming':
            default:
                $query->andWhere(['>', '{{%content_event}}.start_datetime', date('Y-m-d H:i:s')])
                      ->andWhere(['{{%content_event}}.event_status' => ContentEvent::EVENT_STATUS_SCHEDULED])
                      ->orderBy(['{{%content_event}}.start_datetime' => SORT_ASC]);
                $filter = 'upcoming';
                $filterLabel = T::t('Upcoming Events');
                break;
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => EventHelper::getConfig('pagination.pageSize', 12),
            ],
        ]);

        // Get featured events for sidebar/header
        $featured = EventHelper::getFeatured(3);

        // SEO
        SeoHelper::setTitle($filterLabel);
        SeoHelper::setDescription(T::t('Browse our upcoming events and register to attend.'));

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'filter' => $filter,
            'filterLabel' => $filterLabel,
            'featured' => $featured,
        ]);
    }

    /**
     * View single event
     *
     * @param string $slug Event slug
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($slug)
    {
        $event = $this->findEvent($slug);
        $content = $event->content;

        // Check visibility
        if ($event->visibility === ContentEvent::VISIBILITY_PRIVATE) {
            // Check for password in session
            $sessionKey = 'event_access_' . $event->id;
            if (!Yii::$app->session->has($sessionKey)) {
                return $this->redirect(['event/password', 'slug' => $slug]);
            }
        }

        // Get available tickets
        $tickets = $event->getAvailableTickets()->all();

        // Check if user is already registered
        $userRegistration = EventHelper::getUserRegistration($event);

        // SEO
        SeoHelper::setTitle($content->meta_title ?: $content->title);
        if ($content->meta_description) {
            SeoHelper::setDescription($content->meta_description);
        } elseif ($content->excerpt) {
            SeoHelper::setDescription($content->excerpt);
        }

        // Open Graph
        SeoHelper::setOgType('event');
        if (!empty($content->featured_image)) {
            SeoHelper::setOgImage($content->getFeaturedImageUrl());
        }
        SeoHelper::setCanonical(EventHelper::getEventUrl($event, true));

        return $this->render('view', [
            'event' => $event,
            'content' => $content,
            'tickets' => $tickets,
            'userRegistration' => $userRegistration,
        ]);
    }

    /**
     * Password protection for private events
     *
     * @param string $slug
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionPassword($slug)
    {
        $event = $this->findEvent($slug, false);

        if ($event->visibility !== ContentEvent::VISIBILITY_PRIVATE) {
            return $this->redirect(['event/view', 'slug' => $slug]);
        }

        if (Yii::$app->request->isPost) {
            $password = Yii::$app->request->post('password');

            if ($password === $event->password) {
                $sessionKey = 'event_access_' . $event->id;
                Yii::$app->session->set($sessionKey, true);
                return $this->redirect(['event/view', 'slug' => $slug]);
            }

            FlashHelper::error(T::t('Incorrect password.'));
        }

        SeoHelper::setTitle(T::t('Private Event'));

        return $this->render('password', [
            'event' => $event,
            'content' => $event->content,
        ]);
    }

    /**
     * Register for event
     *
     * @param string $slug Event slug
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionRegister($slug)
    {
        $event = $this->findEvent($slug);
        $content = $event->content;

        // Check if registration is open
        if (!$event->isRegistrationOpen()) {
            FlashHelper::error(T::t('Registration is not available for this event.'));
            return $this->redirect(['event/view', 'slug' => $slug]);
        }

        // Check if guest registration is allowed
        if (Yii::$app->user->isGuest && !EventHelper::isGuestRegistrationAllowed()) {
            FlashHelper::info(T::t('Please log in to register for this event.'));
            Yii::$app->user->setReturnUrl(['event/register', 'slug' => $slug]);
            return $this->redirect(['/site/login']);
        }

        // Check if user is already registered
        if (!Yii::$app->user->isGuest) {
            $existingRegistration = EventHelper::getUserRegistration($event);
            if ($existingRegistration) {
                FlashHelper::info(T::t('You are already registered for this event.'));
                return $this->redirect(['event/view', 'slug' => $slug]);
            }
        }

        // Get available tickets
        $tickets = $event->getAvailableTickets()->all();

        if (empty($tickets)) {
            FlashHelper::error(T::t('No tickets are currently available for this event.'));
            return $this->redirect(['event/view', 'slug' => $slug]);
        }

        $registration = new ContentEventRegistration();
        $registration->event_id = $event->id;

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();

            // Find selected ticket
            $ticketId = $post['ContentEventRegistration']['ticket_id'] ?? null;
            $ticket = ContentEventTicket::findOne(['id' => $ticketId, 'event_id' => $event->id]);

            if (!$ticket || !$ticket->isAvailable()) {
                FlashHelper::error(T::t('Selected ticket is not available.'));
                return $this->redirect(['event/register', 'slug' => $slug]);
            }

            $registration->ticket_id = $ticket->id;
            $registration->load($post);

            // Set user if logged in
            if (!Yii::$app->user->isGuest) {
                $registration->user_id = Yii::$app->user->id;
            }

            // Handle custom questions
            $customAnswers = [];
            $questions = $event->getRegistrationQuestionsArray();
            foreach ($questions as $question) {
                $questionId = $question['id'] ?? '';
                if (isset($post['custom_answers'][$questionId])) {
                    $customAnswers[$questionId] = $post['custom_answers'][$questionId];
                }
            }
            if (!empty($customAnswers)) {
                $registration->setCustomAnswersArray($customAnswers);
            }

            // Handle donation amount
            if ($ticket->type === ContentEventTicket::TYPE_DONATION) {
                $donationAmount = $post['donation_amount'] ?? 0;
                $registration->amount_paid = max($ticket->min_donation ?? 0, (float)$donationAmount);
                $registration->currency = $ticket->currency;
                $registration->payment_status = ContentEventRegistration::PAYMENT_PENDING;
            }

            // Validate and save
            if ($registration->validate()) {
                // If event has seat layout, redirect to seat selection
                if ($event->hasSeatLayout()) {
                    // Store registration data in session
                    Yii::$app->session->set('pending_registration', [
                        'event_id' => $registration->event_id,
                        'ticket_id' => $registration->ticket_id,
                        'user_id' => $registration->user_id,
                        'guest_name' => $registration->guest_name,
                        'guest_email' => $registration->guest_email,
                        'guest_phone' => $registration->guest_phone,
                        'quantity' => $registration->quantity,
                        'custom_answers' => $registration->custom_answers,
                        'amount_paid' => $registration->amount_paid,
                        'currency' => $registration->currency,
                        'payment_status' => $registration->payment_status,
                        'notes' => $registration->notes,
                    ]);

                    return $this->redirect(['event/select-seat', 'slug' => $slug]);
                }

                // Determine initial status
                if ($ticket->requires_approval || $event->registration_type === ContentEvent::REGISTRATION_APPROVAL) {
                    $registration->status = ContentEventRegistration::STATUS_PENDING;
                } elseif ($event->isSoldOut() && $event->waitlist_enabled) {
                    $registration->status = ContentEventRegistration::STATUS_WAITLIST;
                } elseif (Yii::$app->user->isGuest && EventHelper::getConfig('registration.requireEmailConfirmation', true)) {
                    $registration->status = ContentEventRegistration::STATUS_PENDING;
                } else {
                    $registration->status = ContentEventRegistration::STATUS_CONFIRMED;
                    $registration->confirmed_at = time();
                }

                if ($registration->save()) {
                    // Log activity
                    ActivityLog::log('event.registration.create', [
                        'entity_type' => 'ContentEventRegistration',
                        'entity_id' => $registration->id,
                        'new_value' => [
                            'event_id' => $event->id,
                            'ticket_id' => $ticket->id,
                            'status' => $registration->status,
                        ],
                    ]);

                    // Send confirmation email for guests
                    if (Yii::$app->user->isGuest && $registration->status === ContentEventRegistration::STATUS_PENDING) {
                        EventHelper::sendConfirmationEmail($registration);
                        FlashHelper::success(T::t('Registration submitted! Please check your email to confirm.'));
                    } elseif ($registration->status === ContentEventRegistration::STATUS_WAITLIST) {
                        FlashHelper::info(T::t('You have been added to the waitlist. We will notify you if a spot becomes available.'));
                    } elseif ($registration->status === ContentEventRegistration::STATUS_PENDING) {
                        FlashHelper::info(T::t('Your registration is pending approval. You will be notified once approved.'));
                    } else {
                        FlashHelper::success(T::t('You are registered for this event!'));
                    }

                    return $this->redirect(['event/registration', 'token' => $registration->confirmation_token]);
                }
            }

            FlashHelper::error(T::t('Failed to complete registration. Please check the form.'));
        }

        // SEO
        SeoHelper::setTitle(T::t('Register for {event}', ['event' => $content->title]));

        return $this->render('register', [
            'event' => $event,
            'content' => $content,
            'tickets' => $tickets,
            'registration' => $registration,
            'questions' => $event->getRegistrationQuestionsArray(),
        ]);
    }

    /**
     * Select seat for registration
     *
     * @param string $slug Event slug
     * @return string|\yii\web\Response
     */
    public function actionSelectSeat($slug)
    {
        $event = $this->findEvent($slug);
        $content = $event->content;

        // Check if we have pending registration data
        $pendingData = Yii::$app->session->get('pending_registration');
        if (!$pendingData || $pendingData['event_id'] != $event->id) {
            FlashHelper::error(T::t('Please complete the registration form first.'));
            return $this->redirect(['event/register', 'slug' => $slug]);
        }

        // Get ticket
        $ticket = ContentEventTicket::findOne($pendingData['ticket_id']);
        if (!$ticket) {
            Yii::$app->session->remove('pending_registration');
            FlashHelper::error(T::t('Selected ticket is no longer available.'));
            return $this->redirect(['event/register', 'slug' => $slug]);
        }

        // Handle seat selection
        if (Yii::$app->request->isPost) {
            $seatId = Yii::$app->request->post('seat_id');

            if (!$seatId) {
                FlashHelper::error(T::t('Please select a seat.'));
                return $this->refresh();
            }

            // Validate seat
            $seat = EventSeat::findOne($seatId);
            if (!$seat || !$seat->isAvailable($event->id)) {
                FlashHelper::error(T::t('Selected seat is no longer available. Please choose another.'));
                return $this->refresh();
            }

            // Check seat category matches ticket (if linked)
            if ($ticket->seat_category_id && $seat->category_id != $ticket->seat_category_id) {
                FlashHelper::error(T::t('This seat is not available for your ticket type.'));
                return $this->refresh();
            }

            // Create registration with seat
            $registration = new ContentEventRegistration();
            $registration->setAttributes($pendingData, false);
            $registration->seat_id = $seatId;

            // Determine status
            if ($ticket->requires_approval || $event->registration_type === ContentEvent::REGISTRATION_APPROVAL) {
                $registration->status = ContentEventRegistration::STATUS_PENDING;
            } elseif ($event->isSoldOut() && $event->waitlist_enabled) {
                $registration->status = ContentEventRegistration::STATUS_WAITLIST;
            } elseif (Yii::$app->user->isGuest && EventHelper::getConfig('registration.requireEmailConfirmation', true)) {
                $registration->status = ContentEventRegistration::STATUS_PENDING;
            } else {
                $registration->status = ContentEventRegistration::STATUS_CONFIRMED;
                $registration->confirmed_at = time();
            }

            if ($registration->save()) {
                // Clear session data
                Yii::$app->session->remove('pending_registration');

                // Log activity
                ActivityLog::log('event.registration.create', [
                    'entity_type' => 'ContentEventRegistration',
                    'entity_id' => $registration->id,
                    'new_value' => [
                        'event_id' => $event->id,
                        'ticket_id' => $ticket->id,
                        'seat_id' => $seatId,
                        'status' => $registration->status,
                    ],
                ]);

                // Send confirmation email for guests
                if (Yii::$app->user->isGuest && $registration->status === ContentEventRegistration::STATUS_PENDING) {
                    EventHelper::sendConfirmationEmail($registration);
                    FlashHelper::success(T::t('Registration submitted! Please check your email to confirm.'));
                } elseif ($registration->status === ContentEventRegistration::STATUS_WAITLIST) {
                    FlashHelper::info(T::t('You have been added to the waitlist.'));
                } elseif ($registration->status === ContentEventRegistration::STATUS_PENDING) {
                    FlashHelper::info(T::t('Your registration is pending approval.'));
                } else {
                    FlashHelper::success(T::t('You are registered for this event!'));
                }

                return $this->redirect(['event/registration', 'token' => $registration->confirmation_token]);
            }

            FlashHelper::error(T::t('Failed to complete registration. Please try again.'));
        }

        // SEO
        SeoHelper::setTitle(T::t('Select Your Seat - {event}', ['event' => $content->title]));

        return $this->render('select-seat', [
            'event' => $event,
            'content' => $content,
            'ticket' => $ticket,
        ]);
    }

    /**
     * Confirm registration via email token
     *
     * @param string $token
     * @return \yii\web\Response
     */
    public function actionConfirm($token)
    {
        $registration = EventHelper::confirmRegistration($token);

        if ($registration) {
            // Log activity
            ActivityLog::log('event.registration.confirm', [
                'entity_type' => 'ContentEventRegistration',
                'entity_id' => $registration->id,
            ]);

            FlashHelper::success(T::t('Your registration has been confirmed!'));
            return $this->redirect(['event/registration', 'token' => $token]);
        }

        FlashHelper::error(T::t('Invalid or expired confirmation link.'));
        return $this->redirect(['event/index']);
    }

    /**
     * View registration details
     *
     * @param string $token
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionRegistration($token)
    {
        $registration = ContentEventRegistration::findByConfirmationToken($token);

        if (!$registration) {
            throw new NotFoundHttpException(T::t('Registration not found.'));
        }

        $event = $registration->event;
        $content = $event->content;

        // Check if instructions should be shown
        $showInstructions = $event->canSeeInstructions($registration);

        // SEO
        SeoHelper::setTitle(T::t('Your Registration - {event}', ['event' => $content->title]));

        return $this->render('registration', [
            'registration' => $registration,
            'event' => $event,
            'content' => $content,
            'showInstructions' => $showInstructions,
        ]);
    }

    /**
     * Cancel registration
     *
     * @param string $token
     * @return \yii\web\Response
     */
    public function actionCancel($token)
    {
        $registration = ContentEventRegistration::findByConfirmationToken($token);

        if (!$registration) {
            FlashHelper::error(T::t('Registration not found.'));
            return $this->redirect(['event/index']);
        }

        if (!$registration->canBeCancelled()) {
            FlashHelper::error(T::t('This registration cannot be cancelled.'));
            return $this->redirect(['event/registration', 'token' => $token]);
        }

        if (Yii::$app->request->isPost) {
            $reason = Yii::$app->request->post('reason', '');

            if (EventHelper::cancelRegistration($registration, $reason)) {
                ActivityLog::log('event.registration.cancel', [
                    'entity_type' => 'ContentEventRegistration',
                    'entity_id' => $registration->id,
                ]);

                FlashHelper::success(T::t('Your registration has been cancelled.'));
                return $this->redirect(['event/view', 'slug' => $registration->event->content->slug]);
            }

            FlashHelper::error(T::t('Failed to cancel registration.'));
        }

        return $this->redirect(['event/registration', 'token' => $token]);
    }

    /**
     * Check seat availability (AJAX)
     *
     * @param int $event_id
     * @param int $seat_id
     * @return array
     */
    public function actionCheckSeatAvailability($event_id, $seat_id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $seat = EventSeat::findOne($seat_id);
        if (!$seat) {
            return ['available' => false, 'error' => T::t('Seat not found.')];
        }

        $isAvailable = $seat->isAvailable($event_id);

        return [
            'available' => $isAvailable,
            'seat_id' => $seat->id,
            'label' => $seat->label,
            'category' => $seat->category ? $seat->category->name : null,
        ];
    }

    /**
     * Public check-in verification page
     *
     * Shows ticket info to everyone.
     * Auto-checks-in if viewer has checkInAttendees permission.
     *
     * @param string $token Check-in token
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionCheckIn($token = null)
    {
        // Accept token from path or query parameter
        if ($token === null) {
            $token = Yii::$app->request->get('token');
        }

        if (empty($token)) {
            throw new NotFoundHttpException(T::t('Invalid check-in link.'));
        }

        $registration = ContentEventRegistration::findByCheckInToken($token);

        if (!$registration) {
            throw new NotFoundHttpException(T::t('Registration not found.'));
        }

        $event = $registration->event;
        $content = $event->content;

        $checkedIn = false;
        $alreadyCheckedIn = false;
        $canCheckIn = RbacHelper::checkAccess('checkInAttendees');

        // If user has check-in permission, auto-process check-in
        if ($canCheckIn) {
            if ($registration->status === ContentEventRegistration::STATUS_CONFIRMED) {
                $registration->checkIn();
                $checkedIn = true;

                ActivityLog::log('event.registration.checkin', [
                    'entity_type' => 'ContentEventRegistration',
                    'entity_id' => $registration->id,
                    'description' => T::t('Checked in via QR code scan'),
                ]);
            } elseif ($registration->status === ContentEventRegistration::STATUS_ATTENDED) {
                $alreadyCheckedIn = true;
            }
        }

        // SEO
        SeoHelper::setTitle(T::t('Event Check-in'));

        return $this->render('check-in', [
            'registration' => $registration,
            'event' => $event,
            'content' => $content,
            'checkedIn' => $checkedIn,
            'alreadyCheckedIn' => $alreadyCheckedIn,
            'canCheckIn' => $canCheckIn,
        ]);
    }

    /**
     * Download ICS calendar file
     *
     * @param string $slug
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionCalendar($slug)
    {
        $event = $this->findEvent($slug);
        $content = $event->content;

        $ics = EventHelper::generateICS($event);
        $filename = \yii\helpers\Inflector::slug($content->title) . '.ics';

        return Yii::$app->response->sendContentAsFile($ics, $filename, [
            'mimeType' => 'text/calendar',
        ]);
    }

    /**
     * User's registrations
     *
     * @return string
     */
    public function actionMyRegistrations()
    {
        if (Yii::$app->user->isGuest) {
            Yii::$app->user->setReturnUrl(['event/my-registrations']);
            return $this->redirect(['/site/login']);
        }

        $registrations = EventHelper::getUserRegistrations();

        SeoHelper::setTitle(T::t('My Event Registrations'));

        return $this->render('my-registrations', [
            'registrations' => $registrations,
        ]);
    }

    /**
     * Find event by slug
     *
     * @param string $slug
     * @param bool $checkPublished
     * @return ContentEvent
     * @throws NotFoundHttpException
     */
    protected function findEvent($slug, $checkPublished = true)
    {
        $contentType = EventHelper::getEventType();

        if (!$contentType) {
            throw new NotFoundHttpException(T::t('Event type not configured.'));
        }

        $query = ContentEvent::find()
            ->joinWith('content')
            ->andWhere(['{{%content}}.slug' => $slug])
            ->andWhere(['{{%content}}.content_type_id' => $contentType->id])
            ->andWhere(['{{%content}}.deleted_at' => null]);

        if ($checkPublished) {
            $query->andWhere(['{{%content}}.status' => Content::STATUS_PUBLISHED]);
        }

        $event = $query->one();

        if (!$event) {
            throw new NotFoundHttpException(T::t('Event not found.'));
        }

        return $event;
    }
}
