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
use app\models\Organization;
use app\models\OrganizationMember;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * OrganizationsController implements CRUD for Organization model.
 */
class OrganizationsController extends Controller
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
                            if (!RbacHelper::checkAccess('manageOrganizations')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage organizations.'));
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
     * Lists all Organization models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Organization::find();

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
        $totalOrganizations = Organization::find()->count();
        $activeOrganizations = Organization::findActive()->count();
        $trialOrganizations = Organization::find()->where(['subscription_status' => Organization::SUBSCRIPTION_TRIALING])->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalOrganizations' => $totalOrganizations,
            'activeOrganizations' => $activeOrganizations,
            'trialOrganizations' => $trialOrganizations,
        ]);
    }

    /**
     * Displays a single Organization model.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        $membersProvider = new ActiveDataProvider([
            'query' => OrganizationMember::find()->where(['organization_id' => $id]),
            'pagination' => ['pageSize' => 10],
        ]);

        return $this->render('view', [
            'model' => $model,
            'membersProvider' => $membersProvider,
        ]);
    }

    /**
     * Creates a new Organization model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Organization();
        $model->status = Organization::STATUS_ACTIVE;

        if ($model->load(Yii::$app->request->post())) {
            // Handle logo upload
            $model->logoFile = UploadedFile::getInstance($model, 'logoFile');
            if ($model->logoFile) {
                if (!$model->uploadLogo()) {
                    $model->logoFile = null;
                } else {
                    $model->logoFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.organization.create', [
                    'entity_type' => 'Organization',
                    'entity_id' => $model->id,
                    'new_value' => ['name' => $model->name, 'slug' => $model->slug],
                ]);

                FlashHelper::success(T::t('Organization created successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Organization model.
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
            // Handle logo removal
            if (Yii::$app->request->post('remove_logo') == '1') {
                $model->removeLogo();
            }

            // Handle logo upload
            $model->logoFile = UploadedFile::getInstance($model, 'logoFile');
            if ($model->logoFile) {
                if (!$model->uploadLogo()) {
                    $model->logoFile = null;
                } else {
                    $model->logoFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.organization.update', [
                    'entity_type' => 'Organization',
                    'entity_id' => $model->id,
                    'old_value' => $oldValues,
                    'new_value' => $model->attributes,
                ]);

                FlashHelper::success(T::t('Organization updated successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Organization model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = Organization::STATUS_DELETED;
        $model->save(false);

        ActivityLog::log('admin.organization.delete', [
            'entity_type' => 'Organization',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Organization deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggle organization status
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status = ($model->status === Organization::STATUS_ACTIVE)
            ? Organization::STATUS_SUSPENDED
            : Organization::STATUS_ACTIVE;
        $model->save(false);

        FlashHelper::success(T::t('Organization status updated.'));
        return $this->redirect(['index']);
    }

    /**
     * Finds the Organization model based on its primary key value.
     *
     * @param int $id
     * @return Organization
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Organization::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested organization does not exist.'));
    }
}
