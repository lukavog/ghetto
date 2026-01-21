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
use app\models\Gallery;
use app\models\GalleryItem;
use app\models\File;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\GalleryHelper;
use app\helpers\FlashHelper;
use app\helpers\FileHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * GalleryController implements CRUD for Gallery and GalleryItem models.
 * Only available when gallery.albums.enabled is true.
 */
class GalleryController extends Controller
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
                            if (!GalleryHelper::albumsEnabled()) {
                                throw new ForbiddenHttpException(T::t('Gallery albums feature is not enabled.'));
                            }
                            if (!RbacHelper::checkAccess('manageContent')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage galleries.'));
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
                    'delete-item' => ['post'],
                    'update-order' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Gallery models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $query = Gallery::find()->where(['!=', 'status', Gallery::STATUS_DELETED]);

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
        $totalGalleries = Gallery::find()->where(['!=', 'status', Gallery::STATUS_DELETED])->count();
        $activeGalleries = Gallery::findActive()->count();
        $publicGalleries = Gallery::findPublic()->count();
        $totalItems = GalleryItem::find()->where(['!=', 'status', GalleryItem::STATUS_DELETED])->count();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalGalleries' => $totalGalleries,
            'activeGalleries' => $activeGalleries,
            'publicGalleries' => $publicGalleries,
            'totalItems' => $totalItems,
        ]);
    }

    /**
     * Displays a single Gallery model with its items.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        $itemsDataProvider = new ActiveDataProvider([
            'query' => GalleryItem::find()
                ->where(['gallery_id' => $id])
                ->andWhere(['!=', 'status', GalleryItem::STATUS_DELETED]),
            'sort' => [
                'defaultOrder' => ['sort_order' => SORT_ASC, 'id' => SORT_ASC],
            ],
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        return $this->render('view', [
            'model' => $model,
            'itemsDataProvider' => $itemsDataProvider,
        ]);
    }

    /**
     * Creates a new Gallery model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new Gallery();
        $model->status = Gallery::STATUS_ACTIVE;
        $model->is_public = 1;
        $model->sort_order = 0;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            ActivityLog::log('admin.gallery.create', [
                'entity_type' => 'Gallery',
                'entity_id' => $model->id,
                'new_value' => ['name' => $model->name],
            ]);

            FlashHelper::success(T::t('Gallery created successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Gallery model.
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
            ActivityLog::log('admin.gallery.update', [
                'entity_type' => 'Gallery',
                'entity_id' => $model->id,
                'old_value' => $oldValues,
                'new_value' => $model->attributes,
            ]);

            FlashHelper::success(T::t('Gallery updated successfully.'));
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes (soft delete) an existing Gallery model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = Gallery::STATUS_DELETED;
        $model->save(false);

        // Also soft delete all items
        GalleryItem::updateAll(
            ['status' => GalleryItem::STATUS_DELETED],
            ['gallery_id' => $id]
        );

        ActivityLog::log('admin.gallery.delete', [
            'entity_type' => 'Gallery',
            'entity_id' => $model->id,
            'old_value' => ['name' => $model->name],
        ]);

        FlashHelper::success(T::t('Gallery deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Add item to gallery
     *
     * @param int $id Gallery ID
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionAddItem($id)
    {
        $gallery = $this->findModel($id);
        $model = new GalleryItem();
        $model->gallery_id = $id;
        $model->status = GalleryItem::STATUS_ACTIVE;
        $model->is_public = 1;

        // Get max sort order for new items
        $maxOrder = GalleryItem::find()
            ->where(['gallery_id' => $id])
            ->max('sort_order');
        $model->sort_order = ($maxOrder ?? 0) + 1;

        if ($model->load(Yii::$app->request->post())) {
            $sourceType = Yii::$app->request->post('source_type', 'upload');

            // Handle file upload
            if ($sourceType === 'upload') {
                $uploadedFile = UploadedFile::getInstanceByName('upload_file');
                if ($uploadedFile) {
                    $file = FileHelper::upload($uploadedFile, File::TYPE_IMAGE, null, [
                        'entityType' => 'Gallery',
                        'entityId' => $id,
                    ]);

                    if ($file) {
                        $model->file_id = $file->id;
                        $model->type = GalleryItem::TYPE_IMAGE;
                        // Clear URL fields when uploading
                        $model->url = null;
                        $model->video_provider = null;
                        $model->video_id = null;
                        // Use filename as alt text if not provided
                        if (empty($model->alt_text)) {
                            $model->alt_text = pathinfo($uploadedFile->name, PATHINFO_FILENAME);
                        }
                    } else {
                        FlashHelper::error(T::t('Failed to upload file. Please try again.'));
                        return $this->render('add-item', [
                            'gallery' => $gallery,
                            'model' => $model,
                        ]);
                    }
                }
            } elseif ($sourceType === 'url') {
                // Handle external image URL
                $model->type = GalleryItem::TYPE_IMAGE;
                $model->file_id = null;
                $model->video_provider = null;
                $model->video_id = null;
            } elseif ($sourceType === 'video') {
                // Handle video URL parsing
                $model->file_id = null;
                if (!empty($model->url) && empty($model->video_provider)) {
                    $videoInfo = GalleryHelper::parseVideoUrl($model->url);
                    if ($videoInfo) {
                        $model->type = GalleryItem::TYPE_VIDEO;
                        $model->video_provider = $videoInfo['provider'];
                        $model->video_id = $videoInfo['videoId'];
                        if (empty($model->thumbnail_url)) {
                            $model->thumbnail_url = $videoInfo['thumbnailUrl'];
                        }
                    }
                }
            }

            if ($model->save()) {
                FlashHelper::success(T::t('Item added to gallery.'));
                return $this->redirect(['view', 'id' => $id]);
            }
        }

        return $this->render('add-item', [
            'gallery' => $gallery,
            'model' => $model,
        ]);
    }

    /**
     * Update a gallery item
     *
     * @param int $id Item ID
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdateItem($id)
    {
        $model = $this->findItemModel($id);
        $gallery = $model->gallery;
        $oldFileId = $model->file_id;

        if ($model->load(Yii::$app->request->post())) {
            $sourceType = Yii::$app->request->post('source_type', 'upload');

            // Handle file upload
            if ($sourceType === 'upload') {
                $uploadedFile = UploadedFile::getInstanceByName('upload_file');
                if ($uploadedFile) {
                    $file = FileHelper::upload($uploadedFile, File::TYPE_IMAGE, null, [
                        'entityType' => 'Gallery',
                        'entityId' => $model->gallery_id,
                    ]);

                    if ($file) {
                        $model->file_id = $file->id;
                        $model->type = GalleryItem::TYPE_IMAGE;
                        // Clear URL fields when uploading
                        $model->url = null;
                        $model->video_provider = null;
                        $model->video_id = null;
                        // Use filename as alt text if not provided
                        if (empty($model->alt_text)) {
                            $model->alt_text = pathinfo($uploadedFile->name, PATHINFO_FILENAME);
                        }
                    } else {
                        FlashHelper::error(T::t('Failed to upload file. Please try again.'));
                        return $this->render('update-item', [
                            'gallery' => $gallery,
                            'model' => $model,
                        ]);
                    }
                }
                // If no new file uploaded but source type is upload, keep existing file
            } elseif ($sourceType === 'url') {
                // Clear file and video fields when using external URL
                $model->file_id = null;
                $model->video_provider = null;
                $model->video_id = null;
                $model->type = GalleryItem::TYPE_IMAGE;
            } elseif ($sourceType === 'video') {
                // Clear file field when using video
                $model->file_id = null;
                // Handle video URL parsing
                if (!empty($model->url) && empty($model->video_provider)) {
                    $videoInfo = GalleryHelper::parseVideoUrl($model->url);
                    if ($videoInfo) {
                        $model->type = GalleryItem::TYPE_VIDEO;
                        $model->video_provider = $videoInfo['provider'];
                        $model->video_id = $videoInfo['videoId'];
                        if (empty($model->thumbnail_url)) {
                            $model->thumbnail_url = $videoInfo['thumbnailUrl'];
                        }
                    }
                }
            }

            if ($model->save()) {
                // Delete old file if it was replaced
                if ($oldFileId && $model->file_id !== $oldFileId) {
                    FileHelper::delete($oldFileId);
                }

                FlashHelper::success(T::t('Item updated successfully.'));
                return $this->redirect(['view', 'id' => $model->gallery_id]);
            }
        }

        return $this->render('update-item', [
            'gallery' => $gallery,
            'model' => $model,
        ]);
    }

    /**
     * Delete a gallery item
     *
     * @param int $id Item ID
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDeleteItem($id)
    {
        $model = $this->findItemModel($id);
        $galleryId = $model->gallery_id;

        $model->status = GalleryItem::STATUS_DELETED;
        $model->save(false);

        FlashHelper::success(T::t('Item deleted from gallery.'));
        return $this->redirect(['view', 'id' => $galleryId]);
    }

    /**
     * Upload images to gallery (AJAX)
     *
     * @param int $id Gallery ID
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionUpload($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $gallery = $this->findModel($id);
        $files = UploadedFile::getInstancesByName('files');
        $uploaded = [];
        $errors = [];

        // Get max sort order
        $maxOrder = GalleryItem::find()
            ->where(['gallery_id' => $id])
            ->max('sort_order') ?? 0;

        foreach ($files as $index => $uploadedFile) {
            // Upload file using FileHelper
            $file = FileHelper::upload($uploadedFile, File::TYPE_IMAGE, null, [
                'entityType' => 'Gallery',
                'entityId' => $id,
            ]);

            if ($file) {
                // Create gallery item
                $item = new GalleryItem();
                $item->gallery_id = $id;
                $item->file_id = $file->id;
                $item->type = GalleryItem::TYPE_IMAGE;
                $item->status = GalleryItem::STATUS_ACTIVE;
                $item->is_public = 1;
                $item->sort_order = $maxOrder + $index + 1;
                $item->alt_text = pathinfo($uploadedFile->name, PATHINFO_FILENAME);

                if ($item->save()) {
                    $uploaded[] = [
                        'id' => $item->id,
                        'url' => $file->getUrl(),
                        'name' => $uploadedFile->name,
                    ];
                } else {
                    $errors[] = $uploadedFile->name . ': ' . implode(', ', $item->getFirstErrors());
                }
            } else {
                $errors[] = $uploadedFile->name . ': ' . T::t('Failed to upload file');
            }
        }

        return [
            'success' => empty($errors),
            'uploaded' => $uploaded,
            'errors' => $errors,
        ];
    }

    /**
     * Update item order (AJAX)
     *
     * @param int $id Gallery ID
     * @return array
     */
    public function actionUpdateOrder($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $order = Yii::$app->request->post('order', []);

        if (!empty($order)) {
            foreach ($order as $position => $itemId) {
                GalleryItem::updateAll(
                    ['sort_order' => $position],
                    ['id' => (int)$itemId, 'gallery_id' => (int)$id]
                );
            }
        }

        return ['success' => true];
    }

    /**
     * Finds the Gallery model based on its primary key value.
     *
     * @param int $id
     * @return Gallery
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = Gallery::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', Gallery::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested gallery does not exist.'));
        }

        return $model;
    }

    /**
     * Finds the GalleryItem model based on its primary key value.
     *
     * @param int $id
     * @return GalleryItem
     * @throws NotFoundHttpException
     */
    protected function findItemModel($id)
    {
        $model = GalleryItem::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', GalleryItem::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(T::t('The requested item does not exist.'));
        }

        return $model;
    }
}
