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
use app\models\CrmContactTag;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * TagsController implements CRUD for CrmContactTag model.
 */
class TagsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageCrmTags')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage tags.'));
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
                ],
            ],
        ];
    }

    /**
     * Lists all CrmContactTag models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => CrmContactTag::find()->orderBy(['name' => SORT_ASC]),
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new CrmContactTag model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new CrmContactTag();
        $model->color = '#6c757d';

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.crm-tag.create', [
                'entity_type' => 'CrmContactTag',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            FlashHelper::success(T::t('Tag created successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing CrmContactTag model.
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
            ActivityLog::log('admin.crm-tag.update', [
                'entity_type' => 'CrmContactTag',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Tag updated successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing CrmContactTag model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();

        ActivityLog::log('admin.crm-tag.delete', [
            'entity_type' => 'CrmContactTag',
            'entity_id' => $id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Tag deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the CrmContactTag model based on its primary key value.
     *
     * @param int $id
     * @return CrmContactTag
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = CrmContactTag::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested tag does not exist.'));
    }
}
