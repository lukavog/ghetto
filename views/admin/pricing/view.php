<?php

/**
 * View Pricing Plan
 *
 * @var yii\web\View $this
 * @var app\models\PricingPlan $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = T::t('Pricing Plan') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-pricing-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Pricing Plans'),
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
                    'data-confirm' => T::t('Are you sure you want to delete this pricing plan?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Preview card
            $previewContent = Html::beginTag('div', ['class' => 'text-center p-4 border rounded']);
            if ($model->is_popular) {
                $previewContent .= Html::tag('span', T::t('Most Popular'), ['class' => 'badge bg-warning text-dark mb-2']);
            }
            $previewContent .= Html::tag('h3', Html::encode($model->name), ['class' => 'mb-2']);
            if ($model->description) {
                $previewContent .= Html::tag('p', Html::encode($model->description), ['class' => 'text-muted']);
            }
            $previewContent .= Html::beginTag('div', ['class' => 'my-4']);
            if ($model->isCustomPricing()) {
                $previewContent .= Html::tag('span', T::t('Custom Pricing'), ['class' => 'h2']);
            } else {
                $previewContent .= Html::tag('span', $model->getFormattedPrice(), ['class' => 'h2']);
                $previewContent .= Html::tag('span', $model->getBillingPeriodSuffix(), ['class' => 'text-muted']);
            }
            $previewContent .= Html::endTag('div');

            $features = $model->getFeaturesArray();
            if (!empty($features)) {
                $previewContent .= Html::beginTag('ul', ['class' => 'list-unstyled text-start mx-auto', 'style' => 'max-width: 300px;']);
                foreach ($features as $feature) {
                    $previewContent .= Html::tag('li',
                        Html::tag('i', '', ['class' => 'fas fa-check text-success me-2']) . Html::encode($feature),
                        ['class' => 'py-1']
                    );
                }
                $previewContent .= Html::endTag('ul');
            }

            $previewContent .= Html::a($model->getCtaButtonText(), '#', ['class' => 'btn btn-primary btn-lg mt-3']);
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
                        'name',
                        'slug',
                        [
                            'attribute' => 'description',
                            'format' => 'ntext',
                        ],
                        [
                            'attribute' => 'price',
                            'value' => $model->isCustomPricing() ? T::t('Custom') : $model->getFormattedPrice(),
                        ],
                        [
                            'attribute' => 'billing_period',
                            'value' => $model->getBillingPeriodLabel(),
                        ],
                        'cta_text',
                        'cta_url',
                        [
                            'attribute' => 'created_at',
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
                ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-info'])
                : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']);
            $statusContent .= Html::endTag('div');

            $statusContent .= Html::beginTag('div', ['class' => 'mb-3']);
            $statusContent .= Html::tag('strong', T::t('Most Popular') . ': ');
            $statusContent .= $model->is_popular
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
                        'label' => $model->is_popular ? 'Unmark Popular' : 'Mark Popular',
                        'url' => ['toggle-popular', 'id' => $model->id],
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
