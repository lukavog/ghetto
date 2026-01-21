<?php

/**
 * Content View (Single)
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $contentType
 * @var app\models\Content $content
 * @var app\models\Content[] $related
 * @var app\models\ContentComment[] $comments
 * @var app\models\ContentComment|null $commentForm
 */

use yii\bootstrap5\Html;
use yii\helpers\Json;
use app\helpers\T;
use app\helpers\SeoHelper;
use app\helpers\ContentHelper;
use app\widgets\AttachmentsWidget;

$this->title = $content->title;
SeoHelper::setTitle($this->title);
if ($content->excerpt) {
    SeoHelper::setDescription($content->excerpt);
}

// JSON-LD Structured Data for Article
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => Html::encode($content->title),
    'datePublished' => date('c', $content->published_at),
    'dateModified' => date('c', $content->updated_at),
    'mainEntityOfPage' => [
        '@type' => 'WebPage',
        '@id' => $content->getUrl(true),
    ],
];

// Add author
if ($content->author) {
    $jsonLd['author'] = [
        '@type' => 'Person',
        'name' => $content->author->username,
    ];
}

// Add featured image
if (!empty($content->featured_image)) {
    $jsonLd['image'] = Yii::$app->request->hostInfo . $content->getFeaturedImageUrl();
}

// Add description
if (!empty($content->excerpt)) {
    $jsonLd['description'] = Html::encode($content->excerpt);
}

// Add word count and reading time
if ($content->reading_time) {
    $jsonLd['timeRequired'] = 'PT' . $content->reading_time . 'M';
}

// Add publisher (site info)
$jsonLd['publisher'] = [
    '@type' => 'Organization',
    'name' => Yii::$app->params['siteName'] ?? Yii::$app->name,
];

// Output JSON-LD structured data
echo Html::tag('script', Json::htmlEncode($jsonLd), ['type' => 'application/ld+json']);

echo Html::beginTag('div', ['class' => 'content-view']);

    // Breadcrumb
    echo Html::beginTag('nav', ['aria-label' => 'breadcrumb', 'class' => 'mb-4']);
        echo Html::beginTag('ol', ['class' => 'breadcrumb']);
            echo Html::tag('li',
                Html::a($contentType->label, ['/content/index', 'type' => $contentType->slug]),
                ['class' => 'breadcrumb-item']
            );
            if ($content->category) {
                echo Html::tag('li',
                    Html::a(Html::encode($content->category->name), ['/content/category', 'type' => $contentType->slug, 'category' => $content->category->slug]),
                    ['class' => 'breadcrumb-item']
                );
            }
            echo Html::tag('li', Html::encode($content->title), ['class' => 'breadcrumb-item active', 'aria-current' => 'page']);
        echo Html::endTag('ol');
    echo Html::endTag('nav');

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            echo Html::beginTag('article', ['class' => 'content-article']);

                // Header
                echo Html::beginTag('header', ['class' => 'content-header mb-4']);

                    // Category
                    if ($content->category) {
                        echo Html::a(
                            Html::encode($content->category->name),
                            ['/content/category', 'type' => $contentType->slug, 'category' => $content->category->slug],
                            ['class' => 'badge bg-primary text-decoration-none mb-2']
                        );
                    }

                    // Title
                    echo Html::tag('h1', Html::encode($content->title), ['class' => 'content-title']);

                    // Meta
                    echo Html::beginTag('div', ['class' => 'content-meta d-flex flex-wrap align-items-center text-muted mb-3']);

                        // Author
                        if ($content->author) {
                            echo Html::beginTag('span', ['class' => 'me-3']);
                                echo Html::tag('i', '', ['class' => 'fas fa-user me-1']);
                                echo Html::encode($content->author->username);
                            echo Html::endTag('span');
                        }

                        // Date
                        echo Html::beginTag('span', ['class' => 'me-3']);
                            echo Html::tag('i', '', ['class' => 'fas fa-calendar me-1']);
                            echo Yii::$app->formatter->asDate($content->published_at, 'long');
                        echo Html::endTag('span');

                        // Reading time
                        if ($content->reading_time) {
                            echo Html::beginTag('span', ['class' => 'me-3']);
                                echo Html::tag('i', '', ['class' => 'fas fa-clock me-1']);
                                echo $content->getReadingTimeLabel();
                            echo Html::endTag('span');
                        }

                        // Views
                        echo Html::beginTag('span');
                            echo Html::tag('i', '', ['class' => 'fas fa-eye me-1']);
                            echo number_format($content->view_count) . ' ' . T::t('views');
                        echo Html::endTag('span');

                    echo Html::endTag('div');

                    // Featured image
                    if (!empty($content->featured_image)) {
                        echo Html::img($content->getFeaturedImageUrl(), [
                            'class' => 'img-fluid rounded mb-4',
                            'alt' => Html::encode($content->title),
                        ]);
                    }

                    // Excerpt
                    if (!empty($content->excerpt)) {
                        echo Html::tag('p', Html::encode($content->excerpt), ['class' => 'lead']);
                    }

                echo Html::endTag('header');

                // Content blocks
                echo Html::beginTag('div', ['class' => 'content-body']);
                    echo ContentHelper::renderBlocks($content);
                echo Html::endTag('div');

                // Tags
                if ($content->tags) {
                    echo Html::beginTag('footer', ['class' => 'content-footer mt-4 pt-4 border-top']);
                        echo Html::tag('strong', T::t('Tags') . ': ', ['class' => 'me-2']);
                        foreach ($content->tags as $tag) {
                            echo Html::a(
                                Html::encode($tag->name),
                                ['/content/tag', 'type' => $contentType->slug, 'tag' => $tag->slug],
                                ['class' => 'badge badge-accent text-decoration-none me-1']
                            );
                        }
                    echo Html::endTag('footer');
                }

            echo Html::endTag('article');

            // Author bio (if available)
            if ($content->author) {
                echo Html::beginTag('div', ['class' => 'author-card card mt-4']);
                    echo Html::beginTag('div', ['class' => 'card-body d-flex']);
                        echo Html::img($content->author->getAvatarUrl(), [
                            'class' => 'rounded-circle me-3',
                            'width' => 64,
                            'height' => 64,
                            'alt' => Html::encode($content->author->username),
                        ]);
                        echo Html::beginTag('div');
                            echo Html::tag('h6', Html::encode($content->author->username), ['class' => 'mb-1']);
                            echo Html::tag('small', T::t('Author'), ['class' => 'text-muted']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Attachments section
            echo AttachmentsWidget::widget([
                'entityType' => 'Content',
                'entityId' => $content->id,
                'layout' => 'list',
            ]);

            // Comments section
            if ($commentForm !== null) {
                echo $this->render('_comments', [
                    'content' => $content,
                    'comments' => $comments,
                    'commentForm' => $commentForm,
                ]);
            }

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Related content
            if (!empty($related)) {
                echo Html::beginTag('div', ['class' => 'card mb-4']);
                    echo Html::beginTag('div', ['class' => 'card-header']);
                        echo Html::tag('h5', T::t('Related Posts'), ['class' => 'mb-0 text-primary-brand']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        foreach ($related as $item) {
                            echo Html::beginTag('div', ['class' => 'related-item mb-3']);
                                if (!empty($item->featured_image)) {
                                    echo Html::a(
                                        Html::img($item->getFeaturedImageUrl(), [
                                            'class' => 'img-fluid rounded mb-2',
                                            'style' => 'max-height: 100px; object-fit: cover; width: 100%',
                                            'alt' => Html::encode($item->title),
                                        ]),
                                        ['/content/view', 'type' => $contentType->slug, 'slug' => $item->slug]
                                    );
                                }
                                echo Html::tag('h6',
                                    Html::a(Html::encode($item->title), ['/content/view', 'type' => $contentType->slug, 'slug' => $item->slug], [
                                        'class' => 'text-decoration-none text-link',
                                    ]),
                                    ['class' => 'mb-1']
                                );
                                echo Html::tag('small', Yii::$app->formatter->asDate($item->published_at), ['class' => 'text-muted']);
                            echo Html::endTag('div');
                        }
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Share buttons
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5', T::t('Share'), ['class' => 'mb-0 text-accent']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);
                    $shareUrl = urlencode($content->getUrl(true));
                    $shareTitle = urlencode($content->title);

                    echo Html::a(Html::tag('i', '', ['class' => 'fab fa-twitter']),
                        'https://twitter.com/intent/tweet?url=' . $shareUrl . '&text=' . $shareTitle,
                        ['class' => 'btn btn-outline-primary me-2', 'target' => '_blank', 'rel' => 'noopener']
                    );
                    echo Html::a(Html::tag('i', '', ['class' => 'fab fa-facebook']),
                        'https://www.facebook.com/sharer/sharer.php?u=' . $shareUrl,
                        ['class' => 'btn btn-outline-primary me-2', 'target' => '_blank', 'rel' => 'noopener']
                    );
                    echo Html::a(Html::tag('i', '', ['class' => 'fab fa-linkedin']),
                        'https://www.linkedin.com/sharing/share-offsite/?url=' . $shareUrl,
                        ['class' => 'btn btn-outline-primary', 'target' => '_blank', 'rel' => 'noopener']
                    );
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
