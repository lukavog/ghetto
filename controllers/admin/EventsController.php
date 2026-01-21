<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\Content;
use app\models\ContentType;
use app\models\ContentEvent;
use app\models\ContentEventTicket;
use app\models\ContentEventRegistration;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\EventHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * EventsController implements CRUD for Events.
 */
class EventsController extends Controller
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

                            $hasPermission = RbacHelper::checkAccess('manageEvents')
                                || RbacHelper::checkAccess('createEvent')
                                || RbacHelper::checkAccess('updateEvent')
                                || RbacHelper::checkAccess('updateOwnEvent');

                            if (!$hasPermission) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage events.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'delete-ticket' => ['post'],
                    'publish' => ['post'],
                    'unpublish' => ['post'],
                    'cancel-event' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Events.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = ContentEvent::find()
            ->joinWith('content')
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->orderBy(['{{%content_event}}.start_datetime' => SORT_DESC]);

        // Apply filters
        $filter = Yii::$app->request->get('filter', 'all');
        $status = Yii::$app->request->get('status');
        $search = Yii::$app->request->get('search');

        switch ($filter) {
            case 'upcoming':
                $query->andWhere(['>', '{{%content_event}}.start_datetime', date('Y-m-d H:i:s')])
                      ->andWhere(['{{%content_event}}.event_status' => ContentEvent::EVENT_STATUS_SCHEDULED])
                      ->orderBy(['{{%content_event}}.start_datetime' => SORT_ASC]);
                break;
            case 'past':
                $query->andWhere(['<', '{{%content_event}}.start_datetime', date('Y-m-d H:i:s')]);
                break;
            case 'cancelled':
                $query->andWhere(['{{%content_event}}.event_status' => ContentEvent::EVENT_STATUS_CANCELLED]);
                break;
        }

        if ($status) {
            $query->andWhere(['{{%content}}.status' => $status]);
        }

        if ($search) {
            // Escape LIKE wildcards to prevent injection
            $escapedSearch = addcslashes($search, '%_\\');
            $query->andWhere(['like', '{{%content}}.title', $escapedSearch]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $stats = EventHelper::getStats();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'filter' => $filter,
            'status' => $status,
            'search' => $search,
            'stats' => $stats,
        ]);
    }

    /**
     * Displays a single Event.
     *
     * @param int $id Event ID
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $stats = EventHelper::getEventStats($model);

        // Get registrations summary
        $registrations = ContentEventRegistration::find()
            ->where(['event_id' => $model->id])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(10)
            ->all();

        return $this->render('view', [
            'model' => $model,
            'stats' => $stats,
            'registrations' => $registrations,
        ]);
    }

    /**
     * Creates a new Event.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        if (!RbacHelper::checkAccess('createEvent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to create events.'));
        }

        $eventType = EventHelper::getEventType();
        if (!$eventType) {
            FlashHelper::error(T::t('Event content type is not configured.'));
            return $this->redirect(['index']);
        }

        $content = new Content();
        $content->content_type_id = $eventType->id;
        $content->author_id = Yii::$app->user->id;
        $content->blocks = $eventType->default_blocks ?: '[]';

        $event = new ContentEvent();

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();

            if ($content->load($post) && $event->load($post)) {
                // Handle featured image upload BEFORE validation
                $content->featuredImageFile = UploadedFile::getInstance($content, 'featuredImageFile');
                if ($content->featuredImageFile) {
                    if (!$content->uploadFeaturedImage()) {
                        $content->featuredImageFile = null;
                    } else {
                        $content->featuredImageFile = null;
                    }
                }

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    if ($content->save()) {
                        $event->content_id = $content->id;

                        if ($event->save()) {
                            // Create default ticket if provided
                            if (isset($post['ContentEventTicket'])) {
                                $ticket = new ContentEventTicket();
                                $ticket->event_id = $event->id;
                                $ticket->load($post);
                                $ticket->save();
                            }

                            $transaction->commit();

                            ActivityLog::log('admin.event.create', [
                                'entity_type' => 'ContentEvent',
                                'entity_id' => $event->id,
                                'new_value' => [
                                    'title' => $content->title,
                                    'start_datetime' => $event->start_datetime,
                                ],
                            ]);

                            FlashHelper::success(T::t('Event created successfully.'));
                            return $this->redirect(['view', 'id' => $event->id]);
                        }
                    }
                    $transaction->rollBack();
                } catch (\Exception $e) {
                    $transaction->rollBack();
                    Yii::error('Failed to create event: ' . $e->getMessage(), 'events');
                    FlashHelper::error(T::t('Failed to create event.'));
                }
            }
        }

        return $this->render('create', [
            'content' => $content,
            'event' => $event,
            'eventType' => $eventType,
        ]);
    }

    /**
     * Updates an existing Event.
     *
     * @param int $id Event ID
     * @return string|Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionUpdate($id)
    {
        $event = $this->findModel($id);
        $content = $event->content;

        // Check permission
        if (!$this->canManage($event)) {
            throw new ForbiddenHttpException(T::t('You do not have permission to edit this event.'));
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();

            if ($content->load($post) && $event->load($post)) {
                // Handle remove featured image request
                if (Yii::$app->request->post('remove_featured_image')) {
                    $content->removeFeaturedImage();
                }

                // Handle featured image upload BEFORE validation
                $content->featuredImageFile = UploadedFile::getInstance($content, 'featuredImageFile');
                if ($content->featuredImageFile) {
                    if (!$content->uploadFeaturedImage()) {
                        $content->featuredImageFile = null;
                    } else {
                        $content->featuredImageFile = null;
                    }
                }

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    if ($content->save() && $event->save()) {
                        $transaction->commit();

                        ActivityLog::log('admin.event.update', [
                            'entity_type' => 'ContentEvent',
                            'entity_id' => $event->id,
                        ]);

                        FlashHelper::success(T::t('Event updated successfully.'));
                        return $this->redirect(['view', 'id' => $event->id]);
                    }
                    $transaction->rollBack();
                } catch (\Exception $e) {
                    $transaction->rollBack();
                    Yii::error('Failed to update event: ' . $e->getMessage(), 'events');
                    FlashHelper::error(T::t('Failed to update event.'));
                }
            }
        }

        return $this->render('update', [
            'content' => $content,
            'event' => $event,
            'eventType' => EventHelper::getEventType(),
        ]);
    }

    /**
     * Deletes an Event (soft delete).
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionDelete($id)
    {
        $event = $this->findModel($id);

        if (!$this->canManage($event)) {
            throw new ForbiddenHttpException(T::t('You do not have permission to delete this event.'));
        }

        if (!RbacHelper::checkAccess('deleteEvent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to delete events.'));
        }

        $content = $event->content;
        $content->softDelete();

        ActivityLog::log('admin.event.delete', [
            'entity_type' => 'ContentEvent',
            'entity_id' => $event->id,
        ]);

        FlashHelper::success(T::t('Event deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Publish event
     *
     * @param int $id
     * @return Response
     */
    public function actionPublish($id)
    {
        $event = $this->findModel($id);

        if (!RbacHelper::checkAccess('publishEvent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to publish events.'));
        }

        $content = $event->content;
        $content->publish();

        ActivityLog::log('admin.event.publish', [
            'entity_type' => 'ContentEvent',
            'entity_id' => $event->id,
        ]);

        FlashHelper::success(T::t('Event published.'));
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Unpublish event
     *
     * @param int $id
     * @return Response
     */
    public function actionUnpublish($id)
    {
        $event = $this->findModel($id);

        if (!RbacHelper::checkAccess('publishEvent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to unpublish events.'));
        }

        $content = $event->content;
        $content->unpublish();

        ActivityLog::log('admin.event.unpublish', [
            'entity_type' => 'ContentEvent',
            'entity_id' => $event->id,
        ]);

        FlashHelper::success(T::t('Event unpublished.'));
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Cancel event
     *
     * @param int $id
     * @return Response
     */
    public function actionCancelEvent($id)
    {
        $event = $this->findModel($id);

        if (!$this->canManage($event)) {
            throw new ForbiddenHttpException(T::t('You do not have permission to cancel this event.'));
        }

        $reason = Yii::$app->request->post('reason', '');
        $event->event_status = ContentEvent::EVENT_STATUS_CANCELLED;
        $event->cancellation_reason = $reason;

        if ($event->save()) {
            ActivityLog::log('admin.event.cancel', [
                'entity_type' => 'ContentEvent',
                'entity_id' => $event->id,
            ]);

            // TODO: Notify registered attendees

            FlashHelper::success(T::t('Event cancelled.'));
        } else {
            FlashHelper::error(T::t('Failed to cancel event.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Manage tickets for an event
     *
     * @param int $id Event ID
     * @return string|Response
     */
    public function actionTickets($id)
    {
        $event = $this->findModel($id);

        if (!$this->canManage($event)) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage this event.'));
        }

        $tickets = $event->getTickets()->all();

        $newTicket = new ContentEventTicket();
        $newTicket->event_id = $event->id;

        if (Yii::$app->request->isPost) {
            if ($newTicket->load(Yii::$app->request->post()) && $newTicket->save()) {
                ActivityLog::log('admin.event.ticket.create', [
                    'entity_type' => 'ContentEventTicket',
                    'entity_id' => $newTicket->id,
                    'new_value' => ['event_id' => $event->id, 'name' => $newTicket->name],
                ]);

                FlashHelper::success(T::t('Ticket created successfully.'));
                return $this->redirect(['tickets', 'id' => $id]);
            }
        }

        return $this->render('tickets', [
            'event' => $event,
            'tickets' => $tickets,
            'newTicket' => $newTicket,
        ]);
    }

    /**
     * Update a ticket
     *
     * @param int $id Ticket ID
     * @return string|Response
     */
    public function actionUpdateTicket($id)
    {
        $ticket = ContentEventTicket::findOne($id);

        if (!$ticket) {
            throw new NotFoundHttpException(T::t('Ticket not found.'));
        }

        $event = $ticket->event;

        if (!$this->canManage($event)) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage this event.'));
        }

        if (Yii::$app->request->isPost) {
            if ($ticket->load(Yii::$app->request->post()) && $ticket->save()) {
                ActivityLog::log('admin.event.ticket.update', [
                    'entity_type' => 'ContentEventTicket',
                    'entity_id' => $ticket->id,
                ]);

                FlashHelper::success(T::t('Ticket updated.'));
                return $this->redirect(['tickets', 'id' => $event->id]);
            }
        }

        return $this->render('update-ticket', [
            'event' => $event,
            'ticket' => $ticket,
        ]);
    }

    /**
     * Delete a ticket
     *
     * @param int $id Ticket ID
     * @return Response
     */
    public function actionDeleteTicket($id)
    {
        $ticket = ContentEventTicket::findOne($id);

        if (!$ticket) {
            throw new NotFoundHttpException(T::t('Ticket not found.'));
        }

        $event = $ticket->event;

        if (!$this->canManage($event)) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage this event.'));
        }

        // Check if ticket has registrations
        $registrationCount = $ticket->getRegistrations()->count();
        if ($registrationCount > 0) {
            FlashHelper::error(T::t('Cannot delete ticket with existing registrations.'));
            return $this->redirect(['tickets', 'id' => $event->id]);
        }

        $ticket->status = ContentEventTicket::STATUS_DELETED;
        $ticket->save(false);

        ActivityLog::log('admin.event.ticket.delete', [
            'entity_type' => 'ContentEventTicket',
            'entity_id' => $ticket->id,
        ]);

        FlashHelper::success(T::t('Ticket deleted.'));
        return $this->redirect(['tickets', 'id' => $event->id]);
    }

    /**
     * Export registrations
     *
     * @param int $id Event ID
     * @return Response
     */
    public function actionExportRegistrations($id)
    {
        $event = $this->findModel($id);

        if (!RbacHelper::checkAccess('exportRegistrations')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to export registrations.'));
        }

        $registrations = ContentEventRegistration::find()
            ->where(['event_id' => $event->id])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        // Generate CSV
        $csv = "ID,Name,Email,Phone,Ticket,Quantity,Status,Payment Status,Amount,Registered At\n";

        foreach ($registrations as $reg) {
            $csv .= sprintf(
                "%d,\"%s\",\"%s\",\"%s\",\"%s\",%d,\"%s\",\"%s\",%.2f,\"%s\"\n",
                $reg->id,
                $reg->getAttendeeName(),
                $reg->getAttendeeEmail(),
                $reg->guest_phone ?: '',
                $reg->ticket->name,
                $reg->quantity,
                $reg->getStatusLabel(),
                $reg->getPaymentStatusLabel(),
                $reg->amount_paid ?: 0,
                date('Y-m-d H:i:s', $reg->created_at)
            );
        }

        $filename = 'registrations-' . $event->content->slug . '-' . date('Y-m-d') . '.csv';

        return Yii::$app->response->sendContentAsFile($csv, $filename, [
            'mimeType' => 'text/csv',
        ]);
    }

    /**
     * Finds the ContentEvent model based on its primary key value.
     *
     * @param int $id
     * @return ContentEvent
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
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

    /**
     * Check if current user can manage the event
     *
     * @param ContentEvent $event
     * @return bool
     */
    protected function canManage($event)
    {
        if (RbacHelper::checkAccess('manageEvents') || RbacHelper::checkAccess('updateEvent')) {
            return true;
        }

        if (RbacHelper::checkAccess('updateOwnEvent')) {
            return $event->content->author_id === Yii::$app->user->id;
        }

        return false;
    }
}
