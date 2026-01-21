<?php

namespace app\widgets\admin;

use Yii;
use yii\base\Widget;
use yii\bootstrap5\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use app\helpers\T;
use app\helpers\AttachmentHelper;
use app\assets\AttachmentAsset;

/**
 * AttachmentsCard Widget
 *
 * Admin widget for managing file attachments with drag-drop upload and reordering.
 *
 * Usage:
 * ```php
 * // For existing records only
 * if (!$model->isNewRecord) {
 *     echo AttachmentsCard::widget([
 *         'entityType' => 'Content',
 *         'entityId' => $model->id,
 *     ]);
 * }
 * ```
 */
class AttachmentsCard extends Widget
{
    /**
     * @var string Entity type (Content, ContentEvent, etc.)
     */
    public $entityType;

    /**
     * @var int Entity ID
     */
    public $entityId;

    /**
     * @var string Card title
     */
    public $title = 'Attachments';

    /**
     * @var string Card icon
     */
    public $icon = 'fas fa-paperclip';

    /**
     * @var array Additional card options
     */
    public $options = ['class' => 'card mb-4 attachment-card'];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if (!$this->entityType) {
            throw new \yii\base\InvalidConfigException('entityType is required');
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Check if entity ID is set (required for attachments)
        if (!$this->entityId) {
            return $this->renderSaveFirst();
        }

        // Check if attachments are enabled for this entity
        if (!AttachmentHelper::isEnabled($this->entityType)) {
            return '';
        }

        // Register assets
        AttachmentAsset::register($this->getView());

        // Get configuration
        $config = AttachmentHelper::getConfig($this->entityType);
        $attachments = AttachmentHelper::getAttachments($this->entityType, $this->entityId);

        // Generate unique container ID
        $containerId = 'attachments-' . $this->getId();

        // Render widget
        $html = $this->renderCard($containerId, $config, $attachments);

        // Register JavaScript
        $this->registerJs($containerId, $config, $attachments);

        return $html;
    }

    /**
     * Render the card
     */
    protected function renderCard($containerId, $config, $attachments)
    {
        $html = '';

        $html .= Html::beginTag('div', array_merge($this->options, ['id' => $containerId]));

            // Header
            $html .= Html::beginTag('div', ['class' => 'card-header d-flex justify-content-between align-items-center']);
                $html .= Html::tag('h5',
                    Html::tag('i', '', ['class' => $this->icon . ' me-2']) . T::t($this->title),
                    ['class' => 'mb-0']
                );
                $html .= Html::tag('span', '', ['class' => 'attachment-counter badge bg-secondary']);
            $html .= Html::endTag('div');

            // Body
            $html .= Html::beginTag('div', ['class' => 'card-body']);

                // Dropzone area (no "dropzone" class to prevent auto-discover)
                $html .= Html::beginTag('div', ['class' => 'attachment-dropzone mb-3']);
                $html .= Html::endTag('div');

                // Hint
                $html .= Html::tag('div',
                    T::t('Allowed: {types}. Max: {size}', [
                        'types' => AttachmentHelper::getAllowedExtensionsFormatted($this->entityType),
                        'size' => AttachmentHelper::getMaxFileSizeFormatted($this->entityType),
                    ]),
                    ['class' => 'attachment-hint mb-3']
                );

                // Attachment list
                $html .= Html::beginTag('div', ['class' => 'attachment-list']);
                $html .= Html::endTag('div');

            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Render "save first" message for new records
     */
    protected function renderSaveFirst()
    {
        $html = '';

        $html .= Html::beginTag('div', $this->options);
            $html .= Html::beginTag('div', ['class' => 'card-header']);
                $html .= Html::tag('h5',
                    Html::tag('i', '', ['class' => $this->icon . ' me-2']) . T::t($this->title),
                    ['class' => 'mb-0']
                );
            $html .= Html::endTag('div');
            $html .= Html::beginTag('div', ['class' => 'card-body']);
                $html .= Html::tag('p', T::t('Save the record first to add attachments.'), ['class' => 'text-muted mb-0']);
            $html .= Html::endTag('div');
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Register JavaScript initialization
     */
    protected function registerJs($containerId, $config, $attachments)
    {
        // Prepare attachment data for JS
        $attachmentsData = [];
        foreach ($attachments as $attachment) {
            $attachmentsData[] = [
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

        $jsConfig = Json::encode([
            'containerId' => $containerId,
            'entityType' => $this->entityType,
            'entityId' => $this->entityId,
            'uploadUrl' => Url::to(['admin/attachment/upload']),
            'updateUrl' => Url::to(['admin/attachment/update']),
            'reorderUrl' => Url::to(['admin/attachment/reorder']),
            'deleteUrl' => Url::to(['admin/attachment/delete']),
            'maxFiles' => $config['maxFiles'],
            'maxFileSize' => $config['maxFileSize'],
            'allowedExtensions' => AttachmentHelper::getAllowedExtensionsFormatted($this->entityType),
            'existingFiles' => $attachmentsData,
        ]);

        $js = "AttachmentManager.init({$jsConfig});";

        $this->getView()->registerJs($js);
    }
}
