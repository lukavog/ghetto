<?php

namespace app\models\traits;

use Yii;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;
use app\helpers\T;

/**
 * Trait for models that have a featured/cover image
 *
 * Models using this trait must:
 * 1. Have a column for storing the image path (e.g., 'featured_image', 'cover_image')
 * 2. Implement getFeaturedImageAttribute() to return the column name
 * 3. Implement getUploadSubfolder() to return the upload subfolder (e.g., 'community', 'product')
 * 4. Add validation rule: [['featuredImageFile'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg, gif, webp', 'maxSize' => 5 * 1024 * 1024]
 *
 * Example usage:
 * ```php
 * class Community extends ActiveRecord
 * {
 *     use FeaturedImageTrait;
 *
 *     protected function getFeaturedImageAttribute(): string
 *     {
 *         return 'cover_image';
 *     }
 *
 *     protected function getUploadSubfolder(): string
 *     {
 *         return 'community';
 *     }
 * }
 * ```
 */
trait FeaturedImageTrait
{
    /**
     * @var UploadedFile|null Featured image upload file
     */
    public $featuredImageFile;

    /**
     * Get the attribute name that stores the featured image path
     *
     * @return string Column name (e.g., 'featured_image', 'cover_image')
     */
    abstract protected function getFeaturedImageAttribute(): string;

    /**
     * Get the upload subfolder for this entity type
     *
     * @return string Subfolder name (e.g., 'community', 'product')
     */
    abstract protected function getUploadSubfolder(): string;

    /**
     * Get the featured image URL
     *
     * @param string $default Default image URL if no image is set
     * @return string
     */
    public function getFeaturedImageUrl(string $default = ''): string
    {
        $attribute = $this->getFeaturedImageAttribute();
        if (!empty($this->$attribute)) {
            return Yii::getAlias('@web') . '/uploads/' . $this->$attribute;
        }
        return $default;
    }

    /**
     * Get the featured image thumbnail URL
     *
     * @param string $default Default image URL if no image is set
     * @return string
     */
    public function getFeaturedImageThumbUrl(string $default = ''): string
    {
        $attribute = $this->getFeaturedImageAttribute();
        if (!empty($this->$attribute)) {
            $pathInfo = pathinfo($this->$attribute);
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
     * @return bool True on success, false on failure
     */
    public function uploadFeaturedImage(): bool
    {
        if ($this->featuredImageFile === null) {
            return true;
        }

        $uploadDir = $this->getUploadSubfolder();
        $uploadPath = Yii::getAlias('@webroot/uploads/' . $uploadDir);

        // Create directory if needed
        if (!is_dir($uploadPath)) {
            FileHelper::createDirectory($uploadPath, 0755, true);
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
        $attribute = $this->getFeaturedImageAttribute();
        if (!empty($this->$attribute)) {
            $oldPath = Yii::getAlias('@webroot/uploads/' . $this->$attribute);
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
        $this->$attribute = $relativePath;

        return true;
    }

    /**
     * Remove featured image and its thumbnail
     *
     * @return bool True on success
     */
    public function removeFeaturedImage(): bool
    {
        $attribute = $this->getFeaturedImageAttribute();
        if (empty($this->$attribute)) {
            return true;
        }

        $imagePath = Yii::getAlias('@webroot/uploads/' . $this->$attribute);
        if (file_exists($imagePath)) {
            @unlink($imagePath);
        }

        // Delete thumbnail
        $thumbPath = preg_replace('/\.([^.]+)$/', '_thumb.$1', $imagePath);
        if (file_exists($thumbPath)) {
            @unlink($thumbPath);
        }

        $this->$attribute = null;
        return true;
    }

    /**
     * Check if the model has a featured image
     *
     * @return bool
     */
    public function hasFeaturedImage(): bool
    {
        $attribute = $this->getFeaturedImageAttribute();
        return !empty($this->$attribute);
    }
}
