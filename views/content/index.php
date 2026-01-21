<?php

/**
 * Content Index View
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $contentType
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var app\models\ContentCategory[] $categories
 * @var app\models\ContentTag[] $tags
 */

use yii\bootstrap5\Html;
use yii\widgets\ListView;
use yii\widgets\LinkPager;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = $contentType->label;
SeoHelper::setTitle($this->title);
if ($contentType->description) {
    SeoHelper::setDescription($contentType->description);
}

// Check if this is FAQ type (accordion layout)
$isFaq = $contentType->slug === 'faq';

echo Html::beginTag('div', ['class' => 'content-index']);

    // Header
    echo Html::beginTag('div', ['class' => 'content-header mb-4']);
        echo Html::tag('h1', Html::encode($contentType->label), ['class' => 'display-5']);
        if ($contentType->description) {
            echo Html::tag('p', Html::encode($contentType->description), ['class' => 'lead text-muted']);
        }
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => $isFaq ? 'col-lg-12' : 'col-lg-8']);

            if ($dataProvider->count > 0) {
                if ($isFaq) {
                    // FAQ Accordion Layout
                    echo $this->render('_faq_accordion', [
                        'dataProvider' => $dataProvider,
                        'categories' => $categories,
                        'contentType' => $contentType,
                    ]);
                } else {
                    // Standard List Layout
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
                }
            } else {
                echo Html::beginTag('div', ['class' => 'alert alert-info']);
                    echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                    echo T::t('No content available yet.');
                echo Html::endTag('div');
            }

        echo Html::endTag('div');

        // Sidebar (not shown for FAQ)
        if (!$isFaq) {
            echo Html::beginTag('div', ['class' => 'col-lg-4']);
                echo $this->render('_sidebar', [
                    'contentType' => $contentType,
                    'categories' => $categories,
                    'tags' => $tags,
                ]);
            echo Html::endTag('div');
        }

    echo Html::endTag('div');

echo Html::endTag('div');
