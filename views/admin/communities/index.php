<?php
use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Community;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Communities');

echo Html::beginTag('div', ['class' => 'admin-communities-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage community spaces.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Community',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalCommunities, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $activeCommunities, 'label' => 'Active', 'color' => 'success'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'label' => T::t('Image'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            if ($model->hasFeaturedImage()) {
                                return Html::img($model->getFeaturedImageThumbUrl(), [
                                    'class' => 'img-thumbnail',
                                    'style' => 'width: 60px; height: 45px; object-fit: cover;',
                                    'alt' => Html::encode($model->name),
                                ]);
                            }
                            return Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-image text-muted']), [
                                'class' => 'd-flex align-items-center justify-content-center bg-light rounded',
                                'style' => 'width: 60px; height: 45px;',
                            ]);
                        },
                    ],
                    'name',
                    'slug',
                    [
                        'attribute' => 'type',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->type) {
                                Community::TYPE_PUBLIC => 'success',
                                Community::TYPE_PRIVATE => 'warning',
                                Community::TYPE_SECRET => 'danger',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getTypeLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    'member_count',
                    'post_count',
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->status === Community::STATUS_ACTIVE
                                ? Html::tag('span', T::t('Active'), ['class' => 'badge bg-success'])
                                : Html::tag('span', T::t('Inactive'), ['class' => 'badge bg-secondary']);
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $isActive = $model->status === Community::STATUS_ACTIVE;
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-status', 'id' => $model->id],
                                    $isActive
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(['delete', 'id' => $model->id]),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
