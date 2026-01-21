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
use app\models\AffiliatePayout;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\AffiliateHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * AffiliatePayoutsController implements CRUD for AffiliatePayout model.
 */
class AffiliatePayoutsController extends Controller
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
                            if (!RbacHelper::checkAccess('processPayouts')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to process payouts.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'process' => ['post'],
                    'fail' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all AffiliatePayout models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = AffiliatePayout::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $pendingPayouts = AffiliatePayout::find()->where(['status' => AffiliatePayout::STATUS_PENDING])->count();
        $pendingAmount = AffiliatePayout::find()->where(['status' => AffiliatePayout::STATUS_PENDING])->sum('amount') ?: 0;

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'pendingPayouts' => $pendingPayouts,
            'pendingAmount' => $pendingAmount,
        ]);
    }

    /**
     * Displays a single AffiliatePayout model.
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
     * Process payout.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionProcess($id)
    {
        $transactionId = Yii::$app->request->post('transaction_id');

        if (AffiliateHelper::processPayout($id, $transactionId)) {
            ActivityLog::log('admin.affiliate-payout.process', [
                'entity_type' => 'AffiliatePayout',
                'entity_id' => $id,
                'new_value' => ['transaction_id' => $transactionId],
            ]);
            FlashHelper::success(T::t('Payout processed successfully.'));
        } else {
            FlashHelper::error(T::t('Failed to process payout.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Mark payout as failed.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionFail($id)
    {
        $reason = Yii::$app->request->post('reason', 'Processing failed');

        if (AffiliateHelper::failPayout($id, $reason)) {
            ActivityLog::log('admin.affiliate-payout.fail', [
                'entity_type' => 'AffiliatePayout',
                'entity_id' => $id,
                'new_value' => ['reason' => $reason],
            ]);
            FlashHelper::success(T::t('Payout marked as failed.'));
        } else {
            FlashHelper::error(T::t('Failed to update payout status.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Finds the AffiliatePayout model based on its primary key value.
     *
     * @param int $id
     * @return AffiliatePayout
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = AffiliatePayout::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested payout does not exist.'));
    }
}
