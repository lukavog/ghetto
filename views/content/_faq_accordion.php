<?php

/**
 * FAQ Accordion View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var app\models\ContentCategory[] $categories
 * @var app\models\ContentType $contentType
 */

use yii\bootstrap5\Html;
use app\helpers\T;

// Get all FAQ items
$faqItems = $dataProvider->getModels();

// Group FAQs by category
$faqsByCategory = [];
$uncategorized = [];

foreach ($faqItems as $faq) {
    if ($faq->category_id && $faq->category) {
        $categoryId = $faq->category_id;
        if (!isset($faqsByCategory[$categoryId])) {
            $faqsByCategory[$categoryId] = [
                'category' => $faq->category,
                'items' => [],
            ];
        }
        $faqsByCategory[$categoryId]['items'][] = $faq;
    } else {
        $uncategorized[] = $faq;
    }
}

// Sort categories by sort_order
uasort($faqsByCategory, function ($a, $b) {
    return ($a['category']->sort_order ?? 0) - ($b['category']->sort_order ?? 0);
});

$accordionIndex = 0;

// Render categorized FAQs
foreach ($faqsByCategory as $categoryId => $data) {
    $category = $data['category'];
    $items = $data['items'];

    echo Html::beginTag('div', ['class' => 'faq-category mb-4']);

        // Category header
        echo Html::tag('h3', Html::encode($category->name), ['class' => 'h4 mb-3 text-primary-brand']);

        if ($category->description) {
            echo Html::tag('p', Html::encode($category->description), ['class' => 'text-muted mb-3']);
        }

        // Accordion for this category
        $accordionId = 'faq-accordion-' . $categoryId;
        echo Html::beginTag('div', ['class' => 'accordion', 'id' => $accordionId]);

            foreach ($items as $index => $faq) {
                $itemId = 'faq-item-' . $faq->id;
                $headerId = 'faq-header-' . $faq->id;
                $isFirst = ($index === 0);

                echo Html::beginTag('div', ['class' => 'accordion-item']);

                    // Header (Question)
                    echo Html::beginTag('h2', ['class' => 'accordion-header', 'id' => $headerId]);
                        echo Html::button(
                            Html::encode($faq->title),
                            [
                                'class' => 'accordion-button' . ($isFirst ? '' : ' collapsed'),
                                'type' => 'button',
                                'data-bs-toggle' => 'collapse',
                                'data-bs-target' => '#' . $itemId,
                                'aria-expanded' => $isFirst ? 'true' : 'false',
                                'aria-controls' => $itemId,
                            ]
                        );
                    echo Html::endTag('h2');

                    // Body (Answer)
                    echo Html::beginTag('div', [
                        'id' => $itemId,
                        'class' => 'accordion-collapse collapse' . ($isFirst ? ' show' : ''),
                        'aria-labelledby' => $headerId,
                        'data-bs-parent' => '#' . $accordionId,
                    ]);
                        echo Html::beginTag('div', ['class' => 'accordion-body']);
                            // Use excerpt as the answer (simpler), or render blocks if needed
                            if (!empty($faq->excerpt)) {
                                echo Html::tag('p', Html::encode($faq->excerpt), ['class' => 'mb-0']);
                            } else {
                                echo \app\helpers\ContentHelper::renderBlocks($faq);
                            }
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                echo Html::endTag('div');

                $accordionIndex++;
            }

        echo Html::endTag('div');

    echo Html::endTag('div');
}

// Render uncategorized FAQs (if any)
if (!empty($uncategorized)) {
    echo Html::beginTag('div', ['class' => 'faq-category mb-4']);

        echo Html::tag('h3', T::t('Other Questions'), ['class' => 'h4 mb-3 text-primary-brand']);

        $accordionId = 'faq-accordion-uncategorized';
        echo Html::beginTag('div', ['class' => 'accordion', 'id' => $accordionId]);

            foreach ($uncategorized as $index => $faq) {
                $itemId = 'faq-item-' . $faq->id;
                $headerId = 'faq-header-' . $faq->id;
                $isFirst = ($index === 0 && empty($faqsByCategory));

                echo Html::beginTag('div', ['class' => 'accordion-item']);

                    echo Html::beginTag('h2', ['class' => 'accordion-header', 'id' => $headerId]);
                        echo Html::button(
                            Html::encode($faq->title),
                            [
                                'class' => 'accordion-button' . ($isFirst ? '' : ' collapsed'),
                                'type' => 'button',
                                'data-bs-toggle' => 'collapse',
                                'data-bs-target' => '#' . $itemId,
                                'aria-expanded' => $isFirst ? 'true' : 'false',
                                'aria-controls' => $itemId,
                            ]
                        );
                    echo Html::endTag('h2');

                    echo Html::beginTag('div', [
                        'id' => $itemId,
                        'class' => 'accordion-collapse collapse' . ($isFirst ? ' show' : ''),
                        'aria-labelledby' => $headerId,
                        'data-bs-parent' => '#' . $accordionId,
                    ]);
                        echo Html::beginTag('div', ['class' => 'accordion-body']);
                            if (!empty($faq->excerpt)) {
                                echo Html::tag('p', Html::encode($faq->excerpt), ['class' => 'mb-0']);
                            } else {
                                echo \app\helpers\ContentHelper::renderBlocks($faq);
                            }
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                echo Html::endTag('div');
            }

        echo Html::endTag('div');

    echo Html::endTag('div');
}

// Schema.org FAQ structured data for SEO
$faqSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => [],
];

foreach ($faqItems as $faq) {
    $answer = !empty($faq->excerpt) ? $faq->excerpt : strip_tags(\app\helpers\ContentHelper::renderBlocks($faq));
    $faqSchema['mainEntity'][] = [
        '@type' => 'Question',
        'name' => $faq->title,
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $answer,
        ],
    ];
}

echo Html::tag('script', \yii\helpers\Json::htmlEncode($faqSchema), ['type' => 'application/ld+json']);
