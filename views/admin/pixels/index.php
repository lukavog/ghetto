<?php

/**
 * Pixels Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalPixels
 * @var int $activePixels
 * @var int $analyticsPixels
 * @var int $marketingPixels
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Pixel;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Marketing Pixels');
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'admin-pixels-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage marketing and analytics tracking pixels. Each pixel can be configured to respect cookie consent.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Pixel',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalPixels, 'label' => 'Total Pixels', 'color' => 'primary'],
            ['value' => $activePixels, 'label' => 'Active', 'color' => 'success'],
            ['value' => $analyticsPixels, 'label' => 'Analytics', 'color' => 'info'],
            ['value' => $marketingPixels, 'label' => 'Marketing', 'color' => 'warning'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body p-0']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover mb-0'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    [
                        'attribute' => 'provider',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $icon = Html::tag('i', '', ['class' => $model->getProviderIcon() . ' me-2']);
                            return $icon . Html::encode($model->getProviderLabel());
                        },
                    ],
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', Html::encode($model->name));
                        },
                    ],
                    [
                        'attribute' => 'pixel_id',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->provider === Pixel::PROVIDER_CUSTOM) {
                                return Html::tag('em', T::t('Custom script'), ['class' => 'text-muted']);
                            }
                            return Html::tag('code', Html::encode($model->pixel_id));
                        },
                    ],
                    [
                        'attribute' => 'consent_category',
                        'format' => 'raw',
                        'value' => function ($model) {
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
                        'attribute' => 'is_active',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            if ($model->is_active) {
                                return Html::tag('span', T::t('Active'), ['class' => 'badge bg-success']);
                            }
                            return Html::tag('span', T::t('Inactive'), ['class' => 'badge bg-secondary']);
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Pixel::STATUS_ACTIVE => 'bg-success',
                                Pixel::STATUS_DRAFT => 'bg-warning text-dark',
                                default => 'bg-secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $class]);
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-active', 'id' => $model->id],
                                    $model->is_active
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this pixel?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
