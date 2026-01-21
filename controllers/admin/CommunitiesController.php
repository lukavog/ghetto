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
use app\models\Community;
use app\models\Organization;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * CommunitiesController implements CRUD for Community model.
 */
class CommunitiesController extends Controller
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
                            if (!RbacHelper::checkAccess('manageCommunities')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage communities.'));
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
     * Lists all Community models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Community::find()->where(['!=', 'status', Community::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $totalCommunities = Community::find()->where(['!=', 'status', Community::STATUS_DELETED])->count();
        $activeCommunities = Community::find()->where(['status' => Community::STATUS_ACTIVE])->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalCommunities' => $totalCommunities,
            'activeCommunities' => $activeCommunities,
        ]);
    }

    /**
     * Displays a single Community model.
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
     * Creates a new Community model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Community();
        $model->status = Community::STATUS_ACTIVE;
        $model->type = Community::TYPE_PUBLIC;

        if ($model->load(Yii::$app->request->post())) {
            // Handle cover image upload
            $model->featuredImageFile = UploadedFile::getInstance($model, 'featuredImageFile');
            if ($model->featuredImageFile) {
                if (!$model->uploadFeaturedImage()) {
                    $model->featuredImageFile = null;
                } else {
                    $model->featuredImageFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.community.create', [
                    'entity_type' => 'Community',
                    'entity_id' => $model->id,
                    'new_value' => ['name' => $model->name],
                ]);

                FlashHelper::success(T::t('Community created successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'organizations' => $this->getOrganizationsList(),
        ]);
    }

    /**
     * Updates an existing Community model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldValues = $model->attributes;

        if ($model->load(Yii::$app->request->post())) {
            // Handle cover image removal
            if (Yii::$app->request->post('remove_featured_image') == '1') {
                $model->removeFeaturedImage();
            }

            // Handle cover image upload
            $model->featuredImageFile = UploadedFile::getInstance($model, 'featuredImageFile');
            if ($model->featuredImageFile) {
                if (!$model->uploadFeaturedImage()) {
                    $model->featuredImageFile = null;
                } else {
                    $model->featuredImageFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.community.update', [
                    'entity_type' => 'Community',
                    'entity_id' => $model->id,
                    'old_value' => $oldValues,
                    'new_value' => $model->attributes,
                ]);

                FlashHelper::success(T::t('Community updated successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'organizations' => $this->getOrganizationsList(),
        ]);
    }

    /**
     * Deletes an existing Community model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = Community::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.community.delete', [
            'entity_type' => 'Community',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Community deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle community status.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status = ($model->status === Community::STATUS_ACTIVE)
            ? Community::STATUS_INACTIVE
            : Community::STATUS_ACTIVE;
        $model->save(false);

        FlashHelper::success(T::t('Community status updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the Community model based on its primary key value.
     *
     * @param int $id
     * @return Community
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = Community::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', Community::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested community does not exist.'));
        }

        return $model;
    }

    /**
     * Get organizations list for dropdown.
     *
     * @return array
     */
    protected function getOrganizationsList(): array
    {
        $organizations = Organization::find()
            ->where(['status' => Organization::STATUS_ACTIVE])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        $list = ['' => T::t('-- Select Organization --')];
        foreach ($organizations as $org) {
            $list[$org->id] = $org->name;
        }

        return $list;
    }
}
