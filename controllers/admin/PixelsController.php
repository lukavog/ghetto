<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\Pixel;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\PixelHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * PixelsController implements CRUD for Pixel model.
 */
class PixelsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageSettings')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage pixels.'));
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
                    'toggle-active' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Pixel models.
     */
    public function actionIndex()
    {
        $query = Pixel::find()->where(['!=', 'status', Pixel::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['sort_order' => SORT_ASC, 'id' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalPixels = Pixel::find()->where(['!=', 'status', Pixel::STATUS_DELETED])->count();
        $activePixels = Pixel::findActive()->count();
        $analyticsPixels = Pixel::findActive()->andWhere(['consent_category' => Pixel::CONSENT_ANALYTICS])->count();
        $marketingPixels = Pixel::findActive()->andWhere(['consent_category' => Pixel::CONSENT_MARKETING])->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalPixels' => $totalPixels,
            'activePixels' => $activePixels,
            'analyticsPixels' => $analyticsPixels,
            'marketingPixels' => $marketingPixels,
        ]);
    }

    /**
     * Displays a single Pixel model.
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Pixel model.
     */
    public function actionCreate()
    {
        $model = new Pixel();
        $model->status = Pixel::STATUS_ACTIVE;
        $model->is_active = 1;
        $model->sort_order = 0;
        $model->consent_category = PixelHelper::getConfig('defaultConsentCategory', Pixel::CONSENT_MARKETING);
        $model->environment = PixelHelper::getConfig('defaultEnvironment', Pixel::ENV_PRODUCTION);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            PixelHelper::clearCache();

            ActivityLog::log('admin.pixel.create', [
                'entity_type' => 'Pixel',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name, 'provider' => $model->provider],
            ]);

            FlashHelper::success(T::t('Pixel created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Pixel model.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldValues = $model->attributes;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            PixelHelper::clearCache();

            ActivityLog::log('admin.pixel.update', [
                'entity_type' => 'Pixel',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Pixel updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes (soft delete) an existing Pixel model.
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = Pixel::STATUS_DELETED;
        $model->save(false);

        PixelHelper::clearCache();

        ActivityLog::log('admin.pixel.delete', [
            'entity_type' => 'Pixel',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name, 'provider' => $model->provider],
        ]);

        FlashHelper::success(T::t('Pixel deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle active status
     *
     * @param int $id Pixel ID
     * @param int|null $state Explicit state (1=on, 0=off) or null to toggle
     */
    public function actionToggleActive($id, $state = null)
    {
        $model = $this->findModel($id);

        // If explicit state provided, use it; otherwise toggle
        if ($state !== null) {
            $model->is_active = (int)$state ? 1 : 0;
        } else {
            $model->is_active = $model->is_active ? 0 : 1;
        }

        $model->save(false);

        PixelHelper::clearCache();

        $status = $model->is_active ? T::t('enabled') : T::t('disabled');
        FlashHelper::success(strtr(T::t('Pixel {status}.'), ['{status}' => $status]));

        return $this->redirect(['index']);
    }

    /**
     * Finds the Pixel model based on its primary key value.
     */
    protected function findModel($id)
    {
        $model = Pixel::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', Pixel::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested pixel does not exist.'));
        }

        return $model;
    }
}
