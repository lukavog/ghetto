<?php

/**
 * Content Category View
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $contentType
 * @var app\models\ContentCategory $category
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var app\models\ContentCategory[] $categories
 * @var app\models\ContentTag[] $tags
 */

use yii\bootstrap5\Html;
use yii\widgets\ListView;
use yii\widgets\LinkPager;
use app\helpers\T;

$this->title = $category->name . ' - ' . $contentType->label;

echo Html::beginTag('div', ['class' => 'content-category']);

    // Breadcrumb
    echo Html::beginTag('nav', ['aria-label' => 'breadcrumb', 'class' => 'mb-4']);
        echo Html::beginTag('ol', ['class' => 'breadcrumb']);
            echo Html::tag('li',
                Html::a($contentType->label, ['/content/index', 'type' => $contentType->slug]),
                ['class' => 'breadcrumb-item']
            );
            echo Html::tag('li', Html::encode($category->name), ['class' => 'breadcrumb-item active', 'aria-current' => 'page']);
        echo Html::endTag('ol');
    echo Html::endTag('nav');

    // Header
    echo Html::beginTag('div', ['class' => 'content-header mb-4']);
        echo Html::tag('h1', Html::encode($category->name), ['class' => 'display-5']);
        if ($category->description) {
            echo Html::tag('p', Html::encode($category->description), ['class' => 'lead text-muted']);
        }
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            if ($dataProvider->count > 0) {
                echo ListView::widget([
                    'dataProvider' => $dataProvider,
                    'itemView' => '_item',
                    'viewParams' => ['contentType' => $contentType],
                    'layout' => "{items}\n{pager}",
                    'itemOptions' => ['tag' => false],
                    'pager' => [
                        'class' => LinkPager::class,
                        'options' => ['class' => 'pagination justify-content-center'],
                        'linkContainerOptions' => ['class' => 'page-item'],
                        'linkOptions' => ['class' => 'page-link'],
                        'disabledListItemSubTagOptions' => ['class' => 'page-link'],
                    ],
                ]);
            } else {
                echo Html::beginTag('div', ['class' => 'alert alert-info']);
                    echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                    echo T::t('No content in this category yet.');
                echo Html::endTag('div');
            }

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);
            echo $this->render('_sidebar', [
                'contentType' => $contentType,
                'categories' => $categories,
                'tags' => $tags,
            ]);
        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
