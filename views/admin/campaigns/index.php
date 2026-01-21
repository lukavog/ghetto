<?php

/**
 * Campaigns Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var app\models\search\EmailCampaignSearch $searchModel
 * @var array $stats
 * @var string|null $status
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\EmailCampaign;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\FilterTabs;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Email Campaigns');

echo Html::beginTag('div', ['class' => 'admin-campaigns-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Create and manage email marketing campaigns.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Campaign',
        'actions' => [
            ['label' => 'Manage Lists', 'url' => ['/admin/campaign-lists'], 'icon' => 'fas fa-list', 'class' => 'btn-outline-secondary'],
        ],
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total'] ?? 0, 'label' => 'Total Campaigns', 'color' => 'primary'],
            ['value' => $stats['draft'] ?? 0, 'label' => 'Drafts', 'color' => 'warning'],
            ['value' => $stats['scheduled'] ?? 0, 'label' => 'Scheduled', 'color' => 'info'],
            ['value' => $stats['sent'] ?? 0, 'label' => 'Sent', 'color' => 'success'],
        ],
    ]);

    echo FilterTabs::widget([
        'filters' => [
            '' => ['label' => 'All', 'count' => $stats['total'] ?? 0],
            EmailCampaign::STATUS_DRAFT => ['label' => 'Drafts', 'count' => $stats['draft'] ?? 0, 'badgeClass' => 'bg-warning'],
            EmailCampaign::STATUS_SCHEDULED => ['label' => 'Scheduled', 'count' => $stats['scheduled'] ?? 0, 'badgeClass' => 'bg-info'],
            EmailCampaign::STATUS_SENDING => ['label' => 'Sending', 'count' => $stats['sending'] ?? 0, 'badgeClass' => 'bg-primary'],
            EmailCampaign::STATUS_SENT => ['label' => 'Sent', 'count' => $stats['sent'] ?? 0, 'badgeClass' => 'bg-success'],
        ],
        'currentFilter' => $status,
        'filterParam' => 'status',
    ]);

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'label' => T::t('Campaign'),
                        'format' => 'raw',
                        'value' => function ($model) {
                            $name = Html::encode($model->name);
                            $subject = Html::tag('small', Html::encode($model->subject), ['class' => 'd-block text-muted']);
                            return $name . $subject;
                        },
                    ],
                    [
                        'label' => T::t('Status'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]);
                        },
                    ],
                    [
                        'label' => T::t('Recipients'),
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            return Yii::$app->formatter->asInteger($model->total_recipients);
                        },
                    ],
                    [
                        'label' => T::t('Sent'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 120px'],
                        'value' => function ($model) {
                            if ($model->total_recipients > 0) {
                                $percent = round(($model->sent_count / $model->total_recipients) * 100);
                                return Html::tag('div',
                                    Html::tag('div', '', ['class' => 'progress-bar bg-success', 'style' => 'width: ' . $percent . '%']),
                                    ['class' => 'progress', 'style' => 'height: 6px']
                                ) . Html::tag('small', $model->sent_count . '/' . $model->total_recipients, ['class' => 'text-muted']);
                            }
                            return '-';
                        },
                    ],
                    [
                        'label' => T::t('Opens'),
                        'headerOptions' => ['style' => 'width: 80px'],
                        'value' => function ($model) {
                            if ($model->sent_count > 0) {
                                $rate = round(($model->opened_count / $model->sent_count) * 100, 1);
                                return $rate . '%';
                            }
                            return '-';
                        },
                    ],
                    [
                        'label' => T::t('Clicks'),
                        'headerOptions' => ['style' => 'width: 80px'],
                        'value' => function ($model) {
                            if ($model->sent_count > 0) {
                                $rate = round(($model->clicked_count / $model->sent_count) * 100, 1);
                                return $rate . '%';
                            }
                            return '-';
                        },
                    ],
                    [
                        'label' => T::t('Scheduled'),
                        'headerOptions' => ['style' => 'width: 140px'],
                        'value' => function ($model) {
                            if ($model->scheduled_at) {
                                return Yii::$app->formatter->asDatetime($model->scheduled_at, 'short');
                            }
                            return '-';
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            $items = [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                            ];

                            // Edit only if not sent
                            if ($model->status !== EmailCampaign::STATUS_SENT) {
                                $items[] = AdminActionsDropdown::editItem(['update', 'id' => $model->id]);
                            }

                            $items[] = AdminActionsDropdown::item('Statistics', ['stats', 'id' => $model->id], 'fas fa-chart-bar', ['class' => 'text-info']);
                            $items[] = AdminActionsDropdown::item('Duplicate', ['duplicate', 'id' => $model->id], 'fas fa-copy', ['type' => 'ajax']);
                            $items[] = AdminActionsDropdown::divider();
                            $items[] = AdminActionsDropdown::deleteItem(['delete', 'id' => $model->id]);

                            return $items;
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
