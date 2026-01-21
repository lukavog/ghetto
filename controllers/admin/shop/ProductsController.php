<?php

namespace app\controllers\admin\shop;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\Product;
use app\models\ProductCategory;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\ShopHelper;
use app\helpers\SeoHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * ProductsController implements CRUD for Product model.
 */
class ProductsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageProducts')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage products.'));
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
                    'toggle-featured' => ['post'],
                    'toggle-status' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Product models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Product::find()->where(['!=', 'status', Product::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalProducts = Product::find()->where(['!=', 'status', Product::STATUS_DELETED])->count();
        $activeProducts = Product::findActive()->count();
        $lowStockProducts = Product::find()
            ->where(['!=', 'status', Product::STATUS_DELETED])
            ->andWhere(['track_inventory' => 1])
            ->andWhere(['<', 'quantity', 10])
            ->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalProducts' => $totalProducts,
            'activeProducts' => $activeProducts,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }

    /**
     * Displays a single Product model.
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
     * Creates a new Product model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Product();
        $model->status = Product::STATUS_ACTIVE;
        $model->type = Product::TYPE_PHYSICAL;

        $categories = ProductCategory::getCategoryTree();

        if ($model->load(Yii::$app->request->post())) {
            // Handle featured image upload
            $model->featuredImageFile = UploadedFile::getInstance($model, 'featuredImageFile');
            if ($model->featuredImageFile) {
                if (!$model->uploadFeaturedImage()) {
                    $model->featuredImageFile = null;
                } else {
                    $model->featuredImageFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.product.create', [
                    'entity_type' => 'Product',
                    'entity_id' => $model->id,
                    'new_value' => ['name' => $model->name, 'sku' => $model->sku],
                ]);

                FlashHelper::success(T::t('Product created successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'categories' => $categories,
        ]);
    }

    /**
     * Updates an existing Product model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldValues = $model->attributes;
        $categories = ProductCategory::getCategoryTree();

        if ($model->load(Yii::$app->request->post())) {
            // Handle featured image removal
            if (Yii::$app->request->post('remove_featured_image') == '1') {
                $model->removeFeaturedImage();
            }

            // Handle featured image upload
            $model->featuredImageFile = UploadedFile::getInstance($model, 'featuredImageFile');
            if ($model->featuredImageFile) {
                if (!$model->uploadFeaturedImage()) {
                    $model->featuredImageFile = null;
                } else {
                    $model->featuredImageFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.product.update', [
                    'entity_type' => 'Product',
                    'entity_id' => $model->id,
                    'old_value' => $oldValues,
                    'new_value' => $model->attributes,
                ]);

                FlashHelper::success(T::t('Product updated successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'categories' => $categories,
        ]);
    }

    /**
     * Deletes an existing Product model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = Product::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.product.delete', [
            'entity_type' => 'Product',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Product deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle featured status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleFeatured($id)
    {
        $model = $this->findModel($id);
        $model->is_featured = $model->is_featured ? 0 : 1;
        $model->save(false);

        FlashHelper::success(T::t('Product featured status updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle product status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status = ($model->status === Product::STATUS_ACTIVE)
            ? Product::STATUS_DRAFT
            : Product::STATUS_ACTIVE;
        $model->save(false);

        FlashHelper::success(T::t('Product status updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Hide product (set status to deleted).
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionHide($id)
    {
        $model = $this->findModel($id);
        $model->status = Product::STATUS_DELETED;
        $model->save(false);

        FlashHelper::success(T::t('Product hidden.'));
        return $this->redirect(['index']);
    }

    /**
     * Generate SEO fields using AI.
     *
     * @return array
     */
    public function actionGenerateSeo()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Check if auto-generate is enabled
        if (!SeoHelper::isAutoGenerateEnabled()) {
            return [
                'error' => T::t('Auto-generate SEO is not enabled. Enable it in Settings.'),
            ];
        }

        $name = Yii::$app->request->post('name', '');
        $description = Yii::$app->request->post('description', '');
        $categoryId = Yii::$app->request->post('category_id');

        if (empty($name)) {
            return [
                'error' => T::t('Please enter a product name first.'),
            ];
        }

        // Get category name
        $categoryName = null;
        if ($categoryId) {
            $category = ProductCategory::findOne($categoryId);
            $categoryName = $category ? $category->name : null;
        }

        // Generate SEO using product name as title and description as content
        $result = SeoHelper::generateFromContent($name, $description, $categoryName, []);

        return $result;
    }

    /**
     * Finds the Product model based on its primary key value.
     *
     * @param int $id
     * @return Product
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = Product::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', Product::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested product does not exist.'));
        }

        return $model;
    }
}
