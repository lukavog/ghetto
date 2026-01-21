<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\Variable;
use app\models\search\VariableSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\VariableHelper;
use app\helpers\T;

/**
 * VariablesController - Admin CRUD for variable definitions
 */
class VariablesController extends Controller
{
    /**
     * @var string
     */
    public $layout = 'admin';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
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
                            if (!RbacHelper::checkAccess('manageVariables')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage variables.'));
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
     * Lists all Variable models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new VariableSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'entityTypes' => Variable::getEntityTypeOptions(),
            'dataTypes' => Variable::getDataTypeOptions(),
            'groups' => Variable::getGroupOptions(),
            'statuses' => Variable::getStatusOptions(),
        ]);
    }

    /**
     * Displays a single Variable model.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        // Get value count for this variable
        $valueCount = $model->getValues()->count();

        return $this->render('view', [
            'model' => $model,
            'valueCount' => $valueCount,
        ]);
    }

    /**
     * Creates a new Variable model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Variable();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.variable.create', [
                'entity_type' => 'Variable',
                'entity_id' => $model->id,
                'new_value' => [
                    'key' => $model->variable_key,
                    'entity_type' => $model->entity_type,
                    'data_type' => $model->data_type,
                    'name' => $model->name,
                ],
            ]);

            VariableHelper::invalidateDefinitions($model->entity_type);
            Yii::$app->session->setFlash('success', T::t('Variable created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
            'entityTypes' => Variable::getEntityTypeOptions(),
            'dataTypes' => Variable::getDataTypeOptions(),
            'groups' => Variable::getGroupOptions(),
        ]);
    }

    /**
     * Updates an existing Variable model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldData = $model->attributes;
        $oldEntityType = $model->entity_type;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.variable.update', [
                'entity_type' => 'Variable',
                'entity_id' => $model->id,
                'old_value' => [
                    'key' => $oldData['variable_key'],
                    'name' => $oldData['name'],
                    'entity_type' => $oldData['entity_type'],
                ],
                'new_value' => [
                    'key' => $model->variable_key,
                    'name' => $model->name,
                    'entity_type' => $model->entity_type,
                ],
            ]);

            // Invalidate cache for both old and new entity types
            VariableHelper::invalidateDefinitions($model->entity_type);
            if ($oldEntityType !== $model->entity_type) {
                VariableHelper::invalidateDefinitions($oldEntityType);
            }

            Yii::$app->session->setFlash('success', T::t('Variable updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'entityTypes' => Variable::getEntityTypeOptions(),
            'dataTypes' => Variable::getDataTypeOptions(),
            'groups' => Variable::getGroupOptions(),
        ]);
    }

    /**
     * Deletes (soft delete) a Variable model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        if ($model->is_system) {
            Yii::$app->session->setFlash('error', T::t('System variables cannot be deleted.'));
            return $this->redirect(['index']);
        }

        if ($model->softDelete()) {
            ActivityLog::log('admin.variable.delete', [
                'entity_type' => 'Variable',
                'entity_id' => $model->id,
                'old_value' => [
                    'key' => $model->variable_key,
                    'entity_type' => $model->entity_type,
                    'name' => $model->name,
                ],
            ]);

            VariableHelper::invalidateDefinitions($model->entity_type);
            Yii::$app->session->setFlash('success', T::t('Variable deleted successfully.'));
        } else {
            Yii::$app->session->setFlash('error', T::t('Failed to delete variable.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * Toggle variable status (active/disabled).
     *
     * @param int $id
     * @return array
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionToggleStatus($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);
        $oldStatus = $model->status;
        $model->status = $model->status == Variable::STATUS_ACTIVE
            ? Variable::STATUS_DISABLED
            : Variable::STATUS_ACTIVE;

        if ($model->save(false)) {
            ActivityLog::log('admin.variable.toggle-status', [
                'entity_type' => 'Variable',
                'entity_id' => $model->id,
                'old_value' => ['status' => $oldStatus],
                'new_value' => ['status' => $model->status],
            ]);

            VariableHelper::invalidateDefinitions($model->entity_type);

            return [
                'success' => true,
                'message' => T::t('Status updated.'),
                'newStatus' => $model->status,
                'newStatusLabel' => $model->getStatusLabel(),
            ];
        }

        return [
            'success' => false,
            'message' => T::t('Failed to update status.'),
        ];
    }

    /**
     * Finds the Variable model based on its primary key value.
     *
     * @param int $id
     * @return Variable the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Variable::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested variable does not exist.'));
    }
}
