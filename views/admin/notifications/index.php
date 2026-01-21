<?php

/**
 * Notifications Index
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int|null $userFilter
 * @var string|null $typeFilter
 * @var array $typeCounts
 * @var int $totalCount
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Notification;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\FilterTabs;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Notifications');

echo Html::beginTag('div', ['class' => 'admin-notifications-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage user notifications.',
        'createUrl' => ['create'],
        'createLabel' => 'Send Notification',
        'createIcon' => 'fas fa-paper-plane',
    ]);

    // Build filter tabs from type options with counts
    $badgeClasses = [
        Notification::TYPE_INFO => 'bg-info',
        Notification::TYPE_SUCCESS => 'bg-success',
        Notification::TYPE_WARNING => 'bg-warning',
        Notification::TYPE_ERROR => 'bg-danger',
    ];
    $filters = ['' => ['label' => 'All', 'count' => $totalCount]];
    foreach (Notification::getTypeOptions() as $type => $label) {
        $filters[$type] = [
            'label' => $label,
            'count' => $typeCounts[$type] ?? 0,
            'badgeClass' => $badgeClasses[$type] ?? 'bg-secondary',
        ];
    }

    echo FilterTabs::widget([
        'filters' => $filters,
        'currentFilter' => $typeFilter,
        'filterParam' => 'type',
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body p-0']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover mb-0'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px;'],
                    ],
                    [
                        'attribute' => 'user_id',
                        'format' => 'raw',
                        'value' => function (Notification $model) {
                            return $model->user ? Html::a($model->user->username, ['/admin/users/view', 'id' => $model->user_id]) : '-';
                        },
                    ],
                    [
                        'attribute' => 'type',
                        'format' => 'raw',
                        'value' => function (Notification $model) {
                            return Html::tag('span', $model->type, ['class' => 'badge ' . str_replace('text-', 'bg-', $model->getTypeClass())]);
                        },
                    ],
                    'title',
                    [
                        'attribute' => 'source',
                    ],
                    [
                        'label' => T::t('Status'),
                        'format' => 'raw',
                        'value' => function (Notification $model) {
                            if ($model->isDismissed()) {
                                return Html::tag('span', T::t('Dismissed'), ['class' => 'badge bg-secondary']);
                            }
                            if ($model->isRead()) {
                                return Html::tag('span', T::t('Read'), ['class' => 'badge bg-success']);
                            }
                            return Html::tag('span', T::t('Unread'), ['class' => 'badge bg-primary']);
                        },
                    ],
                    [
                        'attribute' => 'created_at',
                        'format' => 'datetime',
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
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
