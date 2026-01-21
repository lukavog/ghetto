<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\ContentCategory;
use app\models\ContentType;
use app\models\search\ContentCategorySearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ContentCategoriesController implements CRUD for ContentCategory model.
 */
class ContentCategoriesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageContentCategories')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage categories.'));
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
     * Lists all ContentCategory models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ContentCategorySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $contentTypes = ContentType::getDropdownOptions();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'contentTypes' => $contentTypes,
        ]);
    }

    /**
     * Displays a single ContentCategory model.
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
     * Creates a new ContentCategory model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new ContentCategory();

        $contentTypes = ContentType::getDropdownOptions();
        $parents = ContentCategory::getDropdownOptions();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.content-category.create', [
                'entity_type' => 'ContentCategory',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            Yii::$app->session->setFlash('success', T::t('Category created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
            'contentTypes' => $contentTypes,
            'parents' => $parents,
        ]);
    }

    /**
     * Updates an existing ContentCategory model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldData = $model->attributes;

        $contentTypes = ContentType::getDropdownOptions();
        $parents = ContentCategory::getDropdownOptions($model->content_type_id, $model->id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.content-category.update', [
                'entity_type' => 'ContentCategory',
                'entity_id' => $model->id,
                'old_value' => $oldData,
                'new_value' => $model->attributes,
            ]);

            Yii::$app->session->setFlash('success', T::t('Category updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'contentTypes' => $contentTypes,
            'parents' => $parents,
        ]);
    }

    /**
     * Deletes (soft delete) an existing ContentCategory model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        // Check if category has content
        if ($model->getContentCount() > 0) {
            Yii::$app->session->setFlash('error', T::t('Cannot delete category with existing content.'));
            return $this->redirect(['index']);
        }

        $model->softDelete();

        ActivityLog::log('admin.content-category.delete', [
            'entity_type' => 'ContentCategory',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        Yii::$app->session->setFlash('success', T::t('Category deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggles category status.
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

        $model->status = ($model->status == ContentCategory::STATUS_ACTIVE)
            ? ContentCategory::STATUS_INACTIVE
            : ContentCategory::STATUS_ACTIVE;
        $model->save(false);

        ActivityLog::log('admin.content-category.toggle-status', [
            'entity_type' => 'ContentCategory',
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
     * Finds the ContentCategory model based on its primary key value.
     *
     * @param int $id
     * @return ContentCategory
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ContentCategory::findOne(['id' => $id, 'deleted_at' => null])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested category does not exist.'));
    }
}
