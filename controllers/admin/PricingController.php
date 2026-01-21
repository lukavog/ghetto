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
use app\models\PricingPlan;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * PricingController implements CRUD for PricingPlan model.
 */
class PricingController extends Controller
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
                            if (!RbacHelper::checkAccess('manageContent')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage pricing.'));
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
                    'toggle-featured' => ['post'],
                    'toggle-popular' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all PricingPlan models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = PricingPlan::find()->where(['!=', 'status', PricingPlan::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['sort_order' => SORT_ASC, 'id' => SORT_ASC],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalPlans = PricingPlan::find()->where(['!=', 'status', PricingPlan::STATUS_DELETED])->count();
        $activePlans = PricingPlan::findActive()->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalPlans' => $totalPlans,
            'activePlans' => $activePlans,
        ]);
    }

    /**
     * Displays a single PricingPlan model.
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
     * Creates a new PricingPlan model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new PricingPlan();
        $model->status = PricingPlan::STATUS_ACTIVE;
        $model->sort_order = 0;
        $model->currency = 'EUR';
        $model->billing_period = PricingPlan::PERIOD_MONTH;

        if ($this->loadAndSave($model)) {
            ActivityLog::log('admin.pricing.create', [
                'entity_type' => 'PricingPlan',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            FlashHelper::success(T::t('Pricing plan created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing PricingPlan model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldValues = $model->attributes;

        if ($this->loadAndSave($model)) {
            ActivityLog::log('admin.pricing.update', [
                'entity_type' => 'PricingPlan',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Pricing plan updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Load and save model with features handling
     *
     * @param PricingPlan $model
     * @return bool
     */
    protected function loadAndSave($model)
    {
        $request = Yii::$app->request;

        if ($model->load($request->post())) {
            // Handle features array
            $features = $request->post('features_list', '');
            if (!empty($features)) {
                $featuresArray = array_filter(array_map('trim', explode("\n", $features)));
                $model->setFeaturesArray($featuresArray);
            } else {
                $model->features = '[]';
            }

            return $model->save();
        }

        return false;
    }

    /**
     * Deletes (soft delete) an existing PricingPlan model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = PricingPlan::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.pricing.delete', [
            'entity_type' => 'PricingPlan',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Pricing plan deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle featured status
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleFeatured($id)
    {
        $model = $this->findModel($id);
        $model->is_featured = $model->is_featured ? 0 : 1;
        $model->save(false);

        FlashHelper::success(T::t('Pricing plan updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle popular status
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionTogglePopular($id)
    {
        $model = $this->findModel($id);
        $model->is_popular = $model->is_popular ? 0 : 1;
        $model->save(false);

        FlashHelper::success(T::t('Pricing plan updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the PricingPlan model based on its primary key value.
     *
     * @param int $id
     * @return PricingPlan
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = PricingPlan::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', PricingPlan::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested pricing plan does not exist.'));
        }

        return $model;
    }
}
