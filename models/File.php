<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;

/**
 * File model for file uploads and media management
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $filename
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property string $path
 * @property string $type
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property int $is_public
 * @property string|null $metadata
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property User $user
 */
class File extends ActiveRecord
{
    /**
     * File type constants
     */
    const TYPE_AVATAR = 'avatar';
    const TYPE_IMAGE = 'image';
    const TYPE_DOCUMENT = 'document';
    const TYPE_ATTACHMENT = 'attachment';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%file}}';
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
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['filename', 'original_name', 'mime_type', 'size', 'path'], 'required'],
            [['user_id', 'size', 'entity_id', 'is_public', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['metadata'], 'string'],
            [['filename', 'original_name'], 'string', 'max' => 255],
            [['mime_type'], 'string', 'max' => 100],
            [['path'], 'string', 'max' => 500],
            [['type', 'entity_type'], 'string', 'max' => 50],
            ['type', 'default', 'value' => self::TYPE_DOCUMENT],
            ['is_public', 'default', 'value' => 1],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User',
            'filename' => 'Filename',
            'original_name' => 'Original Name',
            'mime_type' => 'MIME Type',
            'size' => 'Size',
            'path' => 'Path',
            'type' => 'Type',
            'entity_type' => 'Entity Type',
            'entity_id' => 'Entity ID',
            'is_public' => 'Is Public',
            'metadata' => 'Metadata',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Get public URL for the file
     *
     * @return string
     */
    public function getUrl()
    {
        return Yii::getAlias('@web') . '/uploads/' . $this->path;
    }

    /**
     * Get absolute path to the file
     *
     * @return string
     */
    public function getAbsolutePath()
    {
        return Yii::getAlias('@webroot') . '/uploads/' . $this->path;
    }

    /**
     * Check if file exists on disk
     *
     * @return bool
     */
    public function fileExists()
    {
        return file_exists($this->getAbsolutePath());
    }

    /**
     * Check if file is an image
     *
     * @return bool
     */
    public function isImage()
    {
        return strpos($this->mime_type, 'image/') === 0;
    }

    /**
     * Get file extension
     *
     * @return string
     */
    public function getExtension()
    {
        return pathinfo($this->original_name, PATHINFO_EXTENSION);
    }

    /**
     * Get human-readable file size
     *
     * @return string
     */
    public function getSizeFormatted()
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Get metadata as array
     *
     * @return array
     */
    public function getMetadataArray()
    {
        if (empty($this->metadata)) {
            return [];
        }

        try {
            return Json::decode($this->metadata);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set metadata from array
     *
     * @param array $data
     */
    public function setMetadataArray(array $data)
    {
        $this->metadata = Json::encode($data);
    }

    /**
     * Get image dimensions if file is an image
     *
     * @return array|null ['width' => int, 'height' => int] or null
     */
    public function getImageDimensions()
    {
        if (!$this->isImage()) {
            return null;
        }

        $meta = $this->getMetadataArray();
        if (isset($meta['width']) && isset($meta['height'])) {
            return ['width' => $meta['width'], 'height' => $meta['height']];
        }

        return null;
    }

    /**
     * Soft delete the file
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = time();
        return $this->save(false);
    }

    /**
     * Restore a soft-deleted file
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        return $this->save(false);
    }

    /**
     * Delete file from database and disk (including thumbnails)
     *
     * @return bool
     */
    public function deleteWithFile()
    {
        $path = $this->getAbsolutePath();

        // Delete main file
        if (file_exists($path)) {
            @unlink($path);
        }

        // Delete thumbnails
        $this->deleteThumbnails($path);

        return $this->delete() !== false;
    }

    /**
     * Delete all thumbnails for a file
     *
     * @param string $originalPath Absolute path to original file
     */
    protected function deleteThumbnails($originalPath)
    {
        if (empty($originalPath)) {
            return;
        }

        $pathInfo = pathinfo($originalPath);
        $dir = $pathInfo['dirname'];
        $filename = $pathInfo['filename'];
        $ext = $pathInfo['extension'] ?? '';

        if (empty($ext)) {
            return;
        }

        // Delete _thumb thumbnail (used by FeaturedImageTrait)
        $thumbPath = $dir . '/' . $filename . '_thumb.' . $ext;
        if (file_exists($thumbPath)) {
            @unlink($thumbPath);
        }

        // Delete sized thumbnails (100, 200, 400, etc.)
        $sizes = Yii::$app->params['fileUpload']['thumbnails']['sizes'] ?? [100, 200, 400];
        foreach ($sizes as $size) {
            $sizedThumbPath = $dir . '/' . $filename . '_' . $size . '.' . $ext;
            if (file_exists($sizedThumbPath)) {
                @unlink($sizedThumbPath);
            }
        }
    }

    /**
     * Scope: Active files (not soft-deleted)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()->where(['deleted_at' => null]);
    }

    /**
     * Scope: Files by type
     *
     * @param string $type
     * @return \yii\db\ActiveQuery
     */
    public static function byType($type)
    {
        return static::active()->andWhere(['type' => $type]);
    }

    /**
     * Scope: Files by user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function byUser($userId)
    {
        return static::active()->andWhere(['user_id' => $userId]);
    }

    /**
     * Scope: Files by entity
     *
     * @param string $entityType
     * @param int|null $entityId
     * @return \yii\db\ActiveQuery
     */
    public static function byEntity($entityType, $entityId = null)
    {
        $query = static::active()->andWhere(['entity_type' => $entityType]);

        if ($entityId !== null) {
            $query->andWhere(['entity_id' => $entityId]);
        }

        return $query;
    }

    /**
     * Get type options for dropdown
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_AVATAR => 'Avatar',
            self::TYPE_IMAGE => 'Image',
            self::TYPE_DOCUMENT => 'Document',
        ];
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $options = self::getTypeOptions();
        return $options[$this->type] ?? $this->type;
    }
}
