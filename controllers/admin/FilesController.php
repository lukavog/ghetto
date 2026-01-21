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
use app\models\File;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\FileHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * FilesController implements CRUD for File model.
 */
class FilesController extends Controller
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
                            if (!RbacHelper::checkAccess('viewAdminPanel')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to access the admin panel.'));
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
     * Lists all File models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = File::active()->orderBy(['created_at' => SORT_DESC]);

        // Filters
        $type = Yii::$app->request->get('type');
        if ($type) {
            $query->andWhere(['type' => $type]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);

        // Get counts per type
        $typeCounts = File::active()
            ->select(['type', 'COUNT(*) as count'])
            ->groupBy('type')
            ->asArray()
            ->all();
        $typeCounts = array_column($typeCounts, 'count', 'type');
        $totalCount = File::active()->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'typeFilter' => $type,
            'typeCounts' => $typeCounts,
            'totalCount' => $totalCount,
        ]);
    }

    /**
     * Displays a single File model.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Upload new file.
     *
     * @return string|Response
     */
    public function actionUpload()
    {
        if (Yii::$app->request->isPost) {
            $uploadedFile = UploadedFile::getInstanceByName('file');
            $type = Yii::$app->request->post('type', File::TYPE_DOCUMENT);

            if ($uploadedFile) {
                $file = FileHelper::upload($uploadedFile, $type);

                if ($file) {
                    ActivityLog::log('admin.file.upload', [
                        'entity_type' => 'File',
                        'entity_id' => $file->id,
                        'new_value' => ['filename' => $file->original_name, 'type' => $type],
                    ]);

                    Yii::$app->session->setFlash('success', T::t('File uploaded successfully.'));
                    return $this->redirect(['view', 'id' => $file->id]);
                } else {
                    Yii::$app->session->setFlash('error', T::t('Failed to upload file.'));
                }
            }
        }

        return $this->render('upload');
    }

    /**
     * Deletes an existing File model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $filename = $model->original_name;

        if ($model->deleteWithFile()) {
            ActivityLog::log('admin.file.delete', [
                'entity_type' => 'File',
                'entity_id' => $id,
                'old_value' => ['filename' => $filename],
            ]);

            Yii::$app->session->setFlash('success', T::t('File deleted successfully.'));
        } else {
            Yii::$app->session->setFlash('error', T::t('Failed to delete file.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the File model based on its primary key value.
     *
     * @param int $id
     * @return File
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = File::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested file does not exist.'));
    }
}
