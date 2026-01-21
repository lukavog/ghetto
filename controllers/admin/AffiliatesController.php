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
use app\models\Affiliate;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\AffiliateHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * AffiliatesController implements CRUD for Affiliate model.
 */
class AffiliatesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageAffiliates')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage affiliates.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'approve' => ['post'],
                    'suspend' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Affiliate models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Affiliate::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $stats = AffiliateHelper::getProgramStats();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'stats' => $stats,
        ]);
    }

    /**
     * Displays a single Affiliate model.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $affiliateStats = AffiliateHelper::getAffiliateStats($id);

        $commissionsProvider = new ActiveDataProvider([
            'query' => $model->getCommissions()->orderBy(['created_at' => SORT_DESC]),
            'pagination' => ['pageSize' => 10],
        ]);

        return $this->render('view', [
            'model' => $model,
            'stats' => $affiliateStats,
            'commissionsProvider' => $commissionsProvider,
        ]);
    }

    /**
     * Approve affiliate.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionApprove($id)
    {
        if (!RbacHelper::checkAccess('approveAffiliates')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to approve affiliates.'));
        }

        if (AffiliateHelper::approve($id, Yii::$app->user->id)) {
            ActivityLog::log('admin.affiliate.approve', [
                'entity_type' => 'Affiliate',
                'entity_id' => $id,
            ]);
            FlashHelper::success(T::t('Affiliate approved.'));
        } else {
            FlashHelper::error(T::t('Failed to approve affiliate.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Suspend affiliate.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionSuspend($id)
    {
        if (AffiliateHelper::suspend($id)) {
            ActivityLog::log('admin.affiliate.suspend', [
                'entity_type' => 'Affiliate',
                'entity_id' => $id,
            ]);
            FlashHelper::success(T::t('Affiliate suspended.'));
        } else {
            FlashHelper::error(T::t('Failed to suspend affiliate.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Finds the Affiliate model based on its primary key value.
     *
     * @param int $id
     * @return Affiliate
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Affiliate::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested affiliate does not exist.'));
    }
}
