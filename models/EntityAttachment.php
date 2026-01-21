<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * EntityAttachment model for multi-file attachments
 *
 * Junction table linking files to any entity (Content, Events, Products, etc.)
 * Supports captions, ordering, visibility control, and download tracking.
 *
 * @property int $id
 * @property int $file_id
 * @property string $entity_type
 * @property int $entity_id
 * @property string|null $caption
 * @property string|null $description
 * @property int $is_public
 * @property int $download_count
 * @property int $sort_order
 * @property int $created_at
 * @property int|null $created_by
 * @property int $updated_at
 *
 * @property File $file
 * @property User $createdByUser
 */
class EntityAttachment extends ActiveRecord
{
    /**
     * Entity type constants
     */
    const ENTITY_CONTENT = 'Content';
    const ENTITY_CONTENT_EVENT = 'ContentEvent';
    const ENTITY_COMMUNITY = 'Community';
    const ENTITY_PRODUCT = 'Product';
    const ENTITY_BOOKING_SERVICE = 'BookingService';
    const ENTITY_CRM_CONTACT = 'CrmContact';
    const ENTITY_ORGANIZATION = 'Organization';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%entity_attachment}}';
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
                'updatedByAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['file_id', 'entity_type', 'entity_id'], 'required'],
            [['file_id', 'entity_id', 'is_public', 'download_count', 'sort_order', 'created_at', 'created_by', 'updated_at'], 'integer'],
            [['description'], 'string'],
            [['entity_type'], 'string', 'max' => 50],
            [['caption'], 'string', 'max' => 255],
            ['is_public', 'default', 'value' => 1],
            ['download_count', 'default', 'value' => 0],
            ['sort_order', 'default', 'value' => 0],
            [['file_id'], 'exist', 'skipOnError' => true, 'targetClass' => File::class, 'targetAttribute' => ['file_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'file_id' => 'File',
            'entity_type' => 'Entity Type',
            'entity_id' => 'Entity ID',
            'caption' => 'Caption',
            'description' => 'Description',
            'is_public' => 'Public',
            'download_count' => 'Downloads',
            'sort_order' => 'Order',
            'created_at' => 'Created At',
            'created_by' => 'Created By',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[File]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFile()
    {
        return $this->hasOne(File::class, ['id' => 'file_id']);
    }

    /**
     * Gets query for [[CreatedByUser]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Find attachments by entity
     *
     * @param string $entityType Entity class name
     * @param int|null $entityId Entity ID (null for all of type)
     * @return \yii\db\ActiveQuery
     */
    public static function byEntity($entityType, $entityId = null)
    {
        $query = static::find()->where(['entity_type' => $entityType]);
        if ($entityId !== null) {
            $query->andWhere(['entity_id' => $entityId]);
        }
        return $query->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Get only public attachments
     *
     * @return \yii\db\ActiveQuery
     */
    public static function publicOnly()
    {
        return static::find()->where(['is_public' => 1]);
    }

    /**
     * Increment download count
     *
     * @return bool
     */
    public function incrementDownloadCount()
    {
        $this->download_count = $this->download_count + 1;
        return $this->save(false, ['download_count', 'updated_at']);
    }

    /**
     * Check if the attachment file is an image
     *
     * @return bool
     */
    public function isImage()
    {
        return $this->file && $this->file->isImage();
    }

    /**
     * Get file URL
     *
     * @return string|null
     */
    public function getUrl()
    {
        return $this->file ? $this->file->getUrl() : null;
    }

    /**
     * Get thumbnail URL for images
     *
     * @param int $size Thumbnail size
     * @return string|null
     */
    public function getThumbnailUrl($size = 100)
    {
        if (!$this->file || !$this->isImage()) {
            return null;
        }

        // Use FileHelper for thumbnail if available
        if (class_exists('app\helpers\FileHelper')) {
            return \app\helpers\FileHelper::getThumbnailUrl($this->file, $size, $size);
        }

        return $this->getUrl();
    }

    /**
     * Get formatted file size
     *
     * @return string
     */
    public function getSizeFormatted()
    {
        return $this->file ? $this->file->getSizeFormatted() : '';
    }

    /**
     * Get file extension
     *
     * @return string
     */
    public function getExtension()
    {
        return $this->file ? $this->file->getExtension() : '';
    }

    /**
     * Get original filename
     *
     * @return string
     */
    public function getOriginalName()
    {
        return $this->file ? $this->file->original_name : '';
    }

    /**
     * Get display name (caption or original filename)
     *
     * @return string
     */
    public function getDisplayName()
    {
        return $this->caption ?: $this->getOriginalName();
    }

    /**
     * Get MIME type
     *
     * @return string
     */
    public function getMimeType()
    {
        return $this->file ? $this->file->mime_type : '';
    }

    /**
     * Get file type category (image, document, video, audio)
     *
     * @return string
     */
    public function getTypeCategory()
    {
        $mimeType = $this->getMimeType();

        if (strpos($mimeType, 'image/') === 0) {
            return 'image';
        }
        if (strpos($mimeType, 'video/') === 0) {
            return 'video';
        }
        if (strpos($mimeType, 'audio/') === 0) {
            return 'audio';
        }
        return 'document';
    }

    /**
     * Get Font Awesome icon class based on file type
     *
     * @return string
     */
    public function getIconClass()
    {
        $category = $this->getTypeCategory();
        $ext = strtolower($this->getExtension());

        switch ($category) {
            case 'image':
                return 'fas fa-file-image';
            case 'video':
                return 'fas fa-file-video';
            case 'audio':
                return 'fas fa-file-audio';
            case 'document':
                switch ($ext) {
                    case 'pdf':
                        return 'fas fa-file-pdf';
                    case 'doc':
                    case 'docx':
                        return 'fas fa-file-word';
                    case 'xls':
                    case 'xlsx':
                    case 'csv':
                        return 'fas fa-file-excel';
                    case 'ppt':
                    case 'pptx':
                        return 'fas fa-file-powerpoint';
                    case 'zip':
                    case 'rar':
                    case '7z':
                        return 'fas fa-file-archive';
                    case 'txt':
                        return 'fas fa-file-alt';
                    default:
                        return 'fas fa-file';
                }
        }

        return 'fas fa-file';
    }

    /**
     * Get next sort order for entity
     *
     * @param string $entityType
     * @param int $entityId
     * @return int
     */
    public static function getNextSortOrder($entityType, $entityId)
    {
        $maxOrder = static::find()
            ->where(['entity_type' => $entityType, 'entity_id' => $entityId])
            ->max('sort_order');

        return ($maxOrder ?? -1) + 1;
    }

    /**
     * Check if file exists on disk
     *
     * @return bool
     */
    public function fileExists()
    {
        return $this->file && $this->file->fileExists();
    }
}
