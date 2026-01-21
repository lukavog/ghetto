<?php

namespace app\helpers;

use Yii;
use app\models\File;
use app\models\EntityAttachment;
use yii\web\UploadedFile;
use yii\helpers\Json;

/**
 * AttachmentHelper
 *
 * Multi-file attachment system with per-entity configuration.
 * Wraps FileHelper for actual file operations, adds attachment-specific functionality.
 *
 * Usage:
 *   AttachmentHelper::attach($uploadedFile, 'Content', $contentId);
 *   AttachmentHelper::getAttachments('Content', $contentId);
 *   AttachmentHelper::detach($attachmentId);
 *   AttachmentHelper::reorder('Content', $contentId, [3, 1, 2]);
 */
class AttachmentHelper
{
    /**
     * Check if attachments feature is enabled
     *
     * @param string|null $entityType Entity type to check (null for global)
     * @return bool
     */
    public static function isEnabled($entityType = null)
    {
        // Check if file upload feature is enabled
        if (!(Yii::$app->params['features']['fileUpload'] ?? false)) {
            return false;
        }

        $config = Yii::$app->params['attachments'] ?? [];

        // Check global enabled flag
        $globalEnabled = ConfigHelper::get('attachments_enabled', $config['enabled'] ?? true);
        if (!$globalEnabled) {
            return false;
        }

        // Check entity-specific enabled flag
        if ($entityType !== null) {
            $entityConfig = $config['entities'][$entityType] ?? [];
            $entityKey = 'attachments_' . strtolower($entityType) . '_enabled';
            return ConfigHelper::get($entityKey, $entityConfig['enabled'] ?? true);
        }

        return true;
    }

    /**
     * Get configuration for an entity type
     *
     * Merges: defaults < entity config < DB overrides
     *
     * @param string $entityType Entity class name
     * @return array Configuration array with: enabled, maxFiles, maxFileSize, allowedExtensions
     */
    public static function getConfig($entityType)
    {
        $config = Yii::$app->params['attachments'] ?? [];
        $defaults = $config['defaults'] ?? [];
        $entityConfig = $config['entities'][$entityType] ?? [];

        $entityKeyPrefix = 'attachments_' . strtolower($entityType) . '_';

        return [
            'enabled' => ConfigHelper::get($entityKeyPrefix . 'enabled', $entityConfig['enabled'] ?? true),
            'maxFiles' => ConfigHelper::get($entityKeyPrefix . 'max_files', $entityConfig['maxFiles'] ?? $defaults['maxFiles'] ?? 20),
            'maxFileSize' => ConfigHelper::get($entityKeyPrefix . 'max_file_size', $entityConfig['maxFileSize'] ?? $defaults['maxFileSize'] ?? 10),
            'allowedExtensions' => self::resolveAllowedExtensions($entityType),
            'defaultPublic' => ConfigHelper::get('attachments_default_public', $config['defaultPublic'] ?? true),
            'trackDownloads' => ConfigHelper::get('attachments_track_downloads', $config['trackDownloads'] ?? true),
        ];
    }

    /**
     * Resolve allowed extensions for an entity type
     *
     * @param string $entityType
     * @return array Flat array of allowed extensions
     */
    public static function resolveAllowedExtensions($entityType)
    {
        $config = Yii::$app->params['attachments'] ?? [];
        $defaults = $config['defaults']['allowedExtensions'] ?? [];
        $entityConfig = $config['entities'][$entityType] ?? [];
        $entityExtensions = $entityConfig['allowedExtensions'] ?? null;

        // null = use all defaults
        if ($entityExtensions === null) {
            return self::flattenExtensions($defaults);
        }

        // Array of category names like ['image', 'document']
        if (is_array($entityExtensions) && isset($defaults[reset($entityExtensions)])) {
            $result = [];
            foreach ($entityExtensions as $category) {
                if (isset($defaults[$category])) {
                    $result = array_merge($result, $defaults[$category]);
                }
            }
            return $result;
        }

        // Direct array of extensions like ['pdf', 'jpg']
        return $entityExtensions;
    }

    /**
     * Flatten extension categories to single array
     *
     * @param array $categories ['image' => ['jpg', 'png'], 'document' => ['pdf']]
     * @return array ['jpg', 'png', 'pdf']
     */
    protected static function flattenExtensions($categories)
    {
        $result = [];
        foreach ($categories as $exts) {
            if (is_array($exts)) {
                $result = array_merge($result, $exts);
            }
        }
        return array_unique($result);
    }

    /**
     * Get allowed extensions as formatted string
     *
     * @param string $entityType
     * @return string "jpg, png, pdf, ..."
     */
    public static function getAllowedExtensionsFormatted($entityType)
    {
        $extensions = self::resolveAllowedExtensions($entityType);
        return implode(', ', $extensions);
    }

    /**
     * Get max files allowed for entity type
     *
     * @param string $entityType
     * @return int
     */
    public static function getMaxFiles($entityType)
    {
        $config = self::getConfig($entityType);
        return $config['maxFiles'];
    }

    /**
     * Get max file size for entity type (in MB)
     *
     * @param string $entityType
     * @return int
     */
    public static function getMaxFileSize($entityType)
    {
        $config = self::getConfig($entityType);
        return $config['maxFileSize'];
    }

    /**
     * Get max file size in bytes
     *
     * @param string $entityType
     * @return int
     */
    public static function getMaxFileSizeBytes($entityType)
    {
        return self::getMaxFileSize($entityType) * 1024 * 1024;
    }

    /**
     * Get max file size formatted
     *
     * @param string $entityType
     * @return string "10 MB"
     */
    public static function getMaxFileSizeFormatted($entityType)
    {
        return self::getMaxFileSize($entityType) . ' MB';
    }

    /**
     * Attach a file to an entity (returns error string on failure for debugging)
     *
     * @param UploadedFile $uploadedFile The uploaded file
     * @param string $entityType Entity class name
     * @param int $entityId Entity ID
     * @param array $options Additional options
     * @return EntityAttachment|string The created attachment or error string on failure
     */
    public static function attachWithError(UploadedFile $uploadedFile, $entityType, $entityId, $options = [])
    {
        // Check if enabled for entity
        if (!self::isEnabled($entityType)) {
            return "Attachments disabled for entity type: {$entityType}";
        }

        // Validate file
        $validation = self::validateFile($uploadedFile, $entityType);
        if ($validation !== true) {
            return "Validation failed: {$validation}";
        }

        // Check max files limit
        if (!self::canAttach($entityType, $entityId)) {
            return "Max files limit reached for {$entityType}:{$entityId}";
        }

        // Upload file using FileHelper (skip validation since we already validated)
        $file = FileHelper::uploadWithError($uploadedFile, File::TYPE_ATTACHMENT, null, [
            'entityType' => $entityType,
            'entityId' => $entityId,
            'isPublic' => $options['isPublic'] ?? self::getConfig($entityType)['defaultPublic'],
            'skipValidation' => true,
        ]);

        if (is_string($file)) {
            return "FileHelper: " . $file;
        }

        // Create attachment record
        $attachment = new EntityAttachment();
        $attachment->file_id = $file->id;
        $attachment->entity_type = $entityType;
        $attachment->entity_id = $entityId;
        $attachment->caption = $options['caption'] ?? null;
        $attachment->description = $options['description'] ?? null;
        $attachment->is_public = $options['isPublic'] ?? (self::getConfig($entityType)['defaultPublic'] ? 1 : 0);
        $attachment->sort_order = EntityAttachment::getNextSortOrder($entityType, $entityId);

        if (!$attachment->save()) {
            $errors = json_encode($attachment->errors);
            // Clean up the file
            FileHelper::delete($file->id);
            return "EntityAttachment save failed: {$errors}";
        }

        return $attachment;
    }

    /**
     * Attach a file to an entity
     *
     * @param UploadedFile $uploadedFile The uploaded file
     * @param string $entityType Entity class name
     * @param int $entityId Entity ID
     * @param array $options Additional options:
     *   - caption: Attachment caption
     *   - description: Attachment description
     *   - isPublic: Whether publicly downloadable (default from config)
     * @return EntityAttachment|null The created attachment or null on failure
     */
    public static function attach(UploadedFile $uploadedFile, $entityType, $entityId, $options = [])
    {
        // Check if enabled for entity
        if (!self::isEnabled($entityType)) {
            Yii::error("Attachments disabled for entity type: {$entityType}", __METHOD__);
            return null;
        }

        // Validate file
        $validation = self::validateFile($uploadedFile, $entityType);
        if ($validation !== true) {
            Yii::error("Attachment validation failed: {$validation}", __METHOD__);
            return null;
        }

        // Check max files limit
        if (!self::canAttach($entityType, $entityId)) {
            Yii::error("Max files limit reached for {$entityType}:{$entityId}", __METHOD__);
            return null;
        }

        // Upload file using FileHelper (skip validation since we already validated)
        $file = FileHelper::upload($uploadedFile, File::TYPE_ATTACHMENT, null, [
            'entityType' => $entityType,
            'entityId' => $entityId,
            'isPublic' => $options['isPublic'] ?? self::getConfig($entityType)['defaultPublic'],
            'skipValidation' => true,
        ]);

        if (!$file) {
            Yii::error("FileHelper::upload failed for {$uploadedFile->name}", __METHOD__);
            return null;
        }

        // Create attachment record
        $attachment = new EntityAttachment();
        $attachment->file_id = $file->id;
        $attachment->entity_type = $entityType;
        $attachment->entity_id = $entityId;
        $attachment->caption = $options['caption'] ?? null;
        $attachment->description = $options['description'] ?? null;
        $attachment->is_public = $options['isPublic'] ?? (self::getConfig($entityType)['defaultPublic'] ? 1 : 0);
        $attachment->sort_order = EntityAttachment::getNextSortOrder($entityType, $entityId);

        if (!$attachment->save()) {
            Yii::error('Failed to save attachment: ' . Json::encode($attachment->errors), __METHOD__);
            // Clean up the file
            FileHelper::delete($file->id);
            return null;
        }

        Yii::info("Attachment created: {$file->original_name} -> {$entityType}:{$entityId}", __METHOD__);
        return $attachment;
    }

    /**
     * Get attachments for an entity
     *
     * @param string $entityType Entity class name
     * @param int $entityId Entity ID
     * @param bool $publicOnly Only return public attachments
     * @return EntityAttachment[]
     */
    public static function getAttachments($entityType, $entityId, $publicOnly = false)
    {
        $query = EntityAttachment::byEntity($entityType, $entityId);

        if ($publicOnly) {
            $query->andWhere(['is_public' => 1]);
        }

        return $query->with('file')->all();
    }

    /**
     * Get attachment count for an entity
     *
     * @param string $entityType
     * @param int $entityId
     * @return int
     */
    public static function getAttachmentCount($entityType, $entityId)
    {
        return EntityAttachment::find()
            ->where(['entity_type' => $entityType, 'entity_id' => $entityId])
            ->count();
    }

    /**
     * Check if more attachments can be added
     *
     * @param string $entityType
     * @param int $entityId
     * @return bool
     */
    public static function canAttach($entityType, $entityId)
    {
        $maxFiles = self::getMaxFiles($entityType);
        $currentCount = self::getAttachmentCount($entityType, $entityId);
        return $currentCount < $maxFiles;
    }

    /**
     * Get remaining slots for attachments
     *
     * @param string $entityType
     * @param int $entityId
     * @return int
     */
    public static function getRemainingSlots($entityType, $entityId)
    {
        $maxFiles = self::getMaxFiles($entityType);
        $currentCount = self::getAttachmentCount($entityType, $entityId);
        return max(0, $maxFiles - $currentCount);
    }

    /**
     * Update attachment data
     *
     * @param int $attachmentId
     * @param array $data Updatable fields: caption, description, is_public
     * @return bool
     */
    public static function update($attachmentId, $data)
    {
        $attachment = EntityAttachment::findOne($attachmentId);
        if (!$attachment) {
            return false;
        }

        if (isset($data['caption'])) {
            $attachment->caption = $data['caption'];
        }
        if (isset($data['description'])) {
            $attachment->description = $data['description'];
        }
        if (isset($data['is_public'])) {
            $attachment->is_public = $data['is_public'] ? 1 : 0;
        }

        return $attachment->save();
    }

    /**
     * Reorder attachments for an entity
     *
     * @param string $entityType
     * @param int $entityId
     * @param array $orderedIds Array of attachment IDs in desired order
     * @return bool
     */
    public static function reorder($entityType, $entityId, array $orderedIds)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $sortOrder = 0;
            foreach ($orderedIds as $attachmentId) {
                $attachment = EntityAttachment::findOne([
                    'id' => $attachmentId,
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                ]);

                if ($attachment) {
                    $attachment->sort_order = $sortOrder;
                    $attachment->save(false, ['sort_order', 'updated_at']);
                    $sortOrder++;
                }
            }

            $transaction->commit();
            return true;
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Reorder failed: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Detach (remove) an attachment
     *
     * @param int $attachmentId
     * @param bool $deleteFile Also delete the underlying file
     * @return bool
     */
    public static function detach($attachmentId, $deleteFile = true)
    {
        $attachment = EntityAttachment::findOne($attachmentId);
        if (!$attachment) {
            return false;
        }

        $fileId = $attachment->file_id;

        if (!$attachment->delete()) {
            return false;
        }

        // Optionally delete the file
        if ($deleteFile && $fileId) {
            FileHelper::delete($fileId);
        }

        Yii::info("Attachment detached: {$attachmentId}", __METHOD__);
        return true;
    }

    /**
     * Detach all attachments for an entity
     *
     * @param string $entityType
     * @param int $entityId
     * @param bool $deleteFiles Also delete the underlying files
     * @return int Number of attachments removed
     */
    public static function detachAll($entityType, $entityId, $deleteFiles = true)
    {
        $attachments = self::getAttachments($entityType, $entityId);
        $count = 0;

        foreach ($attachments as $attachment) {
            if (self::detach($attachment->id, $deleteFiles)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Track a download
     *
     * @param int $attachmentId
     * @return bool
     */
    public static function trackDownload($attachmentId)
    {
        $config = Yii::$app->params['attachments'] ?? [];
        if (!ConfigHelper::get('attachments_track_downloads', $config['trackDownloads'] ?? true)) {
            return true;
        }

        $attachment = EntityAttachment::findOne($attachmentId);
        if (!$attachment) {
            return false;
        }

        return $attachment->incrementDownloadCount();
    }

    /**
     * Get download URL for an attachment
     *
     * @param EntityAttachment|int $attachment Attachment model or ID
     * @return string|null
     */
    public static function getDownloadUrl($attachment)
    {
        if (is_int($attachment)) {
            $attachment = EntityAttachment::findOne($attachment);
        }

        if (!$attachment) {
            return null;
        }

        return Yii::$app->urlManager->createUrl(['admin/attachment/download', 'id' => $attachment->id]);
    }

    /**
     * Validate a file for attachment
     *
     * @param UploadedFile $file
     * @param string $entityType
     * @return true|string True if valid, error message if not
     */
    public static function validateFile(UploadedFile $file, $entityType)
    {
        // Basic validation
        if ($file->error !== UPLOAD_ERR_OK) {
            return 'Upload error: ' . $file->error;
        }

        // Check extension
        $allowedExtensions = self::resolveAllowedExtensions($entityType);
        $extension = strtolower($file->extension);

        if (!in_array($extension, $allowedExtensions)) {
            return 'File type not allowed. Allowed: ' . implode(', ', $allowedExtensions);
        }

        // Check file size
        $maxSize = self::getMaxFileSizeBytes($entityType);
        if ($file->size > $maxSize) {
            return 'File too large. Maximum: ' . self::getMaxFileSizeFormatted($entityType);
        }

        return true;
    }

    /**
     * Get attachment by ID with permission check
     *
     * @param int $attachmentId
     * @param bool $checkPublic Check is_public flag
     * @return EntityAttachment|null
     */
    public static function getAttachment($attachmentId, $checkPublic = false)
    {
        $attachment = EntityAttachment::findOne($attachmentId);

        if (!$attachment) {
            return null;
        }

        if ($checkPublic && !$attachment->is_public) {
            // Check if user can access
            if (Yii::$app->user->isGuest) {
                return null;
            }
            // Additional permission checks could go here
        }

        return $attachment;
    }

    /**
     * Get entity type options for dropdowns
     *
     * @return array
     */
    public static function getEntityTypeOptions()
    {
        $config = Yii::$app->params['attachments']['entities'] ?? [];
        $options = [];

        foreach ($config as $entityType => $entityConfig) {
            if ($entityConfig['enabled'] ?? true) {
                $options[$entityType] = $entityType;
            }
        }

        return $options;
    }
}
