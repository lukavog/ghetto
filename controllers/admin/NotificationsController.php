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
use app\models\Notification;
use app\models\User;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\NotificationHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * NotificationsController for managing and sending notifications.
 */
class NotificationsController extends Controller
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
                            if (!RbacHelper::checkAccess('viewAdminPanel')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to access the admin panel.'));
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
                    'send' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all notifications.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Notification::find()->orderBy(['created_at' => SORT_DESC]);

        // Filters
        $userId = Yii::$app->request->get('user_id');
        if ($userId) {
            $query->andWhere(['user_id' => $userId]);
        }

        $type = Yii::$app->request->get('type');
        if ($type) {
            $query->andWhere(['type' => $type]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);

        // Get counts per type
        $typeCounts = Notification::find()
            ->select(['type', 'COUNT(*) as count'])
            ->groupBy('type')
            ->asArray()
            ->all();
        $typeCounts = array_column($typeCounts, 'count', 'type');
        $totalCount = Notification::find()->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'userFilter' => $userId,
            'typeFilter' => $type,
            'typeCounts' => $typeCounts,
            'totalCount' => $totalCount,
        ]);
    }

    /**
     * Send notification to user(s).
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        if (Yii::$app->request->isPost) {
            $userIds = Yii::$app->request->post('user_ids', []);
            $sendToAll = Yii::$app->request->post('send_to_all', false);
            $title = Yii::$app->request->post('title');
            $message = Yii::$app->request->post('message');
            $type = Yii::$app->request->post('type', Notification::TYPE_INFO);

            if (empty($title)) {
                Yii::$app->session->setFlash('error', T::t('Title is required.'));
                return $this->render('create', ['users' => $this->getActiveUsers()]);
            }

            if ($sendToAll) {
                $userIds = User::findActive()->select('id')->column();
            }

            if (empty($userIds)) {
                Yii::$app->session->setFlash('error', T::t('Please select at least one user.'));
                return $this->render('create', ['users' => $this->getActiveUsers()]);
            }

            $count = 0;
            foreach ($userIds as $userId) {
                $notification = NotificationHelper::fromAdmin($userId, $title, $message, ['type' => $type]);
                if ($notification) {
                    $count++;
                }
            }

            ActivityLog::log('admin.notification.send', [
                'entity_type' => 'Notification',
                'new_value' => [
                    'title' => $title,
                    'recipients' => $count,
                    'type' => $type,
                ],
            ]);

            Yii::$app->session->setFlash('success', strtr(T::t('Notification sent to {count} user(s).'), ['{count}' => $count]));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'users' => $this->getActiveUsers(),
        ]);
    }

    /**
     * Delete a notification.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();

        Yii::$app->session->setFlash('success', T::t('Notification deleted.'));
        return $this->redirect(['index']);
    }

    /**
     * Get active users for dropdown.
     *
     * @return array
     */
    protected function getActiveUsers()
    {
        return User::findActive()
            ->select(['id', 'username', 'email'])
            ->orderBy(['username' => SORT_ASC])
            ->asArray()
            ->all();
    }

    /**
     * Finds the Notification model.
     *
     * @param int $id
     * @return Notification
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Notification::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('Notification not found.'));
    }
}
