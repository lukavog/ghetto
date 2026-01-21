<?php

/**
 * Attachments List Layout
 *
 * @var yii\web\View $this
 * @var app\models\EntityAttachment[]|array $attachments
 * @var string $title
 * @var bool $showDownloadCount
 * @var bool $groupByType
 * @var array $options
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\AttachmentHelper;

$count = $groupByType ? array_sum(array_map('count', $attachments)) : count($attachments);

echo Html::beginTag('div', $options);

    // Card container
    echo Html::beginTag('div', ['class' => 'card']);

        // Header
        echo Html::beginTag('div', ['class' => 'card-header d-flex justify-content-between align-items-center']);
            echo Html::tag('h5', T::t($title), ['class' => 'mb-0']);
            echo Html::tag('span', '(' . $count . ')', ['class' => 'attachment-count']);
        echo Html::endTag('div');

        // Body
        echo Html::beginTag('div', ['class' => 'card-body p-0']);

            if ($groupByType) {
                // Grouped by type
                $typeLabels = [
                    'image' => T::t('Images'),
                    'document' => T::t('Documents'),
                    'video' => T::t('Videos'),
                    'audio' => T::t('Audio Files'),
                ];

                foreach ($attachments as $category => $items) {
                    echo Html::tag('h6', $typeLabels[$category] ?? ucfirst($category), ['class' => 'px-3 pt-3 pb-2 mb-0 text-muted border-bottom']);

                    foreach ($items as $attachment) {
                        echo renderAttachmentItem($attachment, $showDownloadCount);
                    }
                }
            } else {
                // Flat list
                foreach ($attachments as $attachment) {
                    echo renderAttachmentItem($attachment, $showDownloadCount);
                }
            }

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');

/**
 * Render a single attachment item
 */
function renderAttachmentItem($attachment, $showDownloadCount)
{
    $html = '';

    $html .= Html::beginTag('div', ['class' => 'attachment-download-item']);

        // Icon/thumbnail
        $html .= Html::beginTag('div', ['class' => 'attachment-download-icon']);
            if ($attachment->isImage()) {
                $html .= Html::img($attachment->getThumbnailUrl(100), [
                    'alt' => Html::encode($attachment->getDisplayName()),
                    'loading' => 'lazy',
                ]);
            } else {
                $html .= Html::tag('i', '', ['class' => $attachment->getIconClass() . ' fa-2x text-muted']);
            }
        $html .= Html::endTag('div');

        // Info
        $html .= Html::beginTag('div', ['class' => 'attachment-download-info']);
            $html .= Html::tag('div', Html::encode($attachment->getDisplayName()), ['class' => 'attachment-download-name']);

            $meta = [];
            $meta[] = Html::encode($attachment->getSizeFormatted());
            $meta[] = Html::encode(strtoupper($attachment->getExtension()));

            if ($showDownloadCount && $attachment->download_count > 0) {
                $meta[] = Html::tag('i', '', ['class' => 'fas fa-download']) . ' ' . $attachment->download_count;
            }

            $html .= Html::tag('div', implode(' &middot; ', $meta), ['class' => 'attachment-download-meta']);
        $html .= Html::endTag('div');

        // Download button
        $downloadUrl = AttachmentHelper::getDownloadUrl($attachment);
        $html .= Html::a(
            Html::tag('i', '', ['class' => 'fas fa-download me-1']) . T::t('Download'),
            $downloadUrl,
            ['class' => 'btn btn-outline-primary btn-sm attachment-download-btn']
        );

    $html .= Html::endTag('div');

    return $html;
}
