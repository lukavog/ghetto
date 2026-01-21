<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\ContentTag;
use app\models\search\ContentTagSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ContentTagsController implements CRUD for ContentTag model.
 */
class ContentTagsController extends Controller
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
                    'cleanup' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all ContentTag models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ContentTagSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Statistics
        $totalTags = ContentTag::find()->count();
        $unusedTags = ContentTag::find()->where(['usage_count' => 0])->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalTags' => $totalTags,
            'unusedTags' => $unusedTags,
        ]);
    }

    /**
     * Displays a single ContentTag model.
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
     * Creates a new ContentTag model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new ContentTag();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.content-tag.create', [
                'entity_type' => 'ContentTag',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            Yii::$app->session->setFlash('success', T::t('Tag created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing ContentTag model.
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
            ActivityLog::log('admin.content-tag.update', [
                'entity_type' => 'ContentTag',
                'entity_id' => $model->id,
                'old_value' => $oldData,
                'new_value' => $model->attributes,
            ]);

            Yii::$app->session->setFlash('success', T::t('Tag updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing ContentTag model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        ActivityLog::log('admin.content-tag.delete', [
            'entity_type' => 'ContentTag',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        $model->delete();

        Yii::$app->session->setFlash('success', T::t('Tag deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Cleanup unused tags.
     *
     * @return Response
     */
    public function actionCleanup()
    {
        $count = ContentTag::deleteUnused();

        ActivityLog::log('admin.content-tag.cleanup', [
            'new_value' => ['deleted_count' => $count],
        ]);

        Yii::$app->session->setFlash('success', strtr(T::t('{count} unused tags deleted.'), ['{count}' => $count]));
        return $this->redirect(['index']);
    }

    /**
     * Recalculate all usage counts.
     *
     * @return Response
     */
    public function actionRecalculate()
    {
        ContentTag::updateAllUsageCounts();

        Yii::$app->session->setFlash('success', T::t('Tag usage counts recalculated.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the ContentTag model based on its primary key value.
     *
     * @param int $id
     * @return ContentTag
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ContentTag::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested tag does not exist.'));
    }
}
