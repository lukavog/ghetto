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
use app\models\ShopOrder;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\ShopHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * OrdersController implements CRUD for ShopOrder model.
 */
class OrdersController extends Controller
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
                            if (!RbacHelper::checkAccess('viewOrders')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to view orders.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'update-status' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all ShopOrder models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = ShopOrder::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalOrders = ShopOrder::find()->count();
        $pendingOrders = ShopOrder::find()->where(['status' => ShopOrder::STATUS_PENDING])->count();
        $processingOrders = ShopOrder::find()->where(['status' => ShopOrder::STATUS_PROCESSING])->count();
        $totalRevenue = ShopOrder::find()
            ->where(['in', 'status', [ShopOrder::STATUS_COMPLETED, ShopOrder::STATUS_SHIPPED, ShopOrder::STATUS_DELIVERED]])
            ->sum('total') ?: 0;

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalOrders' => $totalOrders,
            'pendingOrders' => $pendingOrders,
            'processingOrders' => $processingOrders,
            'totalRevenue' => $totalRevenue,
        ]);
    }

    /**
     * Displays a single ShopOrder model.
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
     * Update order status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionUpdateStatus($id)
    {
        if (!RbacHelper::checkAccess('updateOrderStatus')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to update order status.'));
        }

        $model = $this->findModel($id);
        $oldStatus = $model->status;
        $newStatus = Yii::$app->request->post('status');

        if ($newStatus && in_array($newStatus, array_keys(ShopOrder::getStatusLabels()))) {
            $model->status = $newStatus;
            if ($model->save(false)) {
                ActivityLog::log('admin.order.update-status', [
                    'entity_type' => 'ShopOrder',
                    'entity_id' => $model->id,
                    'old_value' => ['status' => $oldStatus],
                    'new_value' => ['status' => $newStatus],
                ]);

                FlashHelper::success(T::t('Order status updated.'));
            }
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Finds the ShopOrder model based on its primary key value.
     *
     * @param int $id
     * @return ShopOrder
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ShopOrder::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested order does not exist.'));
    }
}
