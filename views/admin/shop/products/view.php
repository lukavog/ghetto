<?php

/**
 * View Product
 *
 * @var yii\web\View $this
 * @var app\models\Product $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\ShopHelper;
use app\helpers\AttachmentHelper;
use app\models\Product;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = $model->name;

// Get attachments (includes gallery images)
$attachments = AttachmentHelper::getAttachments('Product', $model->id);
$galleryImages = array_filter($attachments, fn($a) => $a->isImage());
$fileAttachments = array_filter($attachments, fn($a) => !$a->isImage());

echo Html::beginTag('div', ['class' => 'admin-products-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => 'Products',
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
                    'data-confirm' => T::t('Are you sure you want to delete this product?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main details
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            echo AdminCard::widget([
                'title' => 'Product Details',
                'icon' => 'fas fa-box',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped mb-0'],
                    'attributes' => [
                        'id',
                        'name',
                        'slug',
                        'sku',
                        [
                            'attribute' => 'type',
                            'value' => $model->getTypeLabel(),
                        ],
                        [
                            'attribute' => 'category_id',
                            'value' => $model->category ? $model->category->name : '-',
                        ],
                        'short_description:ntext',
                        'description:ntext',
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            $statusClass = match ($model->status) {
                Product::STATUS_ACTIVE => 'success',
                Product::STATUS_DRAFT => 'warning',
                default => 'secondary',
            };

            // Pricing card
            $profitMargin = null;
            if ($model->price > 0 && $model->cost_price > 0) {
                $profitMargin = round((($model->price - $model->cost_price) / $model->price) * 100, 1);
            }

            echo AdminCard::widget([
                'title' => T::t('Pricing'),
                'icon' => 'fas fa-tag',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-sm mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'price',
                            'format' => 'raw',
                            'value' => Html::tag('strong', ShopHelper::formatPrice($model->price), ['class' => 'text-success']),
                        ],
                        [
                            'attribute' => 'compare_price',
                            'format' => 'raw',
                            'value' => $model->compare_price
                                ? Html::tag('span', ShopHelper::formatPrice($model->compare_price), ['class' => 'text-decoration-line-through text-muted'])
                                : '-',
                        ],
                        [
                            'attribute' => 'cost_price',
                            'value' => $model->cost_price ? ShopHelper::formatPrice($model->cost_price) : '-',
                        ],
                        [
                            'label' => T::t('Profit Margin'),
                            'format' => 'raw',
                            'value' => $profitMargin !== null
                                ? Html::tag('span', $profitMargin . '%', ['class' => $profitMargin > 0 ? 'text-success' : 'text-danger'])
                                : Html::tag('span', '-', ['class' => 'text-muted']),
                        ],
                    ],
                ]),
            ]);

            // Inventory card
            echo AdminCard::widget([
                'title' => T::t('Inventory'),
                'icon' => 'fas fa-boxes',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-sm mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'track_inventory',
                            'format' => 'boolean',
                        ],
                        [
                            'attribute' => 'quantity',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                if (!$model->track_inventory) {
                                    return Html::tag('span', T::t('Unlimited'), ['class' => 'text-muted']);
                                }
                                $class = $model->quantity < ($model->low_stock_threshold ?: 10) ? 'text-danger' : 'text-success';
                                return Html::tag('span', $model->quantity, ['class' => $class]);
                            },
                        ],
                        'low_stock_threshold',
                        [
                            'attribute' => 'allow_backorder',
                            'format' => 'boolean',
                        ],
                    ],
                ]),
            ]);

            // Featured Image card
            if ($model->hasFeaturedImage()) {
                $imageContent = Html::img($model->getFeaturedImageUrl(), [
                    'class' => 'img-fluid rounded',
                    'alt' => $model->name,
                ]);
                echo AdminCard::widget([
                    'title' => T::t('Featured Image'),
                    'icon' => 'fas fa-image',
                    'content' => $imageContent,
                ]);
            }

            echo AdminCard::widget([
                'title' => 'Status',
                'icon' => 'fas fa-info-circle',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-sm mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => function () use ($model, $statusClass) {
                                return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]);
                            },
                        ],
                        [
                            'attribute' => 'is_featured',
                            'format' => 'raw',
                            'value' => $model->is_featured
                                ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-warning text-dark'])
                                : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']),
                        ],
                        [
                            'attribute' => 'tax_included',
                            'format' => 'boolean',
                        ],
                        [
                            'attribute' => 'weight',
                            'value' => $model->weight ? $model->weight . ' g' : '-',
                        ],
                        [
                            'label' => T::t('Dimensions'),
                            'value' => $model->getDimensionsFormatted() ?: '-',
                        ],
                        'created_at:datetime',
                        'updated_at:datetime',
                    ],
                ]),
            ]);

            // Gallery Images card
            if (!empty($galleryImages)) {
                $galleryContent = Html::beginTag('div', ['class' => 'row g-2']);
                foreach ($galleryImages as $image) {
                    $galleryContent .= Html::beginTag('div', ['class' => 'col-4']);
                        $galleryContent .= Html::a(
                            Html::img($image->getThumbnailUrl(100), [
                                'class' => 'img-fluid rounded',
                                'alt' => $image->getDisplayName(),
                            ]),
                            $image->getUrl(),
                            ['target' => '_blank']
                        );
                    $galleryContent .= Html::endTag('div');
                }
                $galleryContent .= Html::endTag('div');

                echo AdminCard::widget([
                    'title' => T::t('Gallery') . ' (' . count($galleryImages) . ')',
                    'icon' => 'fas fa-images',
                    'content' => $galleryContent,
                ]);
            }

            // File Attachments card
            if (!empty($fileAttachments)) {
                $attachmentContent = Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
                foreach ($fileAttachments as $attachment) {
                    $icon = $attachment->getIconClass();
                    $attachmentContent .= Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center']);
                        $attachmentContent .= Html::beginTag('div');
                            $attachmentContent .= Html::tag('i', '', ['class' => $icon . ' me-2']);
                            $attachmentContent .= Html::encode($attachment->getDisplayName());
                        $attachmentContent .= Html::endTag('div');
                        $attachmentContent .= Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-download']),
                            $attachment->getUrl(),
                            ['class' => 'btn btn-sm btn-outline-primary', 'target' => '_blank']
                        );
                    $attachmentContent .= Html::endTag('li');
                }
                $attachmentContent .= Html::endTag('ul');

                echo AdminCard::widget([
                    'title' => T::t('Attachments') . ' (' . count($fileAttachments) . ')',
                    'icon' => 'fas fa-paperclip',
                    'content' => $attachmentContent,
                    'bodyOptions' => ['class' => 'card-body p-0'],
                ]);
            }

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
