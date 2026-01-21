<?php

/**
 * Content Sidebar Partial
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $contentType
 * @var app\models\ContentCategory[] $categories
 * @var app\models\ContentTag[] $tags
 */

use yii\bootstrap5\Html;
use app\helpers\T;

// Categories
if (!empty($categories)) {
    echo Html::beginTag('div', ['class' => 'card mb-4']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', T::t('Categories'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
            foreach ($categories as $category) {
                echo Html::beginTag('li', ['class' => 'mb-2']);
                    echo Html::a(Html::encode($category->name), [
                        '/content/category',
                        'type' => $contentType->slug,
                        'category' => $category->slug,
                    ], ['class' => 'text-decoration-none text-link']);

                    // Count content in category
                    $count = $category->getContents()
                        ->andWhere(['status' => 'published', 'deleted_at' => null])
                        ->count();
                    if ($count > 0) {
                        echo ' ';
                        echo Html::tag('span', $count, ['class' => 'badge bg-secondary']);
                    }
                echo Html::endTag('li');
            }
            echo Html::endTag('ul');
        echo Html::endTag('div');
    echo Html::endTag('div');
}

// Tags
if (!empty($tags)) {
    echo Html::beginTag('div', ['class' => 'card mb-4']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', T::t('Tags'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo Html::beginTag('div', ['class' => 'content-tags']);
            foreach ($tags as $tag) {
                echo Html::a(Html::encode($tag->name), [
                    '/content/tag',
                    'type' => $contentType->slug,
                    'tag' => $tag->slug,
                ], ['class' => 'badge badge-accent text-decoration-none me-1 mb-1']);
            }
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');
}
