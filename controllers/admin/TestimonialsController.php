<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;
use app\models\Testimonial;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * TestimonialsController implements CRUD for Testimonial model.
 */
class TestimonialsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageContent')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage testimonials.'));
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
                ],
            ],
        ];
    }

    /**
     * Lists all Testimonial models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Testimonial::find()->where(['!=', 'status', Testimonial::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['sort_order' => SORT_ASC, 'id' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        // Statistics
        $totalTestimonials = Testimonial::find()->where(['!=', 'status', Testimonial::STATUS_DELETED])->count();
        $activeTestimonials = Testimonial::findActive()->count();
        $featuredTestimonials = Testimonial::findFeatured()->count();
        $avgRating = Testimonial::findActive()->andWhere(['not', ['rating' => null]])->average('rating');

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalTestimonials' => $totalTestimonials,
            'activeTestimonials' => $activeTestimonials,
            'featuredTestimonials' => $featuredTestimonials,
            'avgRating' => $avgRating ? round($avgRating, 1) : null,
        ]);
    }

    /**
     * Displays a single Testimonial model.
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
     * Creates a new Testimonial model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Testimonial();
        $model->status = Testimonial::STATUS_ACTIVE;
        $model->sort_order = 0;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.testimonial.create', [
                'entity_type' => 'Testimonial',
                'entity_id' => $model->id,
                'new_value' => ['author_name' => $model->author_name],
            ]);

            FlashHelper::success(T::t('Testimonial created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Testimonial model.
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
            ActivityLog::log('admin.testimonial.update', [
                'entity_type' => 'Testimonial',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Testimonial updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes (soft delete) an existing Testimonial model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = Testimonial::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.testimonial.delete', [
            'entity_type' => 'Testimonial',
            'entity_id' => $model->id,
            'old_value' => ['author_name' => $model->author_name],
        ]);

        FlashHelper::success(T::t('Testimonial deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle featured status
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

        $status = $model->is_featured ? T::t('featured') : T::t('unfeatured');
        FlashHelper::success(strtr(T::t('Testimonial marked as {status}.'), ['{status}' => $status]));

        return $this->redirect(['index']);
    }

    /**
     * Finds the Testimonial model based on its primary key value.
     *
     * @param int $id
     * @return Testimonial
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = Testimonial::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', Testimonial::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested testimonial does not exist.'));
        }

        return $model;
    }
}
