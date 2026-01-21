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
use app\models\Invoice;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\InvoiceHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * InvoicesController implements CRUD for Invoice model.
 */
class InvoicesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageInvoices')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage invoices.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'send' => ['post'],
                    'void' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Invoice models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Invoice::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalInvoices = Invoice::find()->count();
        $unpaidInvoices = Invoice::find()->where(['status' => Invoice::STATUS_SENT])->count();
        $overdueInvoices = Invoice::find()
            ->where(['status' => Invoice::STATUS_SENT])
            ->andWhere(['<', 'due_date', time()])
            ->count();
        $totalRevenue = Invoice::find()
            ->where(['status' => Invoice::STATUS_PAID])
            ->sum('total') ?: 0;

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalInvoices' => $totalInvoices,
            'unpaidInvoices' => $unpaidInvoices,
            'overdueInvoices' => $overdueInvoices,
            'totalRevenue' => $totalRevenue,
        ]);
    }

    /**
     * Displays a single Invoice model.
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
     * Creates a new Invoice model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Invoice();
        $model->status = Invoice::STATUS_DRAFT;
        $model->currency = InvoiceHelper::getConfig('defaultCurrency', 'EUR');

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.invoice.create', [
                'entity_type' => 'Invoice',
                'entity_id' => $model->id,
                'new_value' => ['invoice_number' => $model->invoice_number],
            ]);

            FlashHelper::success(T::t('Invoice created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Invoice model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->status !== Invoice::STATUS_DRAFT) {
            FlashHelper::error(T::t('Only draft invoices can be edited.'));
            return $this->redirect(['view', 'id' => $id]);
        }

        $oldValues = $model->attributes;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.invoice.update', [
                'entity_type' => 'Invoice',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Invoice updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Send invoice to customer.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionSend($id)
    {
        $model = $this->findModel($id);

        if (InvoiceHelper::send($id)) {
            ActivityLog::log('admin.invoice.send', [
                'entity_type' => 'Invoice',
                'entity_id' => $model->id,
            ]);
            FlashHelper::success(T::t('Invoice sent successfully.'));
        } else {
            FlashHelper::error(T::t('Failed to send invoice.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Void an invoice.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionVoid($id)
    {
        $model = $this->findModel($id);

        if (InvoiceHelper::cancel($id)) {
            ActivityLog::log('admin.invoice.void', [
                'entity_type' => 'Invoice',
                'entity_id' => $model->id,
            ]);
            FlashHelper::success(T::t('Invoice voided.'));
        } else {
            FlashHelper::error(T::t('Failed to void invoice.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Finds the Invoice model based on its primary key value.
     *
     * @param int $id
     * @return Invoice
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Invoice::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested invoice does not exist.'));
    }
}
