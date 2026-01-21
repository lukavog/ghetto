<?php

/**
 * Content Item Partial
 *
 * @var yii\web\View $this
 * @var app\models\Content $model
 * @var app\models\ContentType $contentType
 */

use yii\bootstrap5\Html;
use app\helpers\T;

echo Html::beginTag('article', ['class' => 'content-item card mb-4']);

    // Featured image
    if (!empty($model->featured_image)) {
        echo Html::beginTag('div', ['class' => 'content-item-image']);
            echo Html::a(
                Html::img($model->getFeaturedImageUrl(), [
                    'class' => 'card-img-top',
                    'alt' => Html::encode($model->title),
                    'loading' => 'lazy',
                ]),
                ['/content/view', 'type' => $contentType->slug, 'slug' => $model->slug]
            );
        echo Html::endTag('div');
    }

    echo Html::beginTag('div', ['class' => 'card-body']);

        // Category badge
        if ($model->category) {
            echo Html::a(
                Html::encode($model->category->name),
                ['/content/category', 'type' => $contentType->slug, 'category' => $model->category->slug],
                ['class' => 'badge bg-primary text-decoration-none mb-2']
            );
        }

        // Title
        echo Html::tag('h3',
            Html::a(Html::encode($model->title), ['/content/view', 'type' => $contentType->slug, 'slug' => $model->slug], [
                'class' => 'text-decoration-none text-link',
            ]),
            ['class' => 'card-title h5']
        );

        // Excerpt
        if (!empty($model->excerpt)) {
            echo Html::tag('p', Html::encode($model->excerpt), ['class' => 'card-text text-muted']);
        }

        // Meta info
        echo Html::beginTag('div', ['class' => 'content-item-meta d-flex align-items-center text-muted small']);

            // Author
            if ($model->author) {
                echo Html::beginTag('span', ['class' => 'me-3']);
                    echo Html::tag('i', '', ['class' => 'fas fa-user me-1']);
                    echo Html::encode($model->author->username);
                echo Html::endTag('span');
            }

            // Date
            echo Html::beginTag('span', ['class' => 'me-3']);
                echo Html::tag('i', '', ['class' => 'fas fa-calendar me-1']);
                echo Yii::$app->formatter->asDate($model->published_at);
            echo Html::endTag('span');

            // Reading time
            if ($model->reading_time) {
                echo Html::beginTag('span', ['class' => 'me-3']);
                    echo Html::tag('i', '', ['class' => 'fas fa-clock me-1']);
                    echo $model->getReadingTimeLabel();
                echo Html::endTag('span');
            }

            // Comments count
            if ($model->allow_comments) {
                $commentCount = $model->getCommentCount();
                echo Html::beginTag('span');
                    echo Html::tag('i', '', ['class' => 'fas fa-comments me-1']);
                    echo $commentCount;
                echo Html::endTag('span');
            }

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('article');
