<?php

/**
 * Content View
 *
 * @var yii\web\View $this
 * @var app\models\Content $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\ContentHelper;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;
use app\widgets\admin\AttachmentsCard;

$this->title = $model->title;

echo Html::beginTag('div', ['class' => 'admin-content-view']);

    // Header with actions
    $titleHtml = Html::tag('h4', Html::encode($model->title), ['class' => 'mb-1']) .
                 Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]);
    if ($model->is_featured) {
        $titleHtml .= ' ' . Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-star me-1']) . T::t('Featured'), ['class' => 'badge bg-warning']);
    }

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Content'),
        'titleHtml' => $titleHtml,
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
                'visible' => $model->canEdit(),
            ],
            [
                'label' => 'Publish',
                'url' => ['publish', 'id' => $model->id],
                'icon' => 'fas fa-check',
                'class' => 'btn-success',
                'visible' => $model->status !== 'published' && Yii::$app->user->can('publishContent'),
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Unpublish',
                'url' => ['unpublish', 'id' => $model->id],
                'icon' => 'fas fa-eye-slash',
                'class' => 'btn-warning',
                'visible' => $model->status === 'published' && Yii::$app->user->can('publishContent'),
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'visible' => Yii::$app->user->can('deleteContent'),
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure you want to delete this content?'),
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Content preview
            $previewContent = '';
            if (!empty($model->featured_image)) {
                $previewContent .= Html::img($model->getFeaturedImageUrl(), [
                    'class' => 'img-fluid mb-3 rounded',
                    'style' => 'max-height: 300px',
                ]);
            }
            if (!empty($model->excerpt)) {
                $previewContent .= Html::tag('p', Html::encode($model->excerpt), ['class' => 'lead']);
                $previewContent .= Html::tag('hr');
            }
            $previewContent .= Html::tag('div', ContentHelper::renderBlocks($model), ['class' => 'content-blocks']);

            echo AdminCard::widget([
                'title' => T::t('Content Preview'),
                'content' => $previewContent,
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => 'View Public Page',
                        'url' => $model->getUrl(),
                        'icon' => 'fas fa-external-link-alt',
                        'class' => 'btn-outline-primary',
                        'visible' => $model->status === 'published',
                        'target' => '_blank',
                    ],
                    [
                        'label' => 'Preview Page',
                        'url' => $model->getUrl(),
                        'icon' => 'fas fa-eye',
                        'class' => 'btn-outline-secondary',
                        'visible' => $model->status !== 'published',
                        'target' => '_blank',
                    ],
                    [
                        'type' => 'button',
                        'label' => 'Copy Link',
                        'icon' => 'fas fa-link',
                        'class' => 'btn-outline-secondary',
                        'options' => [
                            'onclick' => 'navigator.clipboard.writeText("' . $model->getUrl(true) . '").then(function() { alert("' . T::t('Link copied to clipboard!') . '"); })',
                        ],
                    ],
                    [
                        'label' => 'Remove from Featured',
                        'url' => ['toggle-featured', 'id' => $model->id],
                        'icon' => 'fas fa-star',
                        'class' => 'btn-outline-warning',
                        'visible' => $model->is_featured && Yii::$app->user->can('publishContent'),
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Mark as Featured',
                        'url' => ['toggle-featured', 'id' => $model->id],
                        'icon' => 'far fa-star',
                        'class' => 'btn-outline-warning',
                        'visible' => !$model->is_featured && Yii::$app->user->can('publishContent'),
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Generate SEO',
                        'url' => ['generate-seo', 'id' => $model->id],
                        'icon' => 'fas fa-magic',
                        'class' => 'btn-outline-info',
                        'visible' => Yii::$app->user->can('updateContent') && (empty($model->meta_title) || empty($model->meta_description)),
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Duplicate',
                        'url' => ['duplicate', 'id' => $model->id],
                        'icon' => 'fas fa-copy',
                        'class' => 'btn-outline-secondary',
                        'visible' => Yii::$app->user->can('createContent'),
                        'options' => ['data-method' => 'post'],
                    ],
                ],
            ]);

            // Details card
            echo AdminCard::widget([
                'title' => T::t('Details'),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-sm table-borderless mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'content_type_id',
                            'value' => $model->contentType ? $model->contentType->label : '-',
                        ],
                        [
                            'attribute' => 'category_id',
                            'value' => $model->category ? $model->category->name : '-',
                        ],
                        [
                            'attribute' => 'author_id',
                            'value' => $model->author ? $model->author->username : '-',
                        ],
                        'slug',
                        [
                            'attribute' => 'reading_time',
                            'value' => $model->getReadingTimeLabel(),
                        ],
                        [
                            'attribute' => 'view_count',
                            'value' => number_format($model->view_count),
                        ],
                        [
                            'attribute' => 'published_at',
                            'value' => $model->published_at
                                ? Yii::$app->formatter->asDatetime($model->published_at)
                                : '-',
                        ],
                        [
                            'attribute' => 'created_at',
                            'value' => Yii::$app->formatter->asDatetime($model->created_at),
                        ],
                        [
                            'attribute' => 'updated_at',
                            'value' => Yii::$app->formatter->asDatetime($model->updated_at),
                        ],
                    ],
                ]),
            ]);

            // Tags card
            if ($model->tags) {
                $tagsContent = '';
                foreach ($model->tags as $tag) {
                    $tagsContent .= Html::tag('span', Html::encode($tag->name), ['class' => 'badge bg-secondary me-1 mb-1']);
                }
                echo AdminCard::widget([
                    'title' => T::t('Tags'),
                    'icon' => 'fas fa-tags',
                    'content' => $tagsContent,
                ]);
            }

            // SEO card
            $seoContent = Html::beginTag('dl', ['class' => 'mb-0']);
            $seoContent .= Html::tag('dt', T::t('Meta Title'));
            $seoContent .= Html::tag('dd', $model->meta_title ?: Html::tag('em', T::t('Not set'), ['class' => 'text-muted']));
            $seoContent .= Html::tag('dt', T::t('Meta Description'));
            $seoContent .= Html::tag('dd', $model->meta_description ?: Html::tag('em', T::t('Not set'), ['class' => 'text-muted']));
            $seoContent .= Html::tag('dt', T::t('Meta Keywords'));
            $seoContent .= Html::tag('dd', $model->meta_keywords ?: Html::tag('em', T::t('Not set'), ['class' => 'text-muted']));
            $seoContent .= Html::endTag('dl');

            echo AdminCard::widget([
                'title' => T::t('SEO'),
                'icon' => 'fas fa-search',
                'content' => $seoContent,
            ]);

            // Comments card
            echo AdminCard::widget([
                'title' => T::t('Comments'),
                'icon' => 'fas fa-comments',
                'headerActions' => Html::a(T::t('Manage'), ['/admin/content-comments/index', 'ContentCommentSearch[content_id]' => $model->id], ['class' => 'btn btn-sm btn-outline-primary']),
                'content' => Html::tag('div',
                    Html::tag('h3', $model->getCommentCount(), ['class' => 'mb-0']) .
                    Html::tag('small', T::t('Approved Comments'), ['class' => 'text-muted']),
                    ['class' => 'text-center']
                ),
            ]);

            // Attachments card
            echo AttachmentsCard::widget([
                'entityType' => 'Content',
                'entityId' => $model->id,
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
