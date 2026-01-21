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
use app\models\ProductCategory;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * CategoriesController implements CRUD for ProductCategory model.
 */
class CategoriesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageProductCategories')) {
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
                ],
            ],
        ];
    }

    /**
     * Lists all ProductCategory models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = ProductCategory::find()->where(['status' => ProductCategory::STATUS_ACTIVE]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['sort_order' => SORT_ASC, 'id' => SORT_ASC],
            ],
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new ProductCategory model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new ProductCategory();
        $model->status = ProductCategory::STATUS_ACTIVE;

        $parentCategories = ProductCategory::getParentOptions();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.product-category.create', [
                'entity_type' => 'ProductCategory',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            FlashHelper::success(T::t('Category created successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Updates an existing ProductCategory model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldValues = $model->attributes;
        $parentCategories = ProductCategory::getParentOptions($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.product-category.update', [
                'entity_type' => 'ProductCategory',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Category updated successfully.'));
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Deletes an existing ProductCategory model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = ProductCategory::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.product-category.delete', [
            'entity_type' => 'ProductCategory',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Category deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the ProductCategory model based on its primary key value.
     *
     * @param int $id
     * @return ProductCategory
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = ProductCategory::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested category does not exist.'));
    }
}
