<?php

/**
 * Organizations Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalOrganizations
 * @var int $activeOrganizations
 * @var int $trialOrganizations
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Organization;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Organizations');

echo Html::beginTag('div', ['class' => 'admin-organizations-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage organizations and their subscriptions.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Organization',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalOrganizations, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $activeOrganizations, 'label' => 'Active', 'color' => 'success'],
            ['value' => $trialOrganizations, 'label' => 'On Trial', 'color' => 'warning'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'label' => T::t('Logo'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            if ($model->hasLogo()) {
                                return Html::img($model->getLogoThumbUrl(), [
                                    'class' => 'img-thumbnail',
                                    'style' => 'width: 60px; height: 45px; object-fit: cover;',
                                    'alt' => Html::encode($model->name),
                                ]);
                            }
                            return Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-building text-muted']), [
                                'class' => 'd-flex align-items-center justify-content-center bg-light rounded',
                                'style' => 'width: 60px; height: 45px;',
                            ]);
                        },
                    ],
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $html = Html::tag('strong', Html::encode($model->name));
                            $html .= Html::tag('br');
                            $html .= Html::tag('small', Html::encode($model->slug), ['class' => 'text-muted']);
                            return $html;
                        },
                    ],
                    [
                        'attribute' => 'owner_id',
                        'label' => T::t('Owner'),
                        'value' => function ($model) {
                            $owner = $model->owner;
                            return $owner ? $owner->username : '-';
                        },
                    ],
                    [
                        'attribute' => 'subscription_status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->subscription_status) {
                                Organization::SUBSCRIPTION_ACTIVE => 'success',
                                Organization::SUBSCRIPTION_TRIALING => 'warning',
                                Organization::SUBSCRIPTION_PAST_DUE => 'danger',
                                Organization::SUBSCRIPTION_CANCELED => 'secondary',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getSubscriptionStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Organization::STATUS_ACTIVE => 'success',
                                Organization::STATUS_SUSPENDED => 'warning',
                                Organization::STATUS_DELETED => 'danger',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'created_at',
                        'format' => 'datetime',
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $isActive = $model->status === Organization::STATUS_ACTIVE;
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::item(
                                    $isActive ? 'Suspend' : 'Activate',
                                    ['toggle-status', 'id' => $model->id],
                                    $isActive ? 'fas fa-pause' : 'fas fa-play',
                                    ['type' => 'ajax', 'class' => $isActive ? 'text-warning' : 'text-success']
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this organization?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
