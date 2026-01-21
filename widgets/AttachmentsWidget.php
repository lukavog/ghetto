<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use app\helpers\AttachmentHelper;
use app\helpers\T;

/**
 * AttachmentsWidget
 *
 * Displays attachments on public view pages.
 *
 * Usage:
 * ```php
 * echo AttachmentsWidget::widget([
 *     'entityType' => 'Content',
 *     'entityId' => $model->id,
 *     'layout' => 'list', // list, grid
 * ]);
 * ```
 */
class AttachmentsWidget extends Widget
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
     * @var string Layout: list, grid
     */
    public $layout = 'list';

    /**
     * @var string Widget title
     */
    public $title = 'Attachments';

    /**
     * @var bool Show download count
     */
    public $showDownloadCount = true;

    /**
     * @var bool Group by type (images, documents, etc.)
     */
    public $groupByType = false;

    /**
     * @var array HTML options for the container
     */
    public $options = ['class' => 'attachments-widget'];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if (!$this->entityType || !$this->entityId) {
            throw new \yii\base\InvalidConfigException('entityType and entityId are required');
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Check if attachments are enabled
        if (!AttachmentHelper::isEnabled($this->entityType)) {
            return '';
        }

        // Get public attachments only
        $attachments = AttachmentHelper::getAttachments($this->entityType, $this->entityId, true);

        if (empty($attachments)) {
            return '';
        }

        // Group by type if needed
        if ($this->groupByType) {
            $grouped = [];
            foreach ($attachments as $attachment) {
                $category = $attachment->getTypeCategory();
                if (!isset($grouped[$category])) {
                    $grouped[$category] = [];
                }
                $grouped[$category][] = $attachment;
            }
            $attachments = $grouped;
        }

        // Render view
        return $this->render('attachments/' . $this->layout, [
            'attachments' => $attachments,
            'title' => T::t($this->title),
            'showDownloadCount' => $this->showDownloadCount,
            'groupByType' => $this->groupByType,
            'options' => $this->options,
        ]);
    }
}
