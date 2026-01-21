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
use app\models\CrmContact;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\CrmHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ContactsController implements CRUD for CrmContact model.
 */
class ContactsController extends Controller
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
                            if (!RbacHelper::checkAccess('viewContacts')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to view contacts.'));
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
                    'convert' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all CrmContact models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = CrmContact::find()->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $stats = CrmHelper::getContactStats();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'stats' => $stats,
        ]);
    }

    /**
     * Displays a single CrmContact model.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        $activitiesProvider = new ActiveDataProvider([
            'query' => $model->getActivities()->orderBy(['created_at' => SORT_DESC]),
            'pagination' => ['pageSize' => 10],
        ]);

        return $this->render('view', [
            'model' => $model,
            'activitiesProvider' => $activitiesProvider,
        ]);
    }

    /**
     * Creates a new CrmContact model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        if (!RbacHelper::checkAccess('manageContacts')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage contacts.'));
        }

        $model = new CrmContact();
        $model->type = CrmContact::TYPE_LEAD;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.crm-contact.create', [
                'entity_type' => 'CrmContact',
                'entity_id' => $model->id,
                'new_value' => ['email' => $model->email],
            ]);

            FlashHelper::success(T::t('Contact created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $tags = CrmHelper::getTags();

        return $this->render('create', [
            'model' => $model,
            'tags' => $tags,
        ]);
    }

    /**
     * Updates an existing CrmContact model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        if (!RbacHelper::checkAccess('manageContacts')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage contacts.'));
        }

        $model = $this->findModel($id);
        $oldValues = $model->attributes;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.crm-contact.update', [
                'entity_type' => 'CrmContact',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Contact updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $tags = CrmHelper::getTags();

        return $this->render('update', [
            'model' => $model,
            'tags' => $tags,
        ]);
    }

    /**
     * Convert lead to customer.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionConvert($id)
    {
        if (!RbacHelper::checkAccess('manageContacts')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage contacts.'));
        }

        if (CrmHelper::convertToCustomer($id)) {
            ActivityLog::log('admin.crm-contact.convert', [
                'entity_type' => 'CrmContact',
                'entity_id' => $id,
            ]);
            FlashHelper::success(T::t('Contact converted to customer.'));
        } else {
            FlashHelper::error(T::t('Failed to convert contact.'));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Deletes an existing CrmContact model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        if (!RbacHelper::checkAccess('manageContacts')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to manage contacts.'));
        }

        $model = $this->findModel($id);
        $model->delete();

        ActivityLog::log('admin.crm-contact.delete', [
            'entity_type' => 'CrmContact',
            'entity_id' => $id,
            'old_value' => ['email' => $model->email],
        ]);

        FlashHelper::success(T::t('Contact deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the CrmContact model based on its primary key value.
     *
     * @param int $id
     * @return CrmContact
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = CrmContact::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested contact does not exist.'));
    }
}
