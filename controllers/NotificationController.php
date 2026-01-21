<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\Notification;
use app\helpers\NotificationHelper;
use app\helpers\SeoHelper;
use app\helpers\T;

/**
 * NotificationController handles user notifications.
 */
class NotificationController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'], // Only authenticated users
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'mark-read' => ['post'],
                    'mark-all-read' => ['post'],
                    'dismiss' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Displays notification center - list of all notifications.
     *
     * @return string
     */
    public function actionIndex()
    {
        if (!NotificationHelper::isEnabled()) {
            throw new NotFoundHttpException(T::t('Notifications are disabled.'));
        }

        SeoHelper::setTitle(T::t('Notifications'));

        $userId = Yii::$app->user->id;

        // Get all notifications for user
        $notifications = Notification::forUser($userId)->all();

        // Get unread count
        $unreadCount = Notification::getUnreadCount($userId);

        return $this->render('index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    /**
     * View a single notification.
     *
     * @param int $id Notification ID
     * @return string|\yii\web\Response
     */
    public function actionView($id)
    {
        $notification = $this->findModel($id);

        // Mark as read when viewed
        $notification->markAsRead();

        // If there's an action URL, redirect to it
        if ($notification->action_url) {
            return $this->redirect($notification->action_url);
        }

        return $this->render('view', [
            'notification' => $notification,
        ]);
    }

    /**
     * Mark a notification as read.
     *
     * @param int $id Notification ID
     * @return \yii\web\Response
     */
    public function actionMarkRead($id)
    {
        $notification = $this->findModel($id);
        $notification->markAsRead();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            return ['success' => true];
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    /**
     * Mark all notifications as read.
     *
     * @return \yii\web\Response
     */
    public function actionMarkAllRead()
    {
        NotificationHelper::markAllAsRead();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            return ['success' => true];
        }

        Yii::$app->session->setFlash('success', T::t('All notifications marked as read.'));
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    /**
     * Dismiss a notification.
     *
     * @param int $id Notification ID
     * @return \yii\web\Response
     */
    public function actionDismiss($id)
    {
        $notification = $this->findModel($id);
        $notification->dismiss();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            return ['success' => true];
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    /**
     * Get unread count (AJAX endpoint).
     *
     * @return array
     */
    public function actionUnreadCount()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return [
            'count' => NotificationHelper::getUnreadCount(),
        ];
    }

    /**
     * Finds the Notification model based on its primary key value.
     * Ensures the notification belongs to the current user.
     *
     * @param int $id
     * @return Notification the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     * @throws ForbiddenHttpException if notification belongs to another user
     */
    protected function findModel($id)
    {
        $notification = Notification::findOne($id);

        if ($notification === null) {
            throw new NotFoundHttpException(T::t('Notification not found.'));
        }

        if ($notification->user_id !== Yii::$app->user->id) {
            throw new ForbiddenHttpException(T::t('You are not allowed to access this notification.'));
        }

        return $notification;
    }
}
