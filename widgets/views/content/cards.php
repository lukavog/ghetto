<?php

/**
 * Content Widget - Cards Layout (Compact)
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
$colClass = 'col-lg-' . (12 / min(max($columns, 1), 6));
$colClass .= ' col-md-6 col-sm-12';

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

    // Cards Grid
    echo Html::beginTag('div', ['class' => 'content-widget-items row']);

    foreach ($items as $item) {
        $itemUrl = $item->getUrl();

        echo Html::beginTag('div', ['class' => $colClass . ' mb-3']);

            echo Html::beginTag('div', ['class' => 'content-widget-item card card-horizontal']);

                echo Html::beginTag('div', ['class' => 'row g-0']);

                    // Image
                    if ($showImage && !empty($item->featured_image)) {
                        echo Html::beginTag('div', ['class' => 'col-4']);
                            echo Html::a(
                                Html::img($item->getFeaturedImageUrl(), [
                                    'class' => 'img-fluid rounded-start h-100',
                                    'style' => 'object-fit: cover; min-height: 100px;',
                                    'alt' => Html::encode($item->title),
                                    'loading' => 'lazy',
                                ]),
                                $itemUrl
                            );
                        echo Html::endTag('div');
                    }

                    echo Html::beginTag('div', ['class' => $showImage && !empty($item->featured_image) ? 'col-8' : 'col-12']);

                        echo Html::beginTag('div', ['class' => 'card-body py-2 px-3']);

                            // Category
                            if ($showCategory && $item->category) {
                                echo Html::a(
                                    Html::encode($item->category->name),
                                    ['/content/category', 'type' => $item->contentType->slug, 'category' => $item->category->slug],
                                    ['class' => 'badge bg-primary text-decoration-none mb-1 d-inline-block', 'style' => 'font-size: 0.65rem']
                                );
                            }

                            // Title
                            echo Html::tag('h6',
                                Html::a(Html::encode($item->title), $itemUrl, ['class' => 'text-decoration-none stretched-link']),
                                ['class' => 'card-title mb-1', 'style' => 'font-size: 0.9rem']
                            );

                            // Meta
                            echo Html::beginTag('small', ['class' => 'text-muted']);
                                $meta = [];

                                if ($showDate) {
                                    $meta[] = Yii::$app->formatter->asDate($item->published_at, 'short');
                                }

                                if ($showReadingTime && $item->reading_time) {
                                    $meta[] = $item->getReadingTimeLabel();
                                }

                                echo implode(' &middot; ', $meta);
                            echo Html::endTag('small');

                        echo Html::endTag('div');

                    echo Html::endTag('div');

                echo Html::endTag('div');

            echo Html::endTag('div');

        echo Html::endTag('div');
    }

    echo Html::endTag('div');

echo Html::endTag('div');
