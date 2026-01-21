<?php

/**
 * Content Widget - List Layout
 *
 * @var yii\web\View $this
 * @var app\models\Content[] $items
 * @var string $classes
 * @var string|null $title
 * @var bool $moreLink
 * @var string $moreLinkText
 * @var array|null $moreLinkUrl
 * @var bool $showImage
 * @var bool $showExcerpt
 * @var bool $showDate
 * @var bool $showAuthor
 * @var bool $showCategory
 * @var bool $showReadingTime
 * @var app\models\ContentType|null $contentType
 */

use yii\bootstrap5\Html;

echo Html::beginTag('div', ['class' => $classes]);

    // Header
    if ($title || $moreLink) {
        echo Html::beginTag('div', ['class' => 'content-widget-header d-flex justify-content-between align-items-center mb-3']);
            if ($title) {
                echo Html::tag('h4', Html::encode($title), ['class' => 'content-widget-title mb-0']);
            }
            if ($moreLink && $moreLinkUrl) {
                echo Html::a($moreLinkText . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-1']), $moreLinkUrl, [
                    'class' => 'content-widget-more-link',
                ]);
            }
        echo Html::endTag('div');
    }

    // Items
    echo Html::beginTag('div', ['class' => 'content-widget-items']);

    foreach ($items as $item) {
        $itemUrl = $item->getUrl();

        echo Html::beginTag('div', ['class' => 'content-widget-item d-flex mb-3']);

            // Image
            if ($showImage && !empty($item->featured_image)) {
                echo Html::beginTag('div', ['class' => 'content-widget-item-image flex-shrink-0 me-3']);
                    echo Html::a(
                        Html::img($item->getFeaturedImageUrl(), [
                            'class' => 'rounded',
                            'style' => 'width: 100px; height: 75px; object-fit: cover;',
                            'alt' => Html::encode($item->title),
                            'loading' => 'lazy',
                        ]),
                        $itemUrl
                    );
                echo Html::endTag('div');
            }

            // Content
            echo Html::beginTag('div', ['class' => 'content-widget-item-body']);

                // Category
                if ($showCategory && $item->category) {
                    echo Html::a(
                        Html::encode($item->category->name),
                        ['/content/category', 'type' => $item->contentType->slug, 'category' => $item->category->slug],
                        ['class' => 'badge bg-primary text-decoration-none mb-1 d-inline-block', 'style' => 'font-size: 0.7rem']
                    );
                }

                // Title
                echo Html::tag('h6',
                    Html::a(Html::encode($item->title), $itemUrl, ['class' => 'text-decoration-none']),
                    ['class' => 'content-widget-item-title mb-1']
                );

                // Excerpt
                if ($showExcerpt && !empty($item->excerpt)) {
                    $excerpt = mb_strlen($item->excerpt) > 80
                        ? mb_substr($item->excerpt, 0, 80) . '...'
                        : $item->excerpt;
                    echo Html::tag('p', Html::encode($excerpt), ['class' => 'content-widget-item-excerpt text-muted small mb-1']);
                }

                // Meta
                echo Html::beginTag('div', ['class' => 'content-widget-item-meta small text-muted']);
                    $meta = [];

                    if ($showDate) {
                        $meta[] = Yii::$app->formatter->asDate($item->published_at);
                    }

                    if ($showAuthor && $item->author) {
                        $meta[] = Html::encode($item->author->username);
                    }

                    if ($showReadingTime && $item->reading_time) {
                        $meta[] = $item->getReadingTimeLabel();
                    }

                    echo implode(' &middot; ', $meta);
                echo Html::endTag('div');

            echo Html::endTag('div');

        echo Html::endTag('div');
    }

    echo Html::endTag('div');

echo Html::endTag('div');
