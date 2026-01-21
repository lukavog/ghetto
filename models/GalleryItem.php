<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use app\helpers\T;

/**
 * GalleryItem model for images/videos within galleries
 *
 * @property int $id
 * @property int|null $gallery_id
 * @property int|null $file_id
 * @property string $type
 * @property string|null $url
 * @property string|null $video_provider
 * @property string|null $video_id
 * @property string|null $thumbnail_url
 * @property string|null $caption
 * @property string|null $alt_text
 * @property int $is_public
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 *
 * @property Gallery $gallery
 * @property File $file
 * @property User $createdBy
 */
class GalleryItem extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_DRAFT = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Type constants
     */
    const TYPE_IMAGE = 'image';
    const TYPE_VIDEO = 'video';

    /**
     * Video provider constants
     */
    const PROVIDER_YOUTUBE = 'youtube';
    const PROVIDER_VIMEO = 'vimeo';
    const PROVIDER_UPLOAD = 'upload';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%gallery_item}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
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
            [['gallery_id', 'file_id', 'is_public', 'sort_order', 'status', 'created_at', 'updated_at', 'created_by'], 'integer'],
            [['type'], 'string', 'max' => 10],
            [['url', 'thumbnail_url'], 'string', 'max' => 500],
            [['video_provider'], 'string', 'max' => 50],
            [['video_id'], 'string', 'max' => 100],
            [['caption'], 'string', 'max' => 500],
            [['alt_text'], 'string', 'max' => 255],
            ['type', 'default', 'value' => self::TYPE_IMAGE],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['sort_order', 'default', 'value' => 0],
            ['is_public', 'default', 'value' => 1],
            ['type', 'in', 'range' => [self::TYPE_IMAGE, self::TYPE_VIDEO]],
            ['video_provider', 'in', 'range' => [self::PROVIDER_YOUTUBE, self::PROVIDER_VIMEO, self::PROVIDER_UPLOAD]],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_DRAFT, self::STATUS_ACTIVE]],
            [['gallery_id'], 'exist', 'skipOnError' => true, 'targetClass' => Gallery::class, 'targetAttribute' => ['gallery_id' => 'id']],
            [['file_id'], 'exist', 'skipOnError' => true, 'targetClass' => File::class, 'targetAttribute' => ['file_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
            [['url'], 'url', 'skipOnEmpty' => true],
            [['thumbnail_url'], 'url', 'skipOnEmpty' => true],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'gallery_id' => T::t('Gallery'),
            'file_id' => T::t('File'),
            'type' => T::t('Type'),
            'url' => T::t('URL'),
            'video_provider' => T::t('Video Provider'),
            'video_id' => T::t('Video ID'),
            'thumbnail_url' => T::t('Thumbnail URL'),
            'caption' => T::t('Caption'),
            'alt_text' => T::t('Alt Text'),
            'is_public' => T::t('Public'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
        ];
    }

    /**
     * Gets query for [[Gallery]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGallery()
    {
        return $this->hasOne(Gallery::class, ['id' => 'gallery_id']);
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
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Find active items
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find public items
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPublic()
    {
        return static::findActive()->andWhere(['is_public' => 1]);
    }

    /**
     * Check if this is an image
     *
     * @return bool
     */
    public function isImage()
    {
        return $this->type === self::TYPE_IMAGE;
    }

    /**
     * Check if this is a video
     *
     * @return bool
     */
    public function isVideo()
    {
        return $this->type === self::TYPE_VIDEO;
    }

    /**
     * Get image/video URL for display
     *
     * @return string|null
     */
    public function getImageUrl()
    {
        // For uploaded files
        if ($this->file_id && $this->file) {
            return $this->file->getUrl();
        }

        // For external URLs
        if (!empty($this->url)) {
            if (strpos($this->url, 'http') === 0) {
                return $this->url;
            }
            return Yii::getAlias('@web/' . ltrim($this->url, '/'));
        }

        return null;
    }

    /**
     * Get thumbnail URL
     *
     * @param int|null $size
     * @return string|null
     */
    public function getThumbnailUrl($size = null)
    {
        // Custom thumbnail
        if (!empty($this->thumbnail_url)) {
            if (strpos($this->thumbnail_url, 'http') === 0) {
                return $this->thumbnail_url;
            }
            return Yii::getAlias('@web/' . ltrim($this->thumbnail_url, '/'));
        }

        // For videos, get provider thumbnail
        if ($this->isVideo() && $this->video_provider && $this->video_id) {
            return $this->getVideoThumbnail();
        }

        // For images, return the image URL (could add thumbnail sizing logic)
        return $this->getImageUrl();
    }

    /**
     * Get video thumbnail based on provider
     *
     * @return string|null
     */
    public function getVideoThumbnail()
    {
        if (!$this->video_id) {
            return null;
        }

        switch ($this->video_provider) {
            case self::PROVIDER_YOUTUBE:
                return "https://img.youtube.com/vi/{$this->video_id}/maxresdefault.jpg";
            case self::PROVIDER_VIMEO:
                // Vimeo requires API call for thumbnail, return placeholder
                return "https://vumbnail.com/{$this->video_id}.jpg";
            default:
                return null;
        }
    }

    /**
     * Get video embed URL
     *
     * @return string|null
     */
    public function getVideoEmbedUrl()
    {
        if (!$this->video_id) {
            return null;
        }

        switch ($this->video_provider) {
            case self::PROVIDER_YOUTUBE:
                return "https://www.youtube.com/embed/{$this->video_id}";
            case self::PROVIDER_VIMEO:
                return "https://player.vimeo.com/video/{$this->video_id}";
            case self::PROVIDER_UPLOAD:
                return $this->getImageUrl();
            default:
                return null;
        }
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     *
     * @return array
     */
    public static function getStatusLabels()
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        return self::getTypeLabels()[$this->type] ?? T::t('Unknown');
    }

    /**
     * Get all type labels
     *
     * @return array
     */
    public static function getTypeLabels()
    {
        return [
            self::TYPE_IMAGE => T::t('Image'),
            self::TYPE_VIDEO => T::t('Video'),
        ];
    }

    /**
     * Get video provider label
     *
     * @return string|null
     */
    public function getVideoProviderLabel()
    {
        if (!$this->video_provider) {
            return null;
        }

        return self::getVideoProviderLabels()[$this->video_provider] ?? $this->video_provider;
    }

    /**
     * Get all video provider labels
     *
     * @return array
     */
    public static function getVideoProviderLabels()
    {
        return [
            self::PROVIDER_YOUTUBE => 'YouTube',
            self::PROVIDER_VIMEO => 'Vimeo',
            self::PROVIDER_UPLOAD => T::t('Uploaded'),
        ];
    }

    /**
     * Get alt text with fallback
     *
     * @return string
     */
    public function getAltText()
    {
        if (!empty($this->alt_text)) {
            return $this->alt_text;
        }

        if (!empty($this->caption)) {
            return strip_tags($this->caption);
        }

        if ($this->file && $this->file->original_name) {
            return pathinfo($this->file->original_name, PATHINFO_FILENAME);
        }

        return '';
    }

    /**
     * Get data for lightbox/widget rendering
     *
     * @return array
     */
    public function toArray(array $fields = [], array $expand = [], $recursive = true)
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'url' => $this->getImageUrl(),
            'thumbnail' => $this->getThumbnailUrl(),
            'caption' => $this->caption,
            'alt' => $this->getAltText(),
            'video_provider' => $this->video_provider,
            'video_id' => $this->video_id,
            'video_embed' => $this->getVideoEmbedUrl(),
        ];
    }
}
