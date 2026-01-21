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
use app\models\Content;
use app\models\ContentType;
use app\models\ContentCategory;
use app\models\ContentTag;
use app\models\search\ContentSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\ContentHelper;
use app\helpers\FileHelper;
use app\helpers\FlashHelper;
use app\helpers\T;
use app\helpers\SeoHelper;
use app\behaviors\FeatureAccessBehavior;

/**
 * ContentController implements CRUD for Content model.
 */
class ContentController extends Controller
{
    /**
     * @var string Admin layout
     */
    public $layout = 'admin';

    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        // Disable CSRF validation for upload endpoints (called by Editor.js via AJAX)
        if (in_array($action->id, ['upload-image', 'upload-image-by-url', 'fetch-link-meta'])) {
            $this->enableCsrfValidation = false;
        }

        return parent::beforeAction($action);
    }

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

                            // Check basic content permissions
                            $hasPermission = RbacHelper::checkAccess('createContent')
                                || RbacHelper::checkAccess('updateContent')
                                || RbacHelper::checkAccess('updateOwnContent');

                            if (!$hasPermission) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage content.'));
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
                    'publish' => ['post'],
                    'unpublish' => ['post'],
                    'upload-image' => ['post'],
                    'upload-image-by-url' => ['post'],
                    'fetch-link-meta' => ['get', 'post'],
                    'generate-seo' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Content models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ContentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Get filter parameters
        $typeFilter = Yii::$app->request->get('type', '');
        $statusFilter = Yii::$app->request->get('status', '');

        // Apply type filter
        if ($typeFilter !== '') {
            $dataProvider->query->andWhere(['content_type_id' => $typeFilter]);
        }

        // Apply status filter
        if ($statusFilter !== '') {
            $dataProvider->query->andWhere(['status' => $statusFilter]);
        }

        // Statistics
        $stats = ContentHelper::getStats();

        // Get content types for filter tabs
        $contentTypes = ContentType::find()->orderBy(['sort_order' => SORT_ASC])->all();

        // Get categories for dropdown filter
        $categories = ContentCategory::getDropdownOptions();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'stats' => $stats,
            'contentTypes' => $contentTypes,
            'categories' => $categories,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * Displays a single Content model.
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
     * Creates a new Content model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        if (!RbacHelper::checkAccess('createContent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to create content.'));
        }

        $model = new Content();
        $model->author_id = Yii::$app->user->id;

        // Get content types for dropdown
        $contentTypes = ContentType::getDropdownOptions();
        $categories = [];
        $tags = ContentTag::getDropdownOptions();

        if ($model->load(Yii::$app->request->post())) {
            // Set initial blocks from content type default
            if ($model->content_type_id && empty($model->blocks)) {
                $contentType = ContentType::findOne($model->content_type_id);
                if ($contentType) {
                    $model->blocks = $contentType->default_blocks ?: '[]';
                }
            }

            // Handle featured image upload BEFORE validation
            // Upload first while temp file still exists, then clear to skip re-validation
            $model->featuredImageFile = UploadedFile::getInstance($model, 'featuredImageFile');
            if ($model->featuredImageFile) {
                if (!$model->uploadFeaturedImage()) {
                    // uploadFeaturedImage adds errors, will be shown in form
                    $model->featuredImageFile = null;
                } else {
                    // Clear to prevent re-validation (temp file deleted after upload)
                    $model->featuredImageFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.content.create', [
                    'entity_type' => 'Content',
                    'entity_id' => $model->id,
                    'new_value' => ['title' => $model->title, 'status' => $model->status],
                ]);

                Yii::$app->session->setFlash('success', T::t('Content created successfully.'));
                return $this->redirect(['update', 'id' => $model->id]);
            }
        }

        // Load categories and content type for selected content type
        $contentType = null;
        if ($model->content_type_id) {
            $categories = ContentCategory::getDropdownOptions($model->content_type_id);
            $contentType = ContentType::findOne($model->content_type_id);
        }

        return $this->render('create', [
            'model' => $model,
            'contentTypes' => $contentTypes,
            'categories' => $categories,
            'tags' => $tags,
            'contentType' => $contentType,
        ]);
    }

    /**
     * Updates an existing Content model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        // Check permission
        if (!$model->canEdit()) {
            throw new ForbiddenHttpException(T::t('You do not have permission to edit this content.'));
        }

        $model->loadTagIds();
        $oldData = $model->attributes;

        // Get dropdowns
        $contentTypes = ContentType::getDropdownOptions();
        $categories = ContentCategory::getDropdownOptions($model->content_type_id);
        $tags = ContentTag::getDropdownOptions();

        if ($model->load(Yii::$app->request->post())) {
            // Handle remove featured image request
            if (Yii::$app->request->post('remove_featured_image')) {
                $model->removeFeaturedImage();
            }

            // Handle featured image upload BEFORE validation
            // Upload first while temp file still exists, then clear to skip re-validation
            $model->featuredImageFile = UploadedFile::getInstance($model, 'featuredImageFile');
            if ($model->featuredImageFile) {
                if (!$model->uploadFeaturedImage()) {
                    // uploadFeaturedImage adds errors, will be shown in form
                    $model->featuredImageFile = null;
                } else {
                    // Clear to prevent re-validation (temp file deleted after upload)
                    $model->featuredImageFile = null;
                }
            }

            if ($model->save()) {
                ActivityLog::log('admin.content.update', [
                    'entity_type' => 'Content',
                    'entity_id' => $model->id,
                    'old_value' => $oldData,
                    'new_value' => $model->attributes,
                ]);

                Yii::$app->session->setFlash('success', T::t('Content updated successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        // Load current content type for block config
        $contentType = $model->content_type_id ? ContentType::findOne($model->content_type_id) : null;

        return $this->render('update', [
            'model' => $model,
            'contentTypes' => $contentTypes,
            'categories' => $categories,
            'tags' => $tags,
            'contentType' => $contentType,
        ]);
    }

    /**
     * Deletes (soft delete) an existing Content model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionDelete($id)
    {
        if (!RbacHelper::checkAccess('deleteContent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to delete content.'));
        }

        $model = $this->findModel($id);
        $model->softDelete();

        ActivityLog::log('admin.content.delete', [
            'entity_type' => 'Content',
            'entity_id' => $model->id,
            'old_value' => ['title' => $model->title],
        ]);

        Yii::$app->session->setFlash('success', T::t('Content deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Publishes content.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionPublish($id)
    {
        if (!RbacHelper::checkAccess('publishContent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to publish content.'));
        }

        $model = $this->findModel($id);
        $model->publish();

        ActivityLog::log('admin.content.publish', [
            'entity_type' => 'Content',
            'entity_id' => $model->id,
            'new_value' => ['status' => 'published'],
        ]);

        Yii::$app->session->setFlash('success', T::t('Content published successfully.'));
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Unpublishes content.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    public function actionUnpublish($id)
    {
        if (!RbacHelper::checkAccess('publishContent')) {
            throw new ForbiddenHttpException(T::t('You do not have permission to unpublish content.'));
        }

        $model = $this->findModel($id);
        $model->unpublish();

        ActivityLog::log('admin.content.unpublish', [
            'entity_type' => 'Content',
            'entity_id' => $model->id,
            'new_value' => ['status' => 'draft'],
        ]);

        Yii::$app->session->setFlash('success', T::t('Content unpublished successfully.'));
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Toggles featured status.
     *
     * @param int $id
     * @return Response|array
     * @throws NotFoundHttpException
     */
    public function actionToggleFeatured($id)
    {
        $model = $this->findModel($id);
        $model->is_featured = $model->is_featured ? 0 : 1;
        $model->save(false);

        ActivityLog::log('admin.content.toggle-featured', [
            'entity_type' => 'Content',
            'entity_id' => $model->id,
            'new_value' => ['is_featured' => $model->is_featured],
        ]);

        // AJAX request (from index dropdown)
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'success' => true,
                'message' => $model->is_featured ? T::t('Content marked as featured.') : T::t('Content unmarked as featured.'),
                'isFeatured' => $model->is_featured,
            ];
        }

        // Regular POST (from view page button)
        FlashHelper::success($model->is_featured ? T::t('Content marked as featured.') : T::t('Content unmarked as featured.'));
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Duplicates content.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDuplicate($id)
    {
        $model = $this->findModel($id);

        $newModel = new Content();
        $newModel->attributes = $model->attributes;
        $newModel->id = null;
        $newModel->slug = $model->slug . '-copy';
        $newModel->title = $model->title . ' (Copy)';
        $newModel->status = Content::STATUS_DRAFT;
        $newModel->view_count = 0;
        $newModel->published_at = null;
        $newModel->created_at = time();
        $newModel->updated_at = time();
        $newModel->author_id = Yii::$app->user->id;
        $newModel->created_by = Yii::$app->user->id;
        $newModel->updated_by = Yii::$app->user->id;

        // Ensure unique slug
        $baseSlug = $newModel->slug;
        $counter = 1;
        while (Content::find()->where(['slug' => $newModel->slug])->exists()) {
            $newModel->slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        if ($newModel->save(false)) {
            // Copy tags
            foreach ($model->tags as $tag) {
                $newModel->link('tags', $tag);
            }

            ActivityLog::log('admin.content.duplicate', [
                'entity_type' => 'Content',
                'entity_id' => $newModel->id,
                'old_value' => ['original_id' => $model->id],
            ]);

            FlashHelper::success(T::t('Content duplicated successfully.'));
            return $this->redirect(['update', 'id' => $newModel->id]);
        }

        FlashHelper::error(T::t('Failed to duplicate content.'));
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Get categories for content type (AJAX).
     *
     * @param int $typeId
     * @return Response
     */
    public function actionGetCategories($typeId)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $categories = ContentCategory::getDropdownOptions($typeId);

        return [
            'success' => true,
            'categories' => $categories,
        ];
    }

    /**
     * Get block configuration for content type (AJAX).
     *
     * @param int $typeId
     * @return Response
     */
    public function actionGetBlockConfig($typeId)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $contentType = ContentType::findOne($typeId);

        if (!$contentType) {
            // Return global config as fallback
            return [
                'success' => true,
                'allowedBlocks' => Yii::$app->params['blockEditor']['allowedBlocks'] ?? [],
                'defaultBlocks' => [],
            ];
        }

        // Get allowed blocks - merge with global config
        $globalBlocks = Yii::$app->params['blockEditor']['allowedBlocks'] ?? [];
        $typeBlocks = $contentType->getAllowedBlocksArray();

        // If content type has allowed_blocks defined, use it; otherwise use global
        $allowedBlocks = !empty($typeBlocks) ? $typeBlocks : $globalBlocks;

        // Normalize format: convert {"heading": {"enabled": true}} to {"heading": true}
        $normalizedBlocks = [];
        foreach ($allowedBlocks as $block => $config) {
            if (is_array($config)) {
                $normalizedBlocks[$block] = $config['enabled'] ?? false;
            } else {
                $normalizedBlocks[$block] = (bool)$config;
            }
        }

        return [
            'success' => true,
            'allowedBlocks' => $normalizedBlocks,
            'defaultBlocks' => $contentType->getDefaultBlocksArray(),
        ];
    }

    /**
     * Upload image for Editor.js
     *
     * @return array
     */
    public function actionUploadImage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $file = UploadedFile::getInstanceByName('image');

        if (!$file) {
            return [
                'success' => 0,
                'message' => T::t('No file uploaded.'),
            ];
        }

        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->type, $allowedTypes)) {
            return [
                'success' => 0,
                'message' => T::t('Invalid file type. Only JPG, PNG, GIF and WebP are allowed.'),
            ];
        }

        // Max 5MB
        if ($file->size > 5 * 1024 * 1024) {
            return [
                'success' => 0,
                'message' => T::t('File is too large. Maximum size is 5MB.'),
            ];
        }

        // Generate filename
        $extension = strtolower($file->extension);
        $filename = 'content_' . time() . '_' . Yii::$app->security->generateRandomString(8) . '.' . $extension;

        // Create directory if needed
        $uploadDir = Yii::getAlias('@webroot/uploads/content');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Save file
        $filePath = $uploadDir . '/' . $filename;
        if ($file->saveAs($filePath)) {
            $fileUrl = Yii::getAlias('@web/uploads/content/' . $filename);

            return [
                'success' => 1,
                'file' => [
                    'url' => $fileUrl,
                    'name' => $filename,
                    'size' => $file->size,
                ],
            ];
        }

        return [
            'success' => 0,
            'message' => T::t('Failed to save file.'),
        ];
    }

    /**
     * Upload image by URL for Editor.js
     *
     * @return array
     */
    public function actionUploadImageByUrl()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $url = Yii::$app->request->post('url');

        if (empty($url)) {
            return [
                'success' => 0,
                'message' => T::t('No URL provided.'),
            ];
        }

        // Validate URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'success' => 0,
                'message' => T::t('Invalid URL.'),
            ];
        }

        // For now, just return the URL as-is (no download)
        // This is simpler and safer than downloading external images
        return [
            'success' => 1,
            'file' => [
                'url' => $url,
            ],
        ];
    }

    /**
     * Fetch link metadata for Link Tool
     * Editor.js Link Tool calls this endpoint to fetch page title, description, and image
     *
     * @return array
     */
    public function actionFetchLinkMeta()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $url = Yii::$app->request->get('url') ?: Yii::$app->request->post('url');

        if (empty($url)) {
            return [
                'success' => 0,
                'message' => T::t('No URL provided.'),
            ];
        }

        // Validate URL format
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'success' => 0,
                'message' => T::t('Invalid URL.'),
            ];
        }

        // Validate URL for SSRF prevention
        if (!ContentHelper::isUrlAllowedForFetch($url)) {
            return [
                'success' => 0,
                'message' => T::t('This URL is not allowed for security reasons.'),
            ];
        }

        try {
            // Fetch the page content
            $context = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'user_agent' => 'Mozilla/5.0 (compatible; LinkPreview/1.0)',
                    'follow_location' => true,
                ],
            ]);

            $html = @file_get_contents($url, false, $context);

            if ($html === false) {
                return [
                    'success' => 0,
                    'message' => T::t('Could not fetch URL.'),
                ];
            }

            // Parse meta tags
            $title = '';
            $description = '';
            $image = '';

            // Get title
            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
                $title = trim($matches[1]);
            }

            // Get meta description
            if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\'](.*?)["\']/is', $html, $matches)) {
                $description = trim($matches[1]);
            } elseif (preg_match('/<meta[^>]+content=["\'](.*?)["\'][^>]+name=["\']description["\']/is', $html, $matches)) {
                $description = trim($matches[1]);
            }

            // Get Open Graph image
            if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\'](.*?)["\']/is', $html, $matches)) {
                $image = trim($matches[1]);
            } elseif (preg_match('/<meta[^>]+content=["\'](.*?)["\'][^>]+property=["\']og:image["\']/is', $html, $matches)) {
                $image = trim($matches[1]);
            }

            // Get Open Graph title if regular title is empty
            if (empty($title) && preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\'](.*?)["\']/is', $html, $matches)) {
                $title = trim($matches[1]);
            }

            // Get Open Graph description if regular description is empty
            if (empty($description) && preg_match('/<meta[^>]+property=["\']og:description["\'][^>]+content=["\'](.*?)["\']/is', $html, $matches)) {
                $description = trim($matches[1]);
            }

            // Decode HTML entities
            $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $description = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            // Make relative image URLs absolute
            if (!empty($image) && !preg_match('/^https?:\/\//i', $image)) {
                $parsedUrl = parse_url($url);
                $baseUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'];
                if ($image[0] === '/') {
                    $image = $baseUrl . $image;
                } else {
                    $image = $baseUrl . '/' . $image;
                }
            }

            return [
                'success' => 1,
                'meta' => [
                    'title' => $title ?: $url,
                    'description' => $description ?: '',
                    'image' => [
                        'url' => $image ?: '',
                    ],
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => 0,
                'message' => T::t('Error fetching link metadata: {error}', ['error' => $e->getMessage()]),
            ];
        }
    }

    /**
     * Generate SEO fields using AI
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

        $title = Yii::$app->request->post('title', '');
        $content = Yii::$app->request->post('content', '');
        $categoryId = Yii::$app->request->post('category_id');
        $tagIds = Yii::$app->request->post('tagIds', []);

        if (empty($title)) {
            return [
                'error' => T::t('Please enter a title first.'),
            ];
        }

        // Get category name
        $categoryName = null;
        if ($categoryId) {
            $category = ContentCategory::findOne($categoryId);
            $categoryName = $category ? $category->name : null;
        }

        // Get tag names
        $tagNames = [];
        if (!empty($tagIds) && is_array($tagIds)) {
            $tagNames = ContentTag::find()
                ->where(['id' => $tagIds])
                ->select('name')
                ->column();
        }

        // Generate SEO
        $result = SeoHelper::generateFromContent($title, $content, $categoryName, $tagNames);

        return $result;
    }

    /**
     * Finds the Content model based on its primary key value.
     *
     * @param int $id
     * @return Content
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Content::findOne(['id' => $id, 'deleted_at' => null])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested content does not exist.'));
    }
}
