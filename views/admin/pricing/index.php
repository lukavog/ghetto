<?php

/**
 * Pricing Plans Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalPlans
 * @var int $activePlans
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\PricingPlan;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Pricing Plans');

echo Html::beginTag('div', ['class' => 'admin-pricing-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage pricing plans for your pricing page.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Plan',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalPlans, 'label' => 'Total Plans', 'color' => 'primary'],
            ['value' => $activePlans, 'label' => 'Active', 'color' => 'success'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'sort_order',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    'name',
                    'slug',
                    [
                        'attribute' => 'price',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->price === null) {
                                return Html::tag('span', T::t('Custom'), ['class' => 'text-muted']);
                            }
                            return $model->getFormattedPrice() . Html::tag('small', $model->getBillingPeriodSuffix(), ['class' => 'text-muted']);
                        },
                    ],
                    [
                        'attribute' => 'is_popular',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->is_popular
                                ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-warning text-dark'])
                                : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                PricingPlan::STATUS_ACTIVE => 'success',
                                PricingPlan::STATUS_DRAFT => 'warning',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::popularItem(
                                    ['toggle-popular', 'id' => $model->id],
                                    $model->is_popular
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this pricing plan?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
