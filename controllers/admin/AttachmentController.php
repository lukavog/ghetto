<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\UploadedFile;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use app\helpers\AttachmentHelper;
use app\helpers\T;
use app\models\EntityAttachment;

/**
 * AttachmentController handles AJAX operations for multi-file attachments
 */
class AttachmentController extends Controller
{
    /**
     * @inheritdoc
     */
    public $layout = 'admin';

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['viewAdminPanel'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'upload' => ['POST'],
                    'update' => ['POST'],
                    'reorder' => ['POST'],
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Upload file(s) and attach to entity
     *
     * Expected POST params:
     * - entityType: Entity class name
     * - entityId: Entity ID
     * - file: Uploaded file (single file, Dropzone sends one at a time)
     *
     * @return array JSON response
     */
    public function actionUpload()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $entityType = Yii::$app->request->post('entityType');
        $entityId = Yii::$app->request->post('entityId');

        if (!$entityType || !$entityId) {
            return [
                'success' => false,
                'error' => T::t('Entity type and ID are required'),
            ];
        }

        // Check if attachments enabled for entity
        if (!AttachmentHelper::isEnabled($entityType)) {
            return [
                'success' => false,
                'error' => 'DEBUG: Attachments disabled for ' . $entityType,
            ];
        }

        // Check remaining slots
        if (!AttachmentHelper::canAttach($entityType, $entityId)) {
            $max = AttachmentHelper::getMaxFiles($entityType);
            return [
                'success' => false,
                'error' => T::t('Maximum number of files ({max}) reached', ['max' => $max]),
            ];
        }

        // Get uploaded file
        $uploadedFile = UploadedFile::getInstanceByName('file');
        if (!$uploadedFile) {
            return [
                'success' => false,
                'error' => 'DEBUG: No file received by server',
            ];
        }

        // DEBUG: Validate file separately to see exact error
        $validation = AttachmentHelper::validateFile($uploadedFile, $entityType);
        if ($validation !== true) {
            return [
                'success' => false,
                'error' => 'DEBUG Validation: ' . $validation,
            ];
        }

        // Attach file with detailed error
        $result = AttachmentHelper::attachWithError($uploadedFile, $entityType, $entityId);

        if (is_string($result)) {
            return [
                'success' => false,
                'error' => 'DEBUG Attach: ' . $result,
            ];
        }

        return [
            'success' => true,
            'attachment' => self::formatAttachment($result),
        ];
    }

    /**
     * Update attachment data (caption, description, visibility)
     *
     * @param int $id Attachment ID
     * @return array JSON response
     */
    public function actionUpdate($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $attachment = EntityAttachment::findOne($id);
        if (!$attachment) {
            return [
                'success' => false,
                'error' => T::t('Attachment not found'),
            ];
        }

        $data = [];

        if (Yii::$app->request->post('caption') !== null) {
            $data['caption'] = Yii::$app->request->post('caption');
        }
        if (Yii::$app->request->post('description') !== null) {
            $data['description'] = Yii::$app->request->post('description');
        }
        if (Yii::$app->request->post('is_public') !== null) {
            $data['is_public'] = Yii::$app->request->post('is_public');
        }

        if (empty($data)) {
            return [
                'success' => false,
                'error' => T::t('No data to update'),
            ];
        }

        if (AttachmentHelper::update($id, $data)) {
            $attachment->refresh();
            return [
                'success' => true,
                'attachment' => self::formatAttachment($attachment),
            ];
        }

        return [
            'success' => false,
            'error' => T::t('Failed to update attachment'),
        ];
    }

    /**
     * Reorder attachments
     *
     * Expected POST params:
     * - entityType: Entity class name
     * - entityId: Entity ID
     * - orderedIds: Array of attachment IDs in desired order
     *
     * @return array JSON response
     */
    public function actionReorder()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $entityType = Yii::$app->request->post('entityType');
        $entityId = Yii::$app->request->post('entityId');
        $orderedIds = Yii::$app->request->post('orderedIds', []);

        if (!$entityType || !$entityId) {
            return [
                'success' => false,
                'error' => T::t('Entity type and ID are required'),
            ];
        }

        if (!is_array($orderedIds)) {
            $orderedIds = json_decode($orderedIds, true) ?: [];
        }

        if (AttachmentHelper::reorder($entityType, $entityId, $orderedIds)) {
            return ['success' => true];
        }

        return [
            'success' => false,
            'error' => T::t('Failed to reorder attachments'),
        ];
    }

    /**
     * Delete an attachment
     *
     * @param int $id Attachment ID
     * @return array JSON response
     */
    public function actionDelete($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $deleteFile = Yii::$app->request->post('deleteFile', true);

        if (AttachmentHelper::detach($id, $deleteFile)) {
            return ['success' => true];
        }

        return [
            'success' => false,
            'error' => T::t('Failed to delete attachment'),
        ];
    }

    /**
     * Download attachment with tracking
     *
     * @param int $id Attachment ID
     * @return Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionDownload($id)
    {
        $checkPublic = Yii::$app->user->isGuest;
        $attachment = AttachmentHelper::getAttachment($id, $checkPublic);

        if (!$attachment) {
            throw new NotFoundHttpException(T::t('Attachment not found'));
        }

        if (!$attachment->fileExists()) {
            throw new NotFoundHttpException(T::t('File not found on disk'));
        }

        // Track download
        AttachmentHelper::trackDownload($id);

        // Send file
        return Yii::$app->response->sendFile(
            $attachment->file->getAbsolutePath(),
            $attachment->getOriginalName(),
            ['mimeType' => $attachment->getMimeType()]
        );
    }

    /**
     * Get attachments for entity (AJAX)
     *
     * @return array JSON response
     */
    public function actionList()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $entityType = Yii::$app->request->get('entityType');
        $entityId = Yii::$app->request->get('entityId');

        if (!$entityType || !$entityId) {
            return [
                'success' => false,
                'error' => T::t('Entity type and ID are required'),
            ];
        }

        $attachments = AttachmentHelper::getAttachments($entityType, $entityId);

        return [
            'success' => true,
            'attachments' => array_map([self::class, 'formatAttachment'], $attachments),
            'count' => count($attachments),
            'maxFiles' => AttachmentHelper::getMaxFiles($entityType),
            'remaining' => AttachmentHelper::getRemainingSlots($entityType, $entityId),
        ];
    }

    /**
     * Format attachment for JSON response
     *
     * @param EntityAttachment $attachment
     * @return array
     */
    protected static function formatAttachment($attachment)
    {
        return [
            'id' => $attachment->id,
            'fileId' => $attachment->file_id,
            'caption' => $attachment->caption,
            'description' => $attachment->description,
            'isPublic' => (bool) $attachment->is_public,
            'downloadCount' => $attachment->download_count,
            'sortOrder' => $attachment->sort_order,
            'url' => $attachment->getUrl(),
            'thumbnailUrl' => $attachment->getThumbnailUrl(100),
            'originalName' => $attachment->getOriginalName(),
            'displayName' => $attachment->getDisplayName(),
            'size' => $attachment->file ? $attachment->file->size : 0,
            'sizeFormatted' => $attachment->getSizeFormatted(),
            'extension' => $attachment->getExtension(),
            'mimeType' => $attachment->getMimeType(),
            'typeCategory' => $attachment->getTypeCategory(),
            'iconClass' => $attachment->getIconClass(),
            'isImage' => $attachment->isImage(),
        ];
    }
}
