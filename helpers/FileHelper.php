<?php

namespace app\helpers;

use Yii;
use app\models\File;
use yii\web\UploadedFile;
use yii\helpers\FileHelper as YiiFileHelper;
use yii\helpers\Json;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * FileHelper
 *
 * Centralized file upload handling with validation, storage, and management.
 *
 * Usage:
 *   FileHelper::upload($uploadedFile, 'avatar', $userId);
 *   FileHelper::delete($fileId);
 *   FileHelper::getUrl($file);
 *   FileHelper::validateFile($uploadedFile);
 */
class FileHelper
{
    /**
     * Upload directory base path
     */
    const UPLOAD_DIR = '@webroot/uploads';

    /**
     * Upload a file with detailed error reporting (for debugging)
     *
     * @param UploadedFile $uploadedFile The uploaded file
     * @param string $type File type
     * @param int|null $userId User ID
     * @param array $options Additional options
     * @return File|string The created File model or error string on failure
     */
    public static function uploadWithError(UploadedFile $uploadedFile, $type = File::TYPE_DOCUMENT, $userId = null, $options = [])
    {
        // Validate file (unless caller already validated)
        if (empty($options['skipValidation'])) {
            $validation = self::validateFile($uploadedFile);
            if ($validation !== true) {
                return "Validation failed: {$validation}";
            }
        }

        // Determine subdirectory based on type
        $subDir = self::getSubdirectory($type);
        $uploadPath = Yii::getAlias(self::UPLOAD_DIR . '/' . $subDir);

        // Ensure directory exists
        if (!is_dir($uploadPath)) {
            try {
                YiiFileHelper::createDirectory($uploadPath, 0755, true);
            } catch (\Exception $e) {
                return "Cannot create directory {$uploadPath}: " . $e->getMessage();
            }
        }

        // Check directory is writable
        if (!is_writable($uploadPath)) {
            return "Directory not writable: {$uploadPath}";
        }

        // Generate unique filename
        $extension = strtolower($uploadedFile->extension);
        $filename = self::generateFilename($extension);
        $relativePath = $subDir . '/' . $filename;
        $absolutePath = $uploadPath . '/' . $filename;

        // Save file to disk
        if (!$uploadedFile->saveAs($absolutePath)) {
            return "Failed to save file to disk: {$absolutePath} (temp: {$uploadedFile->tempName}, error: {$uploadedFile->error})";
        }

        // Prepare metadata
        $metadata = [];
        if (self::isImageMimeType($uploadedFile->type)) {
            $imageInfo = @getimagesize($absolutePath);
            if ($imageInfo) {
                $metadata['width'] = $imageInfo[0];
                $metadata['height'] = $imageInfo[1];
            }
        }

        // Create file record
        $file = new File();
        $file->user_id = $userId ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->id);
        $file->filename = $filename;
        $file->original_name = $uploadedFile->name;
        $file->mime_type = $uploadedFile->type;
        $file->size = $uploadedFile->size;
        $file->path = $relativePath;
        $file->type = $type;
        $file->entity_type = $options['entityType'] ?? null;
        $file->entity_id = $options['entityId'] ?? null;
        $file->is_public = isset($options['isPublic']) ? ($options['isPublic'] ? 1 : 0) : 1;

        if (!empty($metadata)) {
            $file->setMetadataArray($metadata);
        }

        if (!$file->save()) {
            @unlink($absolutePath);
            return "File model save failed: " . Json::encode($file->errors);
        }

        return $file;
    }

    /**
     * Upload a file
     *
     * @param UploadedFile $uploadedFile The uploaded file
     * @param string $type File type (avatar, image, document, attachment)
     * @param int|null $userId User ID who uploaded the file
     * @param array $options Additional options:
     *   - entityType: Associated entity type
     *   - entityId: Associated entity ID
     *   - isPublic: Whether file is publicly accessible (default: true)
     *   - skipValidation: Skip file validation (use when caller already validated)
     * @return File|null The created File model or null on failure
     */
    public static function upload(UploadedFile $uploadedFile, $type = File::TYPE_DOCUMENT, $userId = null, $options = [])
    {
        // Validate file (unless caller already validated)
        if (empty($options['skipValidation'])) {
            $validation = self::validateFile($uploadedFile);
            if ($validation !== true) {
                Yii::error('File upload validation failed: ' . $validation, __METHOD__);
                return null;
            }
        }

        // Determine subdirectory based on type
        $subDir = self::getSubdirectory($type);
        $uploadPath = Yii::getAlias(self::UPLOAD_DIR . '/' . $subDir);

        // Ensure directory exists
        if (!is_dir($uploadPath)) {
            YiiFileHelper::createDirectory($uploadPath, 0755, true);
        }

        // Generate unique filename
        $extension = strtolower($uploadedFile->extension);
        $filename = self::generateFilename($extension);
        $relativePath = $subDir . '/' . $filename;
        $absolutePath = $uploadPath . '/' . $filename;

        // Save file to disk
        if (!$uploadedFile->saveAs($absolutePath)) {
            Yii::error('Failed to save file: ' . $absolutePath, __METHOD__);
            return null;
        }

        // Prepare metadata
        $metadata = [];
        if (self::isImageMimeType($uploadedFile->type)) {
            $imageInfo = @getimagesize($absolutePath);
            if ($imageInfo) {
                $metadata['width'] = $imageInfo[0];
                $metadata['height'] = $imageInfo[1];
            }
        }

        // Create file record
        $file = new File();
        $file->user_id = $userId ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->id);
        $file->filename = $filename;
        $file->original_name = $uploadedFile->name;
        $file->mime_type = $uploadedFile->type;
        $file->size = $uploadedFile->size;
        $file->path = $relativePath;
        $file->type = $type;
        $file->entity_type = $options['entityType'] ?? null;
        $file->entity_id = $options['entityId'] ?? null;
        $file->is_public = isset($options['isPublic']) ? ($options['isPublic'] ? 1 : 0) : 1;

        if (!empty($metadata)) {
            $file->setMetadataArray($metadata);
        }

        if (!$file->save()) {
            Yii::error('Failed to save file record: ' . Json::encode($file->errors), __METHOD__);
            @unlink($absolutePath);
            return null;
        }

        // Log file upload
        ActivityLogHelper::log(
            'file_uploaded',
            'file',
            $file->id,
            [
                'filename' => $file->original_name,
                'size' => $file->size,
                'type' => $file->type,
                'entity_type' => $file->entity_type,
                'entity_id' => $file->entity_id,
            ]
        );

        Yii::info("File uploaded: {$file->original_name} -> {$file->path}", __METHOD__);
        return $file;
    }

    /**
     * Delete a file by ID
     *
     * @param int $fileId
     * @return bool
     */
    public static function delete($fileId)
    {
        $file = File::findOne($fileId);
        if (!$file) {
            return false;
        }

        // Store info for logging before deletion
        $filename = $file->original_name;
        $size = $file->size;

        $result = $file->deleteWithFile();

        if ($result) {
            // Log file deletion
            ActivityLogHelper::log(
                'file_deleted',
                'file',
                $fileId,
                [
                    'filename' => $filename,
                    'size' => $size,
                ]
            );
        }

        return $result;
    }

    /**
     * Soft delete a file by ID
     *
     * @param int $fileId
     * @return bool
     */
    public static function softDelete($fileId)
    {
        $file = File::findOne($fileId);
        if (!$file) {
            return false;
        }

        return $file->softDelete();
    }

    /**
     * Get file URL
     *
     * @param File|int $file File model or ID
     * @return string|null
     */
    public static function getUrl($file)
    {
        if (is_int($file)) {
            $file = File::findOne($file);
        }

        return $file ? $file->getUrl() : null;
    }

    /**
     * Get thumbnail URL for images
     *
     * @param File|int $file File model or ID
     * @param int $width Desired width
     * @param int $height Desired height
     * @return string|null
     */
    public static function getThumbnailUrl($file, $width = 100, $height = 100)
    {
        if (is_int($file)) {
            $file = File::findOne($file);
        }

        if (!$file || !$file->isImage()) {
            return null;
        }

        // Check if thumbnail generation is enabled
        $config = self::getThumbnailConfig();
        if (!$config['enabled']) {
            return $file->getUrl();
        }

        // Find the closest size in configured sizes
        $sizes = $config['sizes'];
        $targetSize = min($width, $height);
        $closestSize = self::findClosestSize($targetSize, $sizes);

        // Generate thumbnail path
        $originalPath = Yii::getAlias('@webroot/uploads/' . $file->path);
        $thumbPath = self::getThumbnailPath($originalPath, $closestSize);

        // Generate if doesn't exist
        if (!file_exists($thumbPath)) {
            self::generateThumbnail($originalPath, $closestSize, $closestSize);
        }

        // Return URL
        $pathInfo = pathinfo($file->path);
        $thumbRelative = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_' . $closestSize . '.' . $pathInfo['extension'];
        return Yii::getAlias('@web') . '/uploads/' . $thumbRelative;
    }

    /**
     * Get thumbnail configuration from params
     *
     * @return array
     */
    public static function getThumbnailConfig()
    {
        return Yii::$app->params['fileUpload']['thumbnails'] ?? [
            'enabled' => false,
            'sizes' => [100, 200, 400],
        ];
    }

    /**
     * Find closest thumbnail size from available sizes
     *
     * @param int $target Target size
     * @param array $sizes Available sizes
     * @return int
     */
    protected static function findClosestSize($target, $sizes)
    {
        if (empty($sizes)) {
            return 200;
        }

        sort($sizes);

        // Find smallest size that's >= target
        foreach ($sizes as $size) {
            if ($size >= $target) {
                return $size;
            }
        }

        // Return largest if all are smaller
        return end($sizes);
    }

    /**
     * Get thumbnail file path for given size
     *
     * @param string $originalPath Original file path
     * @param int $size Thumbnail size
     * @return string
     */
    protected static function getThumbnailPath($originalPath, $size)
    {
        $pathInfo = pathinfo($originalPath);
        return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_' . $size . '.' . $pathInfo['extension'];
    }

    /**
     * Generate thumbnail for an image file
     *
     * @param string $sourcePath Path to source image
     * @param int $width Maximum width
     * @param int $height Maximum height
     * @param string|null $destPath Destination path (auto-generated if null)
     * @return string|false Thumbnail path on success, false on failure
     */
    public static function generateThumbnail($sourcePath, $width = 400, $height = 300, $destPath = null)
    {
        if (!extension_loaded('gd')) {
            Yii::warning('GD extension not loaded, skipping thumbnail generation', __METHOD__);
            return false;
        }

        if (!file_exists($sourcePath)) {
            return false;
        }

        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) {
            return false;
        }

        $mimeType = $imageInfo['mime'];
        $sourceWidth = $imageInfo[0];
        $sourceHeight = $imageInfo[1];

        // Create source image based on MIME type
        $sourceImage = self::createImageFromFile($sourcePath, $mimeType);
        if (!$sourceImage) {
            return false;
        }

        // Calculate dimensions maintaining aspect ratio
        $ratio = min($width / $sourceWidth, $height / $sourceHeight);
        $newWidth = (int) ($sourceWidth * $ratio);
        $newHeight = (int) ($sourceHeight * $ratio);

        // Create thumbnail canvas
        $thumbImage = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency for PNG and GIF
        if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
            imagealphablending($thumbImage, false);
            imagesavealpha($thumbImage, true);
            $transparent = imagecolorallocatealpha($thumbImage, 0, 0, 0, 127);
            imagefill($thumbImage, 0, 0, $transparent);
        }

        // Resize
        imagecopyresampled(
            $thumbImage, $sourceImage,
            0, 0, 0, 0,
            $newWidth, $newHeight,
            $sourceWidth, $sourceHeight
        );

        // Determine destination path
        if ($destPath === null) {
            $pathInfo = pathinfo($sourcePath);
            $size = min($width, $height);
            $destPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_' . $size . '.' . $pathInfo['extension'];
        }

        // Save thumbnail
        $success = self::saveImage($thumbImage, $destPath, $mimeType);

        // Clean up
        imagedestroy($sourceImage);
        imagedestroy($thumbImage);

        return $success ? $destPath : false;
    }

    /**
     * Create image resource from file based on MIME type
     *
     * @param string $filePath File path
     * @param string $mimeType MIME type
     * @return resource|false
     */
    protected static function createImageFromFile($filePath, $mimeType)
    {
        switch ($mimeType) {
            case 'image/jpeg':
                return @imagecreatefromjpeg($filePath);
            case 'image/png':
                return @imagecreatefrompng($filePath);
            case 'image/gif':
                return @imagecreatefromgif($filePath);
            case 'image/webp':
                return @imagecreatefromwebp($filePath);
            default:
                return false;
        }
    }

    /**
     * Save image resource to file based on MIME type
     *
     * @param resource $image Image resource
     * @param string $filePath Destination file path
     * @param string $mimeType MIME type
     * @param int $quality Quality (for JPEG/WebP)
     * @return bool
     */
    protected static function saveImage($image, $filePath, $mimeType, $quality = 85)
    {
        switch ($mimeType) {
            case 'image/jpeg':
                return imagejpeg($image, $filePath, $quality);
            case 'image/png':
                return imagepng($image, $filePath, 8);
            case 'image/gif':
                return imagegif($image, $filePath);
            case 'image/webp':
                return imagewebp($image, $filePath, $quality);
            default:
                return false;
        }
    }

    /**
     * Generate all configured thumbnail sizes for an image
     *
     * @param string $sourcePath Path to source image
     * @return array Array of generated thumbnail paths
     */
    public static function generateAllThumbnails($sourcePath)
    {
        $config = self::getThumbnailConfig();
        if (!$config['enabled']) {
            return [];
        }

        $generated = [];
        foreach ($config['sizes'] as $size) {
            $thumbPath = self::generateThumbnail($sourcePath, $size, $size);
            if ($thumbPath) {
                $generated[$size] = $thumbPath;
            }
        }

        return $generated;
    }

    /**
     * Validate an uploaded file
     *
     * @param UploadedFile $uploadedFile
     * @return bool|string True if valid, error message if invalid
     */
    public static function validateFile(UploadedFile $uploadedFile)
    {
        // Check if file was uploaded
        if ($uploadedFile->error !== UPLOAD_ERR_OK) {
            return T::t('File upload failed.');
        }

        // Check file size
        $maxSize = ConfigHelper::getMaxUploadSizeBytes();
        if ($uploadedFile->size > $maxSize) {
            return strtr(T::t('File is too large. Maximum size is {size} MB.'), [
                '{size}' => ConfigHelper::getMaxUploadSizeMb(),
            ]);
        }

        // Check extension
        $extension = strtolower($uploadedFile->extension);
        $allowedExtensions = ConfigHelper::getAllowedFileExtensions();
        if (!in_array($extension, $allowedExtensions)) {
            return strtr(T::t('File type not allowed. Allowed types: {types}.'), [
                '{types}' => implode(', ', $allowedExtensions),
            ]);
        }

        return true;
    }

    /**
     * Validate an image file specifically
     *
     * @param UploadedFile $uploadedFile
     * @param array $options Additional options:
     *   - minWidth: Minimum width in pixels
     *   - minHeight: Minimum height in pixels
     *   - maxWidth: Maximum width in pixels
     *   - maxHeight: Maximum height in pixels
     * @return bool|string True if valid, error message if invalid
     */
    public static function validateImage(UploadedFile $uploadedFile, $options = [])
    {
        // First do basic validation
        $basicValidation = self::validateFile($uploadedFile);
        if ($basicValidation !== true) {
            return $basicValidation;
        }

        // Check if it's an image
        if (!self::isImageMimeType($uploadedFile->type)) {
            return T::t('File must be an image.');
        }

        // Check dimensions if specified
        $imageInfo = @getimagesize($uploadedFile->tempName);
        if (!$imageInfo) {
            return T::t('Could not read image dimensions.');
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];

        if (isset($options['minWidth']) && $width < $options['minWidth']) {
            return strtr(T::t('Image width must be at least {min} pixels.'), ['{min}' => $options['minWidth']]);
        }

        if (isset($options['minHeight']) && $height < $options['minHeight']) {
            return strtr(T::t('Image height must be at least {min} pixels.'), ['{min}' => $options['minHeight']]);
        }

        if (isset($options['maxWidth']) && $width > $options['maxWidth']) {
            return strtr(T::t('Image width must not exceed {max} pixels.'), ['{max}' => $options['maxWidth']]);
        }

        if (isset($options['maxHeight']) && $height > $options['maxHeight']) {
            return strtr(T::t('Image height must not exceed {max} pixels.'), ['{max}' => $options['maxHeight']]);
        }

        return true;
    }

    /**
     * Generate a unique filename
     *
     * @param string $extension File extension
     * @return string
     */
    public static function generateFilename($extension)
    {
        return sprintf(
            '%s_%s.%s',
            date('Ymd_His'),
            bin2hex(random_bytes(8)),
            $extension
        );
    }

    /**
     * Get subdirectory for file type
     *
     * @param string $type
     * @return string
     */
    public static function getSubdirectory($type)
    {
        switch ($type) {
            case File::TYPE_AVATAR:
                return 'avatars';
            case File::TYPE_IMAGE:
                return 'images';
            case File::TYPE_ATTACHMENT:
                return 'attachments';
            case File::TYPE_DOCUMENT:
            default:
                return 'documents';
        }
    }

    /**
     * Check if MIME type is an image
     *
     * @param string $mimeType
     * @return bool
     */
    public static function isImageMimeType($mimeType)
    {
        return strpos($mimeType, 'image/') === 0;
    }

    /**
     * Get allowed extensions as array
     *
     * @return array
     */
    public static function getAllowedExtensions()
    {
        return ConfigHelper::getAllowedFileExtensions();
    }

    /**
     * Get allowed image extensions
     *
     * @return array
     */
    public static function getAllowedImageExtensions()
    {
        $allowed = self::getAllowedExtensions();
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
        return array_intersect($allowed, $imageExtensions);
    }

    /**
     * Get max upload size in bytes
     *
     * @return int
     */
    public static function getMaxUploadSize()
    {
        return ConfigHelper::getMaxUploadSizeBytes();
    }

    /**
     * Get max upload size formatted
     *
     * @return string
     */
    public static function getMaxUploadSizeFormatted()
    {
        return ConfigHelper::getMaxUploadSizeMb() . ' MB';
    }

    /**
     * Check if file uploads are enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['fileUpload'] ?? true;
    }

    /**
     * Get user's avatar file
     *
     * @param int $userId
     * @return File|null
     */
    public static function getUserAvatar($userId)
    {
        return File::byEntity('User', $userId)
            ->andWhere(['type' => File::TYPE_AVATAR])
            ->orderBy(['created_at' => SORT_DESC])
            ->one();
    }

    /**
     * Get default avatar URL
     *
     * @param string|null $username For generating initial-based avatar
     * @return string
     */
    public static function getDefaultAvatarUrl($username = null)
    {
        // Return a default avatar path or generate one
        return Yii::getAlias('@web') . '/images/default-avatar.png';
    }

    /**
     * Upload avatar for user
     *
     * @param UploadedFile $uploadedFile
     * @param int $userId
     * @return File|null
     */
    public static function uploadAvatar(UploadedFile $uploadedFile, $userId)
    {
        // Validate as image
        $validation = self::validateImage($uploadedFile, [
            'minWidth' => 50,
            'minHeight' => 50,
            'maxWidth' => 2000,
            'maxHeight' => 2000,
        ]);

        if ($validation !== true) {
            Yii::error('Avatar validation failed: ' . $validation, __METHOD__);
            return null;
        }

        // Delete old avatar
        $oldAvatar = self::getUserAvatar($userId);
        if ($oldAvatar) {
            $oldAvatar->deleteWithFile();
        }

        // Upload new avatar
        $file = self::upload($uploadedFile, File::TYPE_AVATAR, $userId, [
            'entityType' => 'User',
            'entityId' => $userId,
        ]);

        if ($file) {
            // Log avatar update (upload method already logged, but add specific context)
            ActivityLogHelper::log(
                'user_avatar_updated',
                'user',
                $userId,
                ['file_id' => $file->id]
            );

            FlashHelper::success(T::t('Avatar updated successfully.'));
        }

        return $file;
    }

    /**
     * Get files by entity
     *
     * @param string $entityType
     * @param int $entityId
     * @param string|null $type Optional file type filter
     * @return File[]
     */
    public static function getByEntity($entityType, $entityId, $type = null)
    {
        $query = File::byEntity($entityType, $entityId);

        if ($type !== null) {
            $query->andWhere(['type' => $type]);
        }

        return $query->orderBy(['created_at' => SORT_DESC])->all();
    }

    /**
     * Associate a file with an entity
     *
     * @param int $fileId
     * @param string $entityType
     * @param int $entityId
     * @return bool
     */
    public static function associate($fileId, $entityType, $entityId)
    {
        $file = File::findOne($fileId);
        if (!$file) {
            return false;
        }

        $file->entity_type = $entityType;
        $file->entity_id = $entityId;
        return $file->save(false);
    }
}
