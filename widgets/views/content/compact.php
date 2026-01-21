<?php

/**
 * Content Widget - Compact Layout
 *
 * Minimal layout for sidebars and tight spaces. Shows titles with optional dates.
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
                echo Html::tag('h5', Html::encode($title), ['class' => 'content-widget-title mb-0']);
            }
            if ($moreLink && $moreLinkUrl) {
                echo Html::a($moreLinkText, $moreLinkUrl, [
                    'class' => 'content-widget-more-link small',
                ]);
            }
        echo Html::endTag('div');
    }

    // Items as simple list
    echo Html::beginTag('ul', ['class' => 'content-widget-compact-list list-unstyled mb-0']);

    foreach ($items as $index => $item) {
        $itemUrl = $item->getUrl();
        $isLast = $index === count($items) - 1;

        echo Html::beginTag('li', ['class' => 'content-widget-compact-item' . ($isLast ? '' : ' mb-2 pb-2 border-bottom')]);

            // Title with link
            echo Html::beginTag('div', ['class' => 'd-flex align-items-start']);

                // Number badge (optional visual)
                echo Html::tag('span', $index + 1, [
                    'class' => 'badge bg-secondary rounded-pill me-2 flex-shrink-0',
                    'style' => 'font-size: 0.7rem; min-width: 20px;',
                ]);

                echo Html::beginTag('div', ['class' => 'flex-grow-1']);

                    // Title
                    echo Html::a(Html::encode($item->title), $itemUrl, [
                        'class' => 'text-decoration-none d-block',
                        'style' => 'line-height: 1.3;',
                    ]);

                    // Meta line
                    if ($showDate || $showReadingTime) {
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
                    }

                echo Html::endTag('div');

            echo Html::endTag('div');

        echo Html::endTag('li');
    }

    echo Html::endTag('ul');

echo Html::endTag('div');
