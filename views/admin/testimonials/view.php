<?php

/**
 * View Testimonial
 *
 * @var yii\web\View $this
 * @var app\models\Testimonial $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = T::t('Testimonial') . ': ' . $model->author_name;

echo Html::beginTag('div', ['class' => 'admin-testimonials-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Testimonials'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'options' => [
                    'data-confirm' => T::t('Are you sure you want to delete this testimonial?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Testimonial preview card
            $previewContent = Html::beginTag('div', ['class' => 'd-flex']);
            $previewContent .= Html::img($model->getAuthorImageUrl(), [
                'class' => 'rounded-circle me-3',
                'width' => 80,
                'height' => 80,
                'alt' => $model->author_name,
            ]);
            $previewContent .= Html::beginTag('div');
            if ($model->rating) {
                $previewContent .= Html::tag('div', $model->getRatingStars(), ['class' => 'mb-2']);
            }
            $previewContent .= Html::tag('blockquote', Html::encode($model->content), ['class' => 'mb-3 fst-italic']);
            $previewContent .= Html::tag('strong', Html::encode($model->author_name));
            if ($model->author_title || $model->author_company) {
                $previewContent .= Html::tag('br');
                $previewContent .= Html::tag('span', Html::encode($model->getAuthorDisplay()), ['class' => 'text-muted']);
            }
            $previewContent .= Html::endTag('div');
            $previewContent .= Html::endTag('div');

            echo AdminCard::widget([
                'title' => 'Preview',
                'content' => $previewContent,
            ]);

            // Details
            echo AdminCard::widget([
                'title' => 'Details',
                'options' => ['class' => 'card'],
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped'],
                    'attributes' => [
                        'id',
                        'author_name',
                        'author_title',
                        'author_company',
                        [
                            'attribute' => 'content',
                            'format' => 'ntext',
                        ],
                        [
                            'attribute' => 'rating',
                            'format' => 'raw',
                            'value' => $model->rating ? $model->getRatingStars() . ' (' . $model->rating . '/5)' : '-',
                        ],
                        [
                            'attribute' => 'source',
                            'value' => $model->getSourceLabel(),
                        ],
                        [
                            'attribute' => 'source_url',
                            'format' => 'raw',
                            'value' => $model->source_url ? Html::a($model->source_url, $model->source_url, ['target' => '_blank']) : '-',
                        ],
                        [
                            'attribute' => 'created_at',
                            'format' => 'datetime',
                        ],
                        [
                            'attribute' => 'updated_at',
                            'format' => 'datetime',
                        ],
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Status card
            $statusContent = Html::beginTag('div', ['class' => 'mb-3']);
            $statusContent .= Html::tag('strong', T::t('Status') . ': ');
            $statusClass = match ($model->status) {
                10 => 'success',
                5 => 'warning',
                default => 'secondary',
            };
            $statusContent .= Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]);
            $statusContent .= Html::endTag('div');

            $statusContent .= Html::beginTag('div', ['class' => 'mb-3']);
            $statusContent .= Html::tag('strong', T::t('Featured') . ': ');
            $statusContent .= $model->is_featured
                ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-warning text-dark'])
                : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']);
            $statusContent .= Html::endTag('div');

            $statusContent .= Html::beginTag('div');
            $statusContent .= Html::tag('strong', T::t('Sort Order') . ': ');
            $statusContent .= $model->sort_order;
            $statusContent .= Html::endTag('div');

            echo AdminCard::widget([
                'title' => 'Status',
                'content' => $statusContent,
            ]);

            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => $model->is_featured ? 'Unfeature' : 'Feature',
                        'url' => ['toggle-featured', 'id' => $model->id],
                        'icon' => 'fas fa-star',
                        'class' => 'btn-outline-warning',
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Back to List',
                        'url' => ['index'],
                        'icon' => 'fas fa-arrow-left',
                        'class' => 'btn-outline-secondary',
                    ],
                ],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
