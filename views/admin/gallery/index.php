<?php

/**
 * Gallery Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalGalleries
 * @var int $activeGalleries
 * @var int $publicGalleries
 * @var int $totalItems
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Gallery;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Galleries');

echo Html::beginTag('div', ['class' => 'admin-gallery-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage image and video galleries.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Gallery',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalGalleries, 'label' => 'Total Galleries', 'color' => 'primary'],
            ['value' => $activeGalleries, 'label' => 'Active', 'color' => 'success'],
            ['value' => $publicGalleries, 'label' => 'Public', 'color' => 'info'],
            ['value' => $totalItems, 'label' => 'Total Items', 'color' => 'secondary'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $html = Html::beginTag('div', ['class' => 'd-flex align-items-center']);
                                $coverUrl = $model->getCoverImageUrl();
                                if ($coverUrl) {
                                    $html .= Html::img($coverUrl, [
                                        'class' => 'rounded me-2',
                                        'width' => 50,
                                        'height' => 50,
                                        'style' => 'object-fit: cover;',
                                    ]);
                                } else {
                                    $html .= Html::beginTag('div', [
                                        'class' => 'rounded me-2 bg-secondary d-flex align-items-center justify-content-center',
                                        'style' => 'width: 50px; height: 50px;',
                                    ]);
                                        $html .= Html::tag('i', '', ['class' => 'fas fa-images text-white']);
                                    $html .= Html::endTag('div');
                                }
                                $html .= Html::beginTag('div');
                                    $html .= Html::tag('strong', Html::encode($model->name));
                                    $html .= Html::tag('br');
                                    $html .= Html::tag('small', '/' . $model->slug, ['class' => 'text-muted']);
                                $html .= Html::endTag('div');
                            $html .= Html::endTag('div');
                            return $html;
                        },
                    ],
                    [
                        'label' => T::t('Items'),
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('span', $model->getItemCount(), ['class' => 'badge bg-secondary']);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'is_public',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->is_public
                                ? Html::tag('span', T::t('Yes'), ['class' => 'badge bg-success'])
                                : Html::tag('span', T::t('No'), ['class' => 'badge bg-secondary']);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Gallery::STATUS_ACTIVE => 'success',
                                Gallery::STATUS_DRAFT => 'warning',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'sort_order',
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this gallery?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
