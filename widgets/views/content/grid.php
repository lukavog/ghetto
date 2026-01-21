<?php

/**
 * Content Widget - Grid Layout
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
 * @var int $columns
 * @var app\models\ContentType|null $contentType
 */

use yii\bootstrap5\Html;

// Calculate column class based on number of columns
$colClass = 'col-md-' . (12 / min(max($columns, 1), 6));
$colClass .= ' col-sm-6';

echo Html::beginTag('div', ['class' => $classes]);

    // Header
    if ($title || $moreLink) {
        echo Html::beginTag('div', ['class' => 'content-widget-header d-flex justify-content-between align-items-center mb-4']);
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

    // Grid
    echo Html::beginTag('div', ['class' => 'content-widget-items row']);

    foreach ($items as $item) {
        $itemUrl = $item->getUrl();

        echo Html::beginTag('div', ['class' => $colClass . ' mb-4']);

            echo Html::beginTag('div', ['class' => 'content-widget-item card h-100']);

                // Image
                if ($showImage && !empty($item->featured_image)) {
                    echo Html::a(
                        Html::img($item->getFeaturedImageUrl(), [
                            'class' => 'card-img-top',
                            'style' => 'height: 160px; object-fit: cover;',
                            'alt' => Html::encode($item->title),
                            'loading' => 'lazy',
                        ]),
                        $itemUrl
                    );
                }

                echo Html::beginTag('div', ['class' => 'card-body']);

                    // Category
                    if ($showCategory && $item->category) {
                        echo Html::a(
                            Html::encode($item->category->name),
                            ['/content/category', 'type' => $item->contentType->slug, 'category' => $item->category->slug],
                            ['class' => 'badge bg-primary text-decoration-none mb-2 d-inline-block']
                        );
                    }

                    // Title
                    echo Html::tag('h6',
                        Html::a(Html::encode($item->title), $itemUrl, ['class' => 'text-decoration-none stretched-link']),
                        ['class' => 'card-title']
                    );

                    // Excerpt
                    if ($showExcerpt && !empty($item->excerpt)) {
                        $excerpt = mb_strlen($item->excerpt) > 100
                            ? mb_substr($item->excerpt, 0, 100) . '...'
                            : $item->excerpt;
                        echo Html::tag('p', Html::encode($excerpt), ['class' => 'card-text text-muted small']);
                    }

                echo Html::endTag('div');

                // Footer with meta
                echo Html::beginTag('div', ['class' => 'card-footer bg-transparent border-0 pt-0']);
                    echo Html::beginTag('small', ['class' => 'text-muted']);
                        $meta = [];

                        if ($showDate) {
                            $meta[] = Html::tag('i', '', ['class' => 'fas fa-calendar me-1']) . Yii::$app->formatter->asDate($item->published_at);
                        }

                        if ($showAuthor && $item->author) {
                            $meta[] = Html::tag('i', '', ['class' => 'fas fa-user me-1']) . Html::encode($item->author->username);
                        }

                        if ($showReadingTime && $item->reading_time) {
                            $meta[] = Html::tag('i', '', ['class' => 'fas fa-clock me-1']) . $item->getReadingTimeLabel();
                        }

                        echo implode(' &middot; ', $meta);
                    echo Html::endTag('small');
                echo Html::endTag('div');

            echo Html::endTag('div');

        echo Html::endTag('div');
    }

    echo Html::endTag('div');

echo Html::endTag('div');
