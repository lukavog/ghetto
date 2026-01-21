<?php

/**
 * Attachments Grid Layout (for images)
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

// Separate images and other files
$images = [];
$files = [];

if ($groupByType) {
    $images = $attachments['image'] ?? [];
    unset($attachments['image']);
    foreach ($attachments as $items) {
        $files = array_merge($files, $items);
    }
} else {
    foreach ($attachments as $attachment) {
        if ($attachment->isImage()) {
            $images[] = $attachment;
        } else {
            $files[] = $attachment;
        }
    }
}

echo Html::beginTag('div', $options);

    // Images grid (if any)
    if (!empty($images)) {
        echo Html::beginTag('div', ['class' => 'card mb-3']);
            echo Html::beginTag('div', ['class' => 'card-header']);
                echo Html::tag('h5', T::t('Gallery'), ['class' => 'mb-0']);
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'attachments-grid']);
                foreach ($images as $attachment) {
                    echo Html::beginTag('a', [
                        'href' => $attachment->getUrl(),
                        'class' => 'attachment-grid-item',
                        'data-fancybox' => 'gallery',
                        'data-caption' => Html::encode($attachment->getDisplayName()),
                    ]);
                        echo Html::img($attachment->getThumbnailUrl(400), [
                            'alt' => Html::encode($attachment->getDisplayName()),
                            'loading' => 'lazy',
                        ]);
                        echo Html::beginTag('div', ['class' => 'attachment-grid-overlay']);
                            echo Html::encode($attachment->getDisplayName());
                        echo Html::endTag('div');
                    echo Html::endTag('a');
                }
            echo Html::endTag('div');
        echo Html::endTag('div');
    }

    // Files list (if any)
    if (!empty($files)) {
        echo Html::beginTag('div', ['class' => 'card']);
            echo Html::beginTag('div', ['class' => 'card-header']);
                echo Html::tag('h5', T::t('Files'), ['class' => 'mb-0']);
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'card-body p-0']);
                foreach ($files as $attachment) {
                    echo Html::beginTag('div', ['class' => 'attachment-download-item']);

                        // Icon
                        echo Html::beginTag('div', ['class' => 'attachment-download-icon']);
                            echo Html::tag('i', '', ['class' => $attachment->getIconClass() . ' fa-2x text-muted']);
                        echo Html::endTag('div');

                        // Info
                        echo Html::beginTag('div', ['class' => 'attachment-download-info']);
                            echo Html::tag('div', Html::encode($attachment->getDisplayName()), ['class' => 'attachment-download-name']);

                            $meta = [];
                            $meta[] = Html::encode($attachment->getSizeFormatted());
                            $meta[] = Html::encode(strtoupper($attachment->getExtension()));

                            if ($showDownloadCount && $attachment->download_count > 0) {
                                $meta[] = Html::tag('i', '', ['class' => 'fas fa-download']) . ' ' . $attachment->download_count;
                            }

                            echo Html::tag('div', implode(' &middot; ', $meta), ['class' => 'attachment-download-meta']);
                        echo Html::endTag('div');

                        // Download button
                        $downloadUrl = AttachmentHelper::getDownloadUrl($attachment);
                        echo Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-download me-1']) . T::t('Download'),
                            $downloadUrl,
                            ['class' => 'btn btn-outline-primary btn-sm attachment-download-btn']
                        );

                    echo Html::endTag('div');
                }
            echo Html::endTag('div');
        echo Html::endTag('div');
    }

echo Html::endTag('div');
