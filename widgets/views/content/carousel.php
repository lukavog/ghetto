<?php

/**
 * Content Widget - Carousel Layout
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

$carouselId = 'content-carousel-' . uniqid();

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

    // Carousel
    echo Html::beginTag('div', [
        'id' => $carouselId,
        'class' => 'carousel slide content-widget-carousel',
        'data-bs-ride' => 'carousel',
    ]);

        // Indicators
        echo Html::beginTag('div', ['class' => 'carousel-indicators']);
        foreach ($items as $index => $item) {
            echo Html::tag('button', '', [
                'type' => 'button',
                'data-bs-target' => '#' . $carouselId,
                'data-bs-slide-to' => $index,
                'class' => $index === 0 ? 'active' : '',
                'aria-current' => $index === 0 ? 'true' : null,
            ]);
        }
        echo Html::endTag('div');

        // Slides
        echo Html::beginTag('div', ['class' => 'carousel-inner']);
        foreach ($items as $index => $item) {
            $itemUrl = $item->getUrl();
            $isActive = $index === 0;

            echo Html::beginTag('div', ['class' => 'carousel-item' . ($isActive ? ' active' : '')]);

                // Background image
                if ($showImage && !empty($item->featured_image)) {
                    echo Html::img($item->getFeaturedImageUrl(), [
                        'class' => 'd-block w-100',
                        'style' => 'height: 400px; object-fit: cover;',
                        'alt' => Html::encode($item->title),
                    ]);
                } else {
                    // Placeholder if no image
                    echo Html::tag('div', '', [
                        'class' => 'd-block w-100 bg-secondary',
                        'style' => 'height: 400px;',
                    ]);
                }

                // Caption
                echo Html::beginTag('div', ['class' => 'carousel-caption d-none d-md-block']);

                    // Category
                    if ($showCategory && $item->category) {
                        echo Html::tag('span',
                            Html::encode($item->category->name),
                            ['class' => 'badge bg-primary mb-2']
                        );
                    }

                    // Title
                    echo Html::tag('h5',
                        Html::a(Html::encode($item->title), $itemUrl, ['class' => 'text-white text-decoration-none']),
                        ['class' => 'mb-2']
                    );

                    // Excerpt
                    if ($showExcerpt && !empty($item->excerpt)) {
                        $excerpt = mb_strlen($item->excerpt) > 120
                            ? mb_substr($item->excerpt, 0, 120) . '...'
                            : $item->excerpt;
                        echo Html::tag('p', Html::encode($excerpt), ['class' => 'mb-2']);
                    }

                    // Meta
                    echo Html::beginTag('small');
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
                    echo Html::endTag('small');

                echo Html::endTag('div');

            echo Html::endTag('div');
        }
        echo Html::endTag('div');

        // Controls
        echo Html::a(
            Html::tag('span', '', ['class' => 'carousel-control-prev-icon', 'aria-hidden' => 'true']) .
            Html::tag('span', 'Previous', ['class' => 'visually-hidden']),
            '#' . $carouselId,
            ['class' => 'carousel-control-prev', 'role' => 'button', 'data-bs-slide' => 'prev']
        );
        echo Html::a(
            Html::tag('span', '', ['class' => 'carousel-control-next-icon', 'aria-hidden' => 'true']) .
            Html::tag('span', 'Next', ['class' => 'visually-hidden']),
            '#' . $carouselId,
            ['class' => 'carousel-control-next', 'role' => 'button', 'data-bs-slide' => 'next']
        );

    echo Html::endTag('div');

echo Html::endTag('div');
