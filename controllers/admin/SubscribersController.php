<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\Subscriber;
use app\models\search\SubscriberSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * SubscribersController implements CRUD for Subscriber model.
 */
class SubscribersController extends Controller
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
                            if (!RbacHelper::checkAccess('manageSubscribers')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage subscribers.'));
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
                    'toggle-status' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Subscriber models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new SubscriberSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Statistics
        $totalSubscribers = Subscriber::find()->where(['deleted_at' => null])->count();
        $activeSubscribers = Subscriber::find()->where(['status' => Subscriber::STATUS_ACTIVE, 'deleted_at' => null])->count();
        $pendingSubscribers = Subscriber::find()->where(['status' => Subscriber::STATUS_PENDING, 'deleted_at' => null])->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalSubscribers' => $totalSubscribers,
            'activeSubscribers' => $activeSubscribers,
            'pendingSubscribers' => $pendingSubscribers,
        ]);
    }

    /**
     * Displays a single Subscriber model.
     *
     * @param int $id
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
     * Deletes (soft delete) an existing Subscriber model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->softDelete();

        ActivityLog::log('admin.subscriber.delete', [
            'entity_type' => 'Subscriber',
            'entity_id' => $model->id,
            'old_value' => ['email' => $model->email],
        ]);

        Yii::$app->session->setFlash('success', T::t('Subscriber deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggles subscriber status (active/inactive).
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);

        $oldStatus = $model->status;
        $model->status = ($model->status == Subscriber::STATUS_ACTIVE)
            ? Subscriber::STATUS_UNSUBSCRIBED
            : Subscriber::STATUS_ACTIVE;
        $model->save(false);

        ActivityLog::log('admin.subscriber.toggle-status', [
            'entity_type' => 'Subscriber',
            'entity_id' => $model->id,
            'old_value' => ['status' => $oldStatus],
            'new_value' => ['status' => $model->status],
        ]);

        return [
            'success' => true,
            'message' => T::t('Subscriber status updated.'),
            'newStatus' => $model->status,
            'newStatusLabel' => $model->getStatusName(),
        ];
    }

    /**
     * Exports subscribers to CSV.
     *
     * @return Response
     */
    public function actionExport()
    {
        $subscribers = Subscriber::find()
            ->where(['status' => Subscriber::STATUS_ACTIVE, 'deleted_at' => null])
            ->orderBy(['email' => SORT_ASC])
            ->all();

        $csv = "Email,Status,Verified At,Created At\n";
        foreach ($subscribers as $subscriber) {
            $csv .= sprintf(
                "%s,%s,%s,%s\n",
                $subscriber->email,
                $subscriber->getStatusName(),
                $subscriber->verified_at ? date('Y-m-d H:i:s', $subscriber->verified_at) : '',
                date('Y-m-d H:i:s', $subscriber->created_at)
            );
        }

        ActivityLog::log('admin.subscriber.export', [
            'entity_type' => 'Subscriber',
            'new_value' => ['count' => count($subscribers)],
        ]);

        return Yii::$app->response->sendContentAsFile(
            $csv,
            'subscribers_' . date('Y-m-d') . '.csv',
            ['mimeType' => 'text/csv']
        );
    }

    /**
     * Finds the Subscriber model based on its primary key value.
     *
     * @param int $id
     * @return Subscriber
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Subscriber::findOne(['id' => $id, 'deleted_at' => null])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested subscriber does not exist.'));
    }
}
