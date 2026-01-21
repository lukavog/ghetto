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
use app\models\Subscription;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\InvoiceHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * SubscriptionsController implements CRUD for Subscription model.
 */
class SubscriptionsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageSubscriptions')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage subscriptions.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'cancel' => ['post'],
                    'pause' => ['post'],
                    'resume' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Subscription models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Subscription::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalSubscriptions = Subscription::find()->count();
        $activeSubscriptions = Subscription::find()->where(['status' => Subscription::STATUS_ACTIVE])->count();
        $trialSubscriptions = Subscription::find()->where(['status' => Subscription::STATUS_TRIALING])->count();
        $mrr = Subscription::find()
            ->where(['status' => Subscription::STATUS_ACTIVE])
            ->sum('amount') ?: 0;

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalSubscriptions' => $totalSubscriptions,
            'activeSubscriptions' => $activeSubscriptions,
            'trialSubscriptions' => $trialSubscriptions,
            'mrr' => $mrr,
        ]);
    }

    /**
     * Displays a single Subscription model.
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
     * Cancel subscription.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionCancel($id)
    {
        $model = $this->findModel($id);
        $immediately = Yii::$app->request->post('immediately', false);

        if (InvoiceHelper::cancelSubscription($id, !$immediately)) {
            ActivityLog::log('admin.subscription.cancel', [
                'entity_type' => 'Subscription',
                'entity_id' => $model->id,
                'new_value' => ['immediately' => $immediately],
            ]);
            FlashHelper::success(T::t('Subscription canceled.'));
        } else {
            FlashHelper::error(T::t('Failed to cancel subscription.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Pause subscription.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionPause($id)
    {
        $model = $this->findModel($id);
        $model->status = Subscription::STATUS_PAUSED;

        if ($model->save(false)) {
            ActivityLog::log('admin.subscription.pause', [
                'entity_type' => 'Subscription',
                'entity_id' => $model->id,
            ]);
            FlashHelper::success(T::t('Subscription paused.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Resume subscription.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionResume($id)
    {
        $model = $this->findModel($id);
        $model->status = Subscription::STATUS_ACTIVE;

        if ($model->save(false)) {
            ActivityLog::log('admin.subscription.resume', [
                'entity_type' => 'Subscription',
                'entity_id' => $model->id,
            ]);
            FlashHelper::success(T::t('Subscription resumed.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Finds the Subscription model based on its primary key value.
     *
     * @param int $id
     * @return Subscription
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Subscription::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested subscription does not exist.'));
    }
}
