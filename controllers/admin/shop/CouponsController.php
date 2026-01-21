<?php

namespace app\controllers\admin\shop;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\ShopCoupon;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * CouponsController implements CRUD for ShopCoupon model.
 */
class CouponsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageCoupons')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage coupons.'));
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
     * Lists all ShopCoupon models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = ShopCoupon::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new ShopCoupon model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new ShopCoupon();
        $model->status = ShopCoupon::STATUS_ACTIVE;
        $model->type = ShopCoupon::TYPE_PERCENTAGE;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.coupon.create', [
                'entity_type' => 'ShopCoupon',
                'entity_id' => $model->id,
                'new_value' => ['code' => $model->code],
            ]);

            FlashHelper::success(T::t('Coupon created successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing ShopCoupon model.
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
            ActivityLog::log('admin.coupon.update', [
                'entity_type' => 'ShopCoupon',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Coupon updated successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing ShopCoupon model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();

        ActivityLog::log('admin.coupon.delete', [
            'entity_type' => 'ShopCoupon',
            'entity_id' => $id,
            'old_value' => ['code' => $model->code],
        ]);

        FlashHelper::success(T::t('Coupon deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle coupon status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status = ($model->status === ShopCoupon::STATUS_ACTIVE)
            ? ShopCoupon::STATUS_INACTIVE
            : ShopCoupon::STATUS_ACTIVE;
        $model->save(false);

        FlashHelper::success(T::t('Coupon status updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the ShopCoupon model based on its primary key value.
     *
     * @param int $id
     * @return ShopCoupon
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ShopCoupon::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested coupon does not exist.'));
    }
}
