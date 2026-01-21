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
use app\models\PaymentTransaction;
use app\models\PaymentProvider;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\PaymentHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * PaymentsController implements CRUD for PaymentTransaction model.
 */
class PaymentsController extends Controller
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
                            if (!RbacHelper::checkAccess('viewPayments')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to view payments.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'refund' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all PaymentTransaction models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = PaymentTransaction::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $stats = PaymentHelper::getStats(null, 'month');

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'stats' => $stats,
        ]);
    }

    /**
     * Displays a single PaymentTransaction model.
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
     * Process refund for a transaction.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionRefund($id)
    {
        if (!RbacHelper::checkAccess('processRefunds')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to process refunds.'));
        }

        $model = $this->findModel($id);
        $amount = Yii::$app->request->post('amount');
        $reason = Yii::$app->request->post('reason', 'Admin refund');

        if ($model->status !== PaymentTransaction::STATUS_COMPLETED) {
            FlashHelper::error(T::t('Only completed transactions can be refunded.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        $result = PaymentHelper::refund($id, $amount, $reason);

        if ($result) {
            ActivityLog::log('admin.payment.refund', [
                'entity_type' => 'PaymentTransaction',
                'entity_id' => $model->id,
                'new_value' => ['amount' => $amount, 'reason' => $reason],
            ]);
            FlashHelper::success(T::t('Refund processed successfully.'));
        } else {
            FlashHelper::error(T::t('Failed to process refund.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Manage payment providers.
     *
     * @return string
     */
    public function actionProviders()
    {
        if (!RbacHelper::checkAccess('managePaymentProviders')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage payment providers.'));
        }

        $dataProvider = new ActiveDataProvider([
            'query' => PaymentProvider::find(),
        ]);

        return $this->render('providers', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Finds the PaymentTransaction model based on its primary key value.
     *
     * @param int $id
     * @return PaymentTransaction
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = PaymentTransaction::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested transaction does not exist.'));
    }
}
