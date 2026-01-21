<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\ContentType;
use app\models\search\ContentTypeSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ContentTypesController implements CRUD for ContentType model.
 * Only superadmin can manage content types.
 */
class ContentTypesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageContentTypes')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage content types.'));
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
     * Lists all ContentType models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ContentTypeSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single ContentType model.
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
     * Creates a new ContentType model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new ContentType();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.content-type.create', [
                'entity_type' => 'ContentType',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name, 'label' => $model->label],
            ]);

            Yii::$app->session->setFlash('success', T::t('Content type created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing ContentType model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldData = $model->attributes;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.content-type.update', [
                'entity_type' => 'ContentType',
                'entity_id' => $model->id,
                'old_value' => $oldData,
                'new_value' => $model->attributes,
            ]);

            Yii::$app->session->setFlash('success', T::t('Content type updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing ContentType model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        // Check if type has content
        if ($model->getContentCount() > 0) {
            Yii::$app->session->setFlash('error', T::t('Cannot delete content type with existing content.'));
            return $this->redirect(['index']);
        }

        $model->status = ContentType::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.content-type.delete', [
            'entity_type' => 'ContentType',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        Yii::$app->session->setFlash('success', T::t('Content type deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggles content type status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);
        $oldStatus = $model->status;

        $model->status = ($model->status == ContentType::STATUS_ACTIVE)
            ? ContentType::STATUS_INACTIVE
            : ContentType::STATUS_ACTIVE;
        $model->save(false);

        ActivityLog::log('admin.content-type.toggle-status', [
            'entity_type' => 'ContentType',
            'entity_id' => $model->id,
            'old_value' => ['status' => $oldStatus],
            'new_value' => ['status' => $model->status],
        ]);

        return [
            'success' => true,
            'message' => T::t('Status updated.'),
            'newStatus' => $model->status,
            'newStatusLabel' => $model->getStatusLabel(),
        ];
    }

    /**
     * Finds the ContentType model based on its primary key value.
     *
     * @param int $id
     * @return ContentType
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ContentType::findOne(['id' => $id])) !== null && $model->status !== ContentType::STATUS_DELETED) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested content type does not exist.'));
    }
}
