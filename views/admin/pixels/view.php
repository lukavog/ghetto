<?php

/**
 * Pixel View
 *
 * @var yii\web\View $this
 * @var app\models\Pixel $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\models\Pixel;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => T::t('Marketing Pixels'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// Build title HTML with icon
$titleHtml = Html::beginTag('div', ['class' => 'd-flex align-items-center']);
$titleHtml .= Html::tag('i', '', ['class' => $model->getProviderIcon() . ' fa-2x me-3 text-primary']);
$titleHtml .= Html::beginTag('div');
$titleHtml .= Html::tag('h4', Html::encode($model->name), ['class' => 'mb-0']);
$titleHtml .= Html::tag('small', $model->getProviderLabel(), ['class' => 'text-muted']);
$titleHtml .= Html::endTag('div');
$titleHtml .= Html::endTag('div');

echo Html::beginTag('div', ['class' => 'admin-pixels-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Pixels'),
        'titleHtml' => $titleHtml,
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Details Card
            echo AdminCard::widget([
                'title' => T::t('Pixel Details'),
                'options' => ['class' => 'card mb-4'],
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped mb-0'],
                    'attributes' => [
                        'id',
                        'name',
                        [
                            'attribute' => 'provider',
                            'format' => 'raw',
                            'value' => Html::tag('i', '', ['class' => $model->getProviderIcon() . ' me-2']) . $model->getProviderLabel(),
                        ],
                        [
                            'attribute' => 'pixel_id',
                            'format' => 'raw',
                            'value' => $model->provider === Pixel::PROVIDER_CUSTOM
                                ? Html::tag('em', T::t('N/A - Custom script'), ['class' => 'text-muted'])
                                : Html::tag('code', Html::encode($model->pixel_id)),
                        ],
                        [
                            'attribute' => 'consent_category',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                $class = match ($model->consent_category) {
                                    Pixel::CONSENT_ANALYTICS => 'bg-info',
                                    Pixel::CONSENT_MARKETING => 'bg-warning text-dark',
                                    Pixel::CONSENT_NONE => 'bg-secondary',
                                    default => 'bg-light text-dark',
                                };
                                return Html::tag('span', $model->getConsentCategoryLabel(), ['class' => 'badge ' . $class]);
                            },
                        ],
                        [
                            'attribute' => 'environment',
                            'value' => $model->getEnvironmentLabel(),
                        ],
                        'sort_order',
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

            // Script Preview
            $headScript = $model->renderScript('head');
            $bodyScript = $model->renderScript('body');

            $scriptContent = '';
            if (!empty($headScript)) {
                $scriptContent .= Html::tag('h6', T::t('Head Script'), ['class' => 'text-muted']);
                $scriptContent .= Html::beginTag('pre', ['class' => 'bg-dark text-light p-3 rounded', 'style' => 'max-height: 300px; overflow: auto;']);
                $scriptContent .= Html::tag('code', Html::encode($headScript));
                $scriptContent .= Html::endTag('pre');
            }

            if (!empty($bodyScript)) {
                $scriptContent .= Html::tag('h6', T::t('Body Script'), ['class' => 'text-muted mt-3']);
                $scriptContent .= Html::beginTag('pre', ['class' => 'bg-dark text-light p-3 rounded', 'style' => 'max-height: 200px; overflow: auto;']);
                $scriptContent .= Html::tag('code', Html::encode($bodyScript));
                $scriptContent .= Html::endTag('pre');
            }

            if (empty($headScript) && empty($bodyScript)) {
                $scriptContent = Html::tag('p', T::t('No script output for this pixel.'), ['class' => 'text-muted mb-0']);
            }

            echo AdminCard::widget([
                'title' => T::t('Generated Script Preview'),
                'options' => ['class' => 'card mb-4'],
                'content' => $scriptContent,
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Status Card
            $statusContent = '';

            // Status
            $statusContent .= Html::beginTag('div', ['class' => 'mb-3']);
            $statusContent .= Html::tag('label', T::t('Status'), ['class' => 'text-muted small d-block']);
            $statusClass = match ($model->status) {
                Pixel::STATUS_ACTIVE => 'bg-success',
                Pixel::STATUS_DRAFT => 'bg-warning text-dark',
                default => 'bg-secondary',
            };
            $statusContent .= Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $statusClass]);
            $statusContent .= Html::endTag('div');

            // Active
            $statusContent .= Html::beginTag('div', ['class' => 'mb-3']);
            $statusContent .= Html::tag('label', T::t('Active'), ['class' => 'text-muted small d-block']);
            if ($model->is_active) {
                $statusContent .= Html::tag('span', T::t('Yes'), ['class' => 'badge bg-success']);
            } else {
                $statusContent .= Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']);
            }
            $statusContent .= Html::endTag('div');

            // Consent Category
            $statusContent .= Html::beginTag('div', ['class' => 'mb-0']);
            $statusContent .= Html::tag('label', T::t('Consent Required'), ['class' => 'text-muted small d-block']);
            if ($model->consent_category === Pixel::CONSENT_NONE) {
                $statusContent .= Html::tag('span', T::t('No - Always loads'), ['class' => 'text-success']);
            } else {
                $statusContent .= Html::tag('span', T::t('Yes') . ' - ' . $model->getConsentCategoryLabel(), ['class' => 'text-warning']);
            }
            $statusContent .= Html::endTag('div');

            echo AdminCard::widget([
                'title' => T::t('Status'),
                'options' => ['class' => 'card mb-4'],
                'content' => $statusContent,
            ]);

            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => 'Disable Pixel',
                        'url' => ['toggle-active', 'id' => $model->id],
                        'icon' => 'fas fa-toggle-off',
                        'class' => 'btn-outline-warning',
                        'visible' => $model->is_active,
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Enable Pixel',
                        'url' => ['toggle-active', 'id' => $model->id],
                        'icon' => 'fas fa-toggle-on',
                        'class' => 'btn-outline-success',
                        'visible' => !$model->is_active,
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Delete Pixel',
                        'url' => ['delete', 'id' => $model->id],
                        'icon' => 'fas fa-trash',
                        'class' => 'btn-outline-danger',
                        'options' => [
                            'data-confirm' => T::t('Are you sure you want to delete this pixel?'),
                            'data-method' => 'post',
                        ],
                    ],
                ],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
