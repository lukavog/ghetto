<?php

namespace app\controllers\admin\crm;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\CrmDeal;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\CrmHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * DealsController implements CRUD for CrmDeal model.
 */
class DealsController extends Controller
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
            // Feature access check - blocks if CRM feature is disabled
            'featureAccess' => [
                'class' => FeatureAccessBehavior::class,
                // Auto-detects 'crm' from route, or specify explicitly:
                // 'feature' => 'crm',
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
                            if (!RbacHelper::checkAccess('manageDeals')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage deals.'));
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
                    'update-stage' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all CrmDeal models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = CrmDeal::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $pipelineSummary = CrmHelper::getPipelineSummary();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'pipelineSummary' => $pipelineSummary,
        ]);
    }

    /**
     * Displays a single CrmDeal model.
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
     * Creates a new CrmDeal model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new CrmDeal();
        $model->stage = CrmDeal::STAGE_LEAD;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.crm-deal.create', [
                'entity_type' => 'CrmDeal',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            FlashHelper::success(T::t('Deal created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing CrmDeal model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldValues = $model->attributes;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.crm-deal.update', [
                'entity_type' => 'CrmDeal',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Deal updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Update deal stage.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionUpdateStage($id)
    {
        $model = $this->findModel($id);
        $newStage = Yii::$app->request->post('stage');

        if ($newStage && CrmHelper::updateDealStage($id, $newStage)) {
            FlashHelper::success(T::t('Deal stage updated.'));
        } else {
            FlashHelper::error(T::t('Failed to update deal stage.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Deletes an existing CrmDeal model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();

        ActivityLog::log('admin.crm-deal.delete', [
            'entity_type' => 'CrmDeal',
            'entity_id' => $id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Deal deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the CrmDeal model based on its primary key value.
     *
     * @param int $id
     * @return CrmDeal
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = CrmDeal::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested deal does not exist.'));
    }
}
