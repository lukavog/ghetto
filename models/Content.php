<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use yii\helpers\Inflector;
use app\helpers\T;
use app\components\ActivityLogBehavior;

/**
 * Content model for main content items with block-based structure
 *
 * @property int $id
 * @property int $content_type_id
 * @property int|null $category_id
 * @property int $author_id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string|null $featured_image
 * @property string $blocks
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $meta_keywords
 * @property string $status
 * @property int $is_featured
 * @property int $allow_comments
 * @property int $view_count
 * @property int|null $reading_time
 * @property int|null $published_at
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_at
 *
 * @property ContentType $contentType
 * @property ContentCategory $category
 * @property User $author
 * @property User $createdBy
 * @property User $updatedBy
 * @property ContentTag[] $tags
 * @property ContentComment[] $comments
 */
class Content extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING = 'pending';
    const STATUS_PUBLISHED = 'published';
    const STATUS_ARCHIVED = 'archived';

    /**
     * Average words per minute for reading time calculation
     */
    const WORDS_PER_MINUTE = 200;

    /**
     * Tag IDs for saving
     * @var array
     */
    public $tagIds = [];

    /**
     * Featured image upload file
     * @var \yii\web\UploadedFile|null
     */
    public $featuredImageFile;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(),
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
            [
                'class' => ActivityLogBehavior::class,
                'actions' => ['insert', 'update', 'delete'],
                'ignoreAttributes' => ['updated_at', 'updated_by', 'view_count'],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterFind()
    {
        parent::afterFind();

        // Ensure blocks is a string (MySQL JSON columns may return arrays)
        if (is_array($this->blocks)) {
            $this->blocks = Json::encode($this->blocks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['content_type_id', 'author_id', 'title'], 'required'],
            [['content_type_id', 'category_id', 'author_id', 'is_featured', 'allow_comments', 'view_count', 'reading_time', 'published_at', 'created_at', 'updated_at', 'created_by', 'updated_by', 'deleted_at'], 'integer'],
            [['excerpt', 'blocks'], 'string'],
            [['title', 'slug', 'featured_image', 'meta_title', 'meta_description', 'meta_keywords'], 'string', 'max' => 255],
            [['status'], 'string', 'max' => 20],
            ['status', 'default', 'value' => self::STATUS_DRAFT],
            ['is_featured', 'default', 'value' => 0],
            ['allow_comments', 'default', 'value' => 1],
            ['view_count', 'default', 'value' => 0],
            ['blocks', 'default', 'value' => '[]'],
            ['status', 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_PENDING, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED]],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'content_type_id'], 'filter' => ['deleted_at' => null], 'message' => T::t('This slug is already taken.')],
            [['content_type_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContentType::class, 'targetAttribute' => ['content_type_id' => 'id']],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContentCategory::class, 'targetAttribute' => ['category_id' => 'id']],
            [['author_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['author_id' => 'id']],
            [['blocks'], 'validateJson'],
            [['tagIds'], 'safe'],
            [['featuredImageFile'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg, gif, webp', 'maxSize' => 5 * 1024 * 1024],
        ];
    }

    /**
     * Validate JSON fields
     *
     * @param string $attribute
     */
    public function validateJson($attribute)
    {
        if (!empty($this->$attribute)) {
            try {
                Json::decode($this->$attribute);
            } catch (\Exception $e) {
                $this->addError($attribute, T::t('Invalid JSON format'));
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'content_type_id' => T::t('Content Type'),
            'category_id' => T::t('Category'),
            'author_id' => T::t('Author'),
            'title' => T::t('Title'),
            'slug' => T::t('Slug'),
            'excerpt' => T::t('Excerpt'),
            'featured_image' => T::t('Featured Image'),
            'blocks' => T::t('Content'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'meta_keywords' => T::t('Meta Keywords'),
            'status' => T::t('Status'),
            'is_featured' => T::t('Featured'),
            'allow_comments' => T::t('Allow Comments'),
            'view_count' => T::t('Views'),
            'reading_time' => T::t('Reading Time'),
            'published_at' => T::t('Published At'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
            'updated_by' => T::t('Updated By'),
            'deleted_at' => T::t('Deleted At'),
            'tagIds' => T::t('Tags'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        // Auto-generate slug from title if not provided
        if (empty($this->slug)) {
            $this->slug = $this->generateUniqueSlug($this->title);
        }

        // Set author_id on insert if not set
        if ($insert && empty($this->author_id) && !Yii::$app->user->isGuest) {
            $this->author_id = Yii::$app->user->id;
        }

        // Calculate reading time
        $this->calculateReadingTime();

        // Set published_at when publishing
        if ($this->status === self::STATUS_PUBLISHED && empty($this->published_at)) {
            $this->published_at = time();
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // Save tags
        $this->saveTags();
    }

    /**
     * Generate unique slug
     *
     * @param string $title
     * @return string
     */
    protected function generateUniqueSlug($title)
    {
        $slug = Inflector::slug($title);
        $originalSlug = $slug;
        $counter = 1;

        while ($this->slugExists($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if slug exists
     *
     * @param string $slug
     * @return bool
     */
    protected function slugExists($slug)
    {
        $query = static::find()
            ->where(['slug' => $slug, 'content_type_id' => $this->content_type_id, 'deleted_at' => null]);

        if (!$this->isNewRecord) {
            $query->andWhere(['!=', 'id', $this->id]);
        }

        return $query->exists();
    }

    /**
     * Calculate reading time from blocks content
     */
    protected function calculateReadingTime()
    {
        $blocks = $this->getBlocksArray();
        $text = '';

        foreach ($blocks as $block) {
            if (isset($block['data']['text'])) {
                $text .= strip_tags($block['data']['text']) . ' ';
            }
            if (isset($block['data']['items']) && is_array($block['data']['items'])) {
                $text .= implode(' ', $block['data']['items']) . ' ';
            }
        }

        $wordCount = str_word_count($text);
        $this->reading_time = max(1, (int) ceil($wordCount / self::WORDS_PER_MINUTE));
    }

    /**
     * Save tags relationship
     */
    protected function saveTags()
    {
        if (!is_array($this->tagIds)) {
            return;
        }

        // Delete existing relations
        ContentTagRelation::deleteAll(['content_id' => $this->id]);

        // Add new relations
        foreach ($this->tagIds as $tagId) {
            $relation = new ContentTagRelation();
            $relation->content_id = $this->id;
            $relation->tag_id = $tagId;
            $relation->save(false);
        }

        // Update tag usage counts
        ContentTag::updateAllUsageCounts();
    }

    /**
     * Gets query for [[ContentType]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContentType()
    {
        return $this->hasOne(ContentType::class, ['id' => 'content_type_id']);
    }

    /**
     * Gets query for [[Category]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategory()
    {
        return $this->hasOne(ContentCategory::class, ['id' => 'category_id']);
    }

    /**
     * Gets query for [[Author]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAuthor()
    {
        return $this->hasOne(User::class, ['id' => 'author_id']);
    }

    /**
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Gets query for [[UpdatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * Gets query for [[Tags]] via junction table.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTags()
    {
        return $this->hasMany(ContentTag::class, ['id' => 'tag_id'])
            ->viaTable('{{%content_tag_relation}}', ['content_id' => 'id']);
    }

    /**
     * Gets query for [[Comments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getComments()
    {
        return $this->hasMany(ContentComment::class, ['content_id' => 'id']);
    }

    /**
     * Gets approved comments only
     *
     * @return \yii\db\ActiveQuery
     */
    public function getApprovedComments()
    {
        return $this->hasMany(ContentComment::class, ['content_id' => 'id'])
            ->where(['status' => ContentComment::STATUS_APPROVED, 'deleted_at' => null])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    /**
     * Gets query for [[Attachments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAttachments()
    {
        return $this->hasMany(EntityAttachment::class, ['entity_id' => 'id'])
            ->andWhere(['entity_type' => 'Content'])
            ->orderBy(['sort_order' => SORT_ASC]);
    }

    /**
     * Gets public attachments only.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPublicAttachments()
    {
        return $this->getAttachments()->andWhere(['is_public' => 1]);
    }

    /**
     * Get blocks as array
     *
     * @return array
     */
    public function getBlocksArray()
    {
        if (empty($this->blocks)) {
            return [];
        }

        try {
            $data = Json::decode($this->blocks);

            // Handle Editor.js format: { blocks: [...] }
            if (isset($data['blocks']) && is_array($data['blocks'])) {
                return $data['blocks'];
            }

            // Handle direct array format: [...]
            if (is_array($data) && isset($data[0])) {
                return $data;
            }

            return [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set blocks from array
     *
     * @param array $blocks
     */
    public function setBlocksArray(array $blocks)
    {
        $this->blocks = Json::encode($blocks);
    }

    /**
     * Get reading time label
     *
     * @return string
     */
    public function getReadingTimeLabel()
    {
        if (empty($this->reading_time)) {
            return T::t('< 1 min read');
        }

        return strtr(T::t('{n} min read'), ['{n}' => $this->reading_time]);
    }

    /**
     * Get public URL for the content
     *
     * @param bool $absolute
     * @return string
     */
    public function getUrl($absolute = false)
    {
        $type = $this->contentType;
        $params = ['/content/view', 'type' => $type->slug, 'slug' => $this->slug];

        return $absolute
            ? Yii::$app->urlManager->createAbsoluteUrl($params)
            : Yii::$app->urlManager->createUrl($params);
    }

    /**
     * Get edit URL for admin
     *
     * @return string
     */
    public function getEditUrl()
    {
        return Yii::$app->urlManager->createUrl(['/admin/content/update', 'id' => $this->id]);
    }

    /**
     * Publish the content
     *
     * @return bool
     */
    public function publish()
    {
        $this->status = self::STATUS_PUBLISHED;
        if (empty($this->published_at)) {
            $this->published_at = time();
        }
        return $this->save(false);
    }

    /**
     * Unpublish the content (set to draft)
     *
     * @return bool
     */
    public function unpublish()
    {
        $this->status = self::STATUS_DRAFT;
        return $this->save(false);
    }

    /**
     * Archive the content
     *
     * @return bool
     */
    public function archive()
    {
        $this->status = self::STATUS_ARCHIVED;
        return $this->save(false);
    }

    /**
     * Soft delete
     *
     * @return bool
     */
    public function softDelete()
    {
        // Remove featured image and thumbnail when content is deleted
        $this->removeFeaturedImage();

        $this->deleted_at = time();
        return $this->save(false);
    }

    /**
     * Restore soft-deleted content
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        return $this->save(false);
    }

    /**
     * Increment view count
     *
     * @return bool
     */
    public function incrementViewCount()
    {
        $this->view_count = $this->view_count + 1;
        return $this->updateAttributes(['view_count']);
    }

    /**
     * Check if content is published
     *
     * @return bool
     */
    public function isPublished()
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * Check if content is draft
     *
     * @return bool
     */
    public function isDraft()
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Check if user can edit this content
     *
     * @param int|null $userId
     * @return bool
     */
    public function canEdit($userId = null)
    {
        if ($userId === null && !Yii::$app->user->isGuest) {
            $userId = Yii::$app->user->id;
        }

        // Can edit if user has updateContent permission
        if (Yii::$app->user->can('updateContent')) {
            return true;
        }

        // Can edit own content if user has updateOwnContent permission
        if (Yii::$app->user->can('updateOwnContent') && $this->author_id == $userId) {
            return true;
        }

        return false;
    }

    /**
     * Scope: Active (not deleted)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()->where(['deleted_at' => null]);
    }

    /**
     * Scope: Published content
     *
     * @return \yii\db\ActiveQuery
     */
    public static function published()
    {
        return static::active()
            ->andWhere(['status' => self::STATUS_PUBLISHED])
            ->andWhere(['<=', 'published_at', time()]);
    }

    /**
     * Scope: By content type slug
     *
     * @param string $typeSlug
     * @return \yii\db\ActiveQuery
     */
    public static function byType($typeSlug)
    {
        $type = ContentType::findBySlug($typeSlug);
        if (!$type) {
            return static::published()->andWhere('1=0'); // Return empty
        }
        return static::published()->andWhere(['content_type_id' => $type->id]);
    }

    /**
     * Scope: By category
     *
     * @param int $categoryId
     * @return \yii\db\ActiveQuery
     */
    public static function byCategory($categoryId)
    {
        return static::published()->andWhere(['category_id' => $categoryId]);
    }

    /**
     * Scope: Featured content
     *
     * @return \yii\db\ActiveQuery
     */
    public static function featured()
    {
        return static::published()->andWhere(['is_featured' => 1]);
    }

    /**
     * Scope: Recent content
     *
     * @param int $limit
     * @return \yii\db\ActiveQuery
     */
    public static function recent($limit = 10)
    {
        return static::published()
            ->orderBy(['published_at' => SORT_DESC])
            ->limit($limit);
    }

    /**
     * Get status options for dropdown
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_PENDING => T::t('Pending Review'),
            self::STATUS_PUBLISHED => T::t('Published'),
            self::STATUS_ARCHIVED => T::t('Archived'),
        ];
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $options = self::getStatusOptions();
        return $options[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_DRAFT => 'bg-secondary',
            self::STATUS_PENDING => 'bg-warning',
            self::STATUS_PUBLISHED => 'bg-success',
            self::STATUS_ARCHIVED => 'bg-dark',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get comment count
     *
     * @param bool $approvedOnly
     * @return int
     */
    public function getCommentCount($approvedOnly = true)
    {
        $query = ContentComment::find()
            ->where(['content_id' => $this->id, 'deleted_at' => null]);

        if ($approvedOnly) {
            $query->andWhere(['status' => ContentComment::STATUS_APPROVED]);
        }

        return $query->count();
    }

    /**
     * Get featured image URL
     *
     * @param string $default Default image URL
     * @return string
     */
    public function getFeaturedImageUrl($default = '')
    {
        if (!empty($this->featured_image)) {
            return Yii::getAlias('@web') . '/uploads/' . $this->featured_image;
        }

        return $default;
    }

    /**
     * Get featured image thumbnail URL
     *
     * @param string $default Default image URL
     * @return string
     */
    public function getFeaturedImageThumbUrl($default = '')
    {
        if (!empty($this->featured_image)) {
            $pathInfo = pathinfo($this->featured_image);
            $thumbPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_thumb.' . $pathInfo['extension'];
            $thumbFile = Yii::getAlias('@webroot/uploads/' . $thumbPath);
            if (file_exists($thumbFile)) {
                return Yii::getAlias('@web') . '/uploads/' . $thumbPath;
            }
            // Fallback to original
            return $this->getFeaturedImageUrl($default);
        }
        return $default;
    }

    /**
     * Upload and process featured image
     *
     * @return bool
     */
    public function uploadFeaturedImage()
    {
        if ($this->featuredImageFile === null) {
            return true;
        }

        $uploadDir = 'content';
        $uploadPath = Yii::getAlias('@webroot/uploads/' . $uploadDir);

        // Create directory if needed
        if (!is_dir($uploadPath)) {
            \yii\helpers\FileHelper::createDirectory($uploadPath, 0755, true);
        }

        // Generate unique filename
        $extension = strtolower($this->featuredImageFile->extension);
        $filename = 'featured_' . time() . '_' . Yii::$app->security->generateRandomString(8) . '.' . $extension;
        $relativePath = $uploadDir . '/' . $filename;
        $absolutePath = $uploadPath . '/' . $filename;

        // Save the original file
        if (!$this->featuredImageFile->saveAs($absolutePath)) {
            $this->addError('featuredImageFile', T::t('Failed to save image.'));
            return false;
        }

        // Delete old featured image if exists
        if (!empty($this->featured_image)) {
            $oldPath = Yii::getAlias('@webroot/uploads/' . $this->featured_image);
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
            // Delete old thumbnail
            $oldThumbPath = preg_replace('/\.([^.]+)$/', '_thumb.$1', $oldPath);
            if (file_exists($oldThumbPath)) {
                @unlink($oldThumbPath);
            }
        }

        // Generate thumbnail using FileHelper
        $pathInfo = pathinfo($absolutePath);
        $thumbPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_thumb.' . $pathInfo['extension'];
        \app\helpers\FileHelper::generateThumbnail($absolutePath, 400, 300, $thumbPath);

        // Update the model
        $this->featured_image = $relativePath;

        return true;
    }

    /**
     * Remove featured image
     *
     * @return bool
     */
    public function removeFeaturedImage()
    {
        if (empty($this->featured_image)) {
            return true;
        }

        $imagePath = Yii::getAlias('@webroot/uploads/' . $this->featured_image);
        if (file_exists($imagePath)) {
            @unlink($imagePath);
        }

        // Delete thumbnail
        $thumbPath = preg_replace('/\.([^.]+)$/', '_thumb.$1', $imagePath);
        if (file_exists($thumbPath)) {
            @unlink($thumbPath);
        }

        $this->featured_image = null;
        return true;
    }

    /**
     * Load tag IDs from relationship
     */
    public function loadTagIds()
    {
        $this->tagIds = $this->getTags()->select('id')->column();
    }
}
