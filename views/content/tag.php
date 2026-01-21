<?php

/**
 * Content Tag View
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $contentType
 * @var app\models\ContentTag $tag
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var app\models\ContentCategory[] $categories
 * @var app\models\ContentTag[] $tags
 */

use yii\bootstrap5\Html;
use yii\widgets\ListView;
use yii\widgets\LinkPager;
use app\helpers\T;

$this->title = T::t('Tag: {tag}', ['{tag}' => $tag->name]) . ' - ' . $contentType->label;

echo Html::beginTag('div', ['class' => 'content-tag']);

    // Breadcrumb
    echo Html::beginTag('nav', ['aria-label' => 'breadcrumb', 'class' => 'mb-4']);
        echo Html::beginTag('ol', ['class' => 'breadcrumb']);
            echo Html::tag('li',
                Html::a($contentType->label, ['/content/index', 'type' => $contentType->slug]),
                ['class' => 'breadcrumb-item']
            );
            echo Html::tag('li', T::t('Tag: {tag}', ['{tag}' => $tag->name]), ['class' => 'breadcrumb-item active', 'aria-current' => 'page']);
        echo Html::endTag('ol');
    echo Html::endTag('nav');

    // Header
    echo Html::beginTag('div', ['class' => 'content-header mb-4']);
        echo Html::beginTag('div', ['class' => 'd-flex align-items-center']);
            echo Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-tag']), ['class' => 'badge bg-primary me-3 p-2']);
            echo Html::tag('h1', Html::encode($tag->name), ['class' => 'display-5 mb-0']);
        echo Html::endTag('div');
        echo Html::tag('p', T::t('{count} posts with this tag', ['{count}' => $tag->usage_count]), ['class' => 'lead text-muted mt-2']);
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
                    echo T::t('No content with this tag yet.');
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
