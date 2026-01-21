<?php

namespace app\controllers\admin\booking;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\BookingService;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ServicesController implements CRUD for BookingService model.
 */
class ServicesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageBookingServices')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage booking services.'));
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
     * Lists all BookingService models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = BookingService::find()->where(['!=', 'status', BookingService::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['sort_order' => SORT_ASC, 'id' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new BookingService model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new BookingService();
        $model->status = BookingService::STATUS_ACTIVE;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.booking-service.create', [
                'entity_type' => 'BookingService',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            FlashHelper::success(T::t('Booking service created successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing BookingService model.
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
            ActivityLog::log('admin.booking-service.update', [
                'entity_type' => 'BookingService',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Booking service updated successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing BookingService model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = BookingService::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.booking-service.delete', [
            'entity_type' => 'BookingService',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Booking service deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle service status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status = ($model->status === BookingService::STATUS_ACTIVE)
            ? BookingService::STATUS_INACTIVE
            : BookingService::STATUS_ACTIVE;
        $model->save(false);

        FlashHelper::success(T::t('Service status updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the BookingService model based on its primary key value.
     *
     * @param int $id
     * @return BookingService
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = BookingService::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', BookingService::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested booking service does not exist.'));
        }

        return $model;
    }
}
