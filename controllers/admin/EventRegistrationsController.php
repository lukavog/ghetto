<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\ContentEvent;
use app\models\ContentEventRegistration;
use app\models\ContentEventTicket;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\EventHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * EventRegistrationsController implements CRUD for Event Registrations.
 */
class EventRegistrationsController extends Controller
{
    /**
     * @var string Admin layout
     */
    public $layout = 'admin';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            // Feature access check - blocks if feature is disabled
            'featureAccess' => [
                'class' => FeatureAccessBehavior::class,
            ],
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (!AdminHelper::isEnabled()) {
                                throw new ForbiddenHttpException(T::t('Admin panel is currently disabled.'));
                            }

                            if (!EventHelper::isEnabled()) {
                                throw new ForbiddenHttpException(T::t('Events feature is not enabled.'));
                            }

                            if (!RbacHelper::checkAccess('manageEventRegistrations')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage registrations.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'confirm' => ['post'],
                    'cancel' => ['post'],
                    'check-in' => ['post'],
                    'delete' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Registrations (across all events)
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = ContentEventRegistration::find()
            ->joinWith(['event', 'event.content', 'ticket'])
            ->orderBy(['{{%content_event_registration}}.created_at' => SORT_DESC]);

        // Apply filters
        $eventId = Yii::$app->request->get('event_id');
        $status = Yii::$app->request->get('status');
        $search = Yii::$app->request->get('search');

        if ($eventId) {
            $query->andWhere(['{{%content_event_registration}}.event_id' => $eventId]);
        }

        if ($status) {
            $query->andWhere(['{{%content_event_registration}}.status' => $status]);
        }

        if ($search) {
            $query->andWhere([
                'or',
                ['like', '{{%content_event_registration}}.guest_name', $search],
                ['like', '{{%content_event_registration}}.guest_email', $search],
            ]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        // Get events for filter dropdown
        $events = ContentEvent::find()
            ->joinWith('content')
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->orderBy(['{{%content_event}}.start_datetime' => SORT_DESC])
            ->all();

        $eventOptions = [];
        foreach ($events as $event) {
            $eventOptions[$event->id] = $event->content->title;
        }

        // Statistics
        $stats = [
            'total' => ContentEventRegistration::find()->count(),
            'pending' => ContentEventRegistration::pending()->count(),
            'confirmed' => ContentEventRegistration::confirmed()->count(),
        ];

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'eventId' => $eventId,
            'status' => $status,
            'search' => $search,
            'eventOptions' => $eventOptions,
            'stats' => $stats,
        ]);
    }

    /**
     * Lists registrations for a specific event
     *
     * @param int $event_id Event ID
     * @return string
     */
    public function actionEvent($event_id)
    {
        $event = $this->findEvent($event_id);

        $query = ContentEventRegistration::find()
            ->joinWith(['ticket'])
            ->where(['{{%content_event_registration}}.event_id' => $event_id])
            ->orderBy(['{{%content_event_registration}}.created_at' => SORT_DESC]);

        // Apply filters
        $status = Yii::$app->request->get('status');
        $ticketId = Yii::$app->request->get('ticket_id');

        if ($status) {
            $query->andWhere(['{{%content_event_registration}}.status' => $status]);
        }

        if ($ticketId) {
            $query->andWhere(['{{%content_event_registration}}.ticket_id' => $ticketId]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        // Statistics
        $stats = EventHelper::getEventStats($event);

        return $this->render('event', [
            'event' => $event,
            'dataProvider' => $dataProvider,
            'status' => $status,
            'ticketId' => $ticketId,
            'stats' => $stats,
        ]);
    }

    /**
     * Creates a new registration for an event (admin manual registration)
     *
     * @param int $event_id Event ID
     * @return string|Response
     */
    public function actionCreate($event_id)
    {
        $event = $this->findEvent($event_id);

        $model = new ContentEventRegistration();
        $model->event_id = $event_id;
        $model->status = ContentEventRegistration::STATUS_CONFIRMED;
        $model->confirmed_at = time();
        $model->payment_status = ContentEventRegistration::PAYMENT_NA;

        if ($model->load(Yii::$app->request->post())) {
            // Handle custom answers
            $customAnswers = Yii::$app->request->post('custom_answers', []);
            if (!empty($customAnswers)) {
                $model->custom_answers = \yii\helpers\Json::encode($customAnswers);
            }

            if ($model->save()) {
                // Increment ticket sold count
                if ($model->ticket) {
                    $model->ticket->incrementSold($model->quantity);
                }

                ActivityLog::log('admin.event.registration.create', [
                    'entity_type' => 'ContentEventRegistration',
                    'entity_id' => $model->id,
                    'new_value' => [
                        'guest_name' => $model->guest_name,
                        'guest_email' => $model->guest_email,
                        'ticket_id' => $model->ticket_id,
                        'quantity' => $model->quantity,
                    ],
                ]);

                FlashHelper::success(T::t('Registration created successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        // Get active tickets for dropdown
        $tickets = ContentEventTicket::find()
            ->where(['event_id' => $event_id, 'status' => ContentEventTicket::STATUS_ACTIVE])
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        $ticketOptions = [];
        foreach ($tickets as $ticket) {
            $ticketOptions[$ticket->id] = $ticket->name . ' - ' . $ticket->getFormattedPrice();
        }

        return $this->render('create', [
            'model' => $model,
            'event' => $event,
            'ticketOptions' => $ticketOptions,
        ]);
    }

    /**
     * View a single registration
     *
     * @param int $id Registration ID
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Confirm a registration
     *
     * @param int $id Registration ID
     * @return Response
     */
    public function actionConfirm($id)
    {
        $model = $this->findModel($id);

        if ($model->status !== ContentEventRegistration::STATUS_PENDING) {
            FlashHelper::error(T::t('This registration cannot be confirmed.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        if ($model->confirm()) {
            ActivityLog::log('admin.event.registration.confirm', [
                'entity_type' => 'ContentEventRegistration',
                'entity_id' => $model->id,
            ]);

            FlashHelper::success(T::t('Registration confirmed.'));
        } else {
            FlashHelper::error(T::t('Failed to confirm registration.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Cancel a registration
     *
     * @param int $id Registration ID
     * @return Response
     */
    public function actionCancel($id)
    {
        $model = $this->findModel($id);

        $reason = Yii::$app->request->post('reason', T::t('Cancelled by administrator'));

        if ($model->cancel($reason)) {
            ActivityLog::log('admin.event.registration.cancel', [
                'entity_type' => 'ContentEventRegistration',
                'entity_id' => $model->id,
            ]);

            FlashHelper::success(T::t('Registration cancelled.'));
        } else {
            FlashHelper::error(T::t('Failed to cancel registration.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Check in an attendee
     *
     * @param int $id Registration ID
     * @return Response
     */
    public function actionCheckIn($id)
    {
        $model = $this->findModel($id);

        if (!RbacHelper::checkAccess('checkInAttendees')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to check in attendees.'));
        }

        if ($model->status !== ContentEventRegistration::STATUS_CONFIRMED) {
            FlashHelper::error(T::t('Only confirmed registrations can be checked in.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        if ($model->checkIn()) {
            ActivityLog::log('admin.event.registration.checkin', [
                'entity_type' => 'ContentEventRegistration',
                'entity_id' => $model->id,
            ]);

            FlashHelper::success(T::t('Attendee checked in.'));
        } else {
            FlashHelper::error(T::t('Failed to check in attendee.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Mark as no-show
     *
     * @param int $id Registration ID
     * @return Response
     */
    public function actionNoShow($id)
    {
        $model = $this->findModel($id);

        if ($model->markNoShow()) {
            ActivityLog::log('admin.event.registration.noshow', [
                'entity_type' => 'ContentEventRegistration',
                'entity_id' => $model->id,
            ]);

            FlashHelper::success(T::t('Marked as no-show.'));
        } else {
            FlashHelper::error(T::t('Failed to update registration.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Update registration notes
     *
     * @param int $id Registration ID
     * @return Response
     */
    public function actionUpdateNotes($id)
    {
        $model = $this->findModel($id);

        $notes = Yii::$app->request->post('notes', '');
        $model->notes = $notes;

        if ($model->save(false)) {
            FlashHelper::success(T::t('Notes updated.'));
        } else {
            FlashHelper::error(T::t('Failed to update notes.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Resend confirmation email
     *
     * @param int $id Registration ID
     * @return Response
     */
    public function actionResendConfirmation($id)
    {
        $model = $this->findModel($id);

        if (EventHelper::sendConfirmationEmail($model)) {
            $model->confirmation_sent_at = time();
            $model->save(false);

            FlashHelper::success(T::t('Confirmation email resent.'));
        } else {
            FlashHelper::error(T::t('Failed to send confirmation email.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Bulk check-in via QR scanner
     *
     * @param int $event_id Event ID
     * @return string|Response
     */
    public function actionScanner($event_id)
    {
        $event = $this->findEvent($event_id);

        if (!RbacHelper::checkAccess('checkInAttendees')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to check in attendees.'));
        }

        return $this->render('scanner', [
            'event' => $event,
        ]);
    }

    /**
     * Process QR scan (AJAX)
     *
     * @return array
     */
    public function actionProcessScan()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $token = Yii::$app->request->post('token');

        if (empty($token)) {
            return ['success' => false, 'message' => T::t('Invalid QR code.')];
        }

        $registration = ContentEventRegistration::findByCheckInToken($token);

        if (!$registration) {
            return ['success' => false, 'message' => T::t('Registration not found.')];
        }

        if ($registration->checked_in_at) {
            return [
                'success' => false,
                'message' => T::t('Already checked in at {time}', [
                    'time' => date('H:i', $registration->checked_in_at)
                ]),
                'registration' => $this->formatRegistration($registration),
            ];
        }

        if ($registration->status !== ContentEventRegistration::STATUS_CONFIRMED) {
            return [
                'success' => false,
                'message' => T::t('Registration is not confirmed. Status: {status}', [
                    'status' => $registration->getStatusLabel()
                ]),
                'registration' => $this->formatRegistration($registration),
            ];
        }

        if ($registration->checkIn()) {
            return [
                'success' => true,
                'message' => T::t('Checked in successfully!'),
                'registration' => $this->formatRegistration($registration),
            ];
        }

        return ['success' => false, 'message' => T::t('Failed to check in.')];
    }

    /**
     * Format registration data for JSON response
     *
     * @param ContentEventRegistration $registration
     * @return array
     */
    protected function formatRegistration($registration)
    {
        return [
            'id' => $registration->id,
            'name' => $registration->getAttendeeName(),
            'email' => $registration->getAttendeeEmail(),
            'ticket' => $registration->ticket->name,
            'quantity' => $registration->quantity,
            'status' => $registration->getStatusLabel(),
            'checked_in' => $registration->checked_in_at ? true : false,
        ];
    }

    /**
     * Finds the ContentEventRegistration model
     *
     * @param int $id
     * @return ContentEventRegistration
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = ContentEventRegistration::findOne($id);

        if ($model === null) {
            throw new NotFoundHttpException(T::t('Registration not found.'));
        }

        return $model;
    }

    /**
     * Finds the ContentEvent model
     *
     * @param int $id
     * @return ContentEvent
     * @throws NotFoundHttpException
     */
    protected function findEvent($id)
    {
        $model = ContentEvent::find()
            ->joinWith('content')
            ->where(['{{%content_event}}.id' => $id])
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('Event not found.'));
        }

        return $model;
    }
}
