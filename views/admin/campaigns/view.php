<?php

/**
 * Campaign View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 * @var array $stats
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\models\EmailCampaign;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\QuickActionsCard;

$this->title = $model->name;

echo Html::beginTag('div', ['class' => 'admin-campaigns-view']);

    // Header with actions
    $headerActions = [
        [
            'label' => 'Edit',
            'url' => ['update', 'id' => $model->id],
            'icon' => 'fas fa-edit',
            'class' => 'btn-primary',
            'visible' => $model->status === EmailCampaign::STATUS_DRAFT,
        ],
        [
            'label' => 'Statistics',
            'url' => ['stats', 'id' => $model->id],
            'icon' => 'fas fa-chart-bar',
            'class' => 'btn-info',
        ],
        [
            'label' => 'Recipients',
            'url' => ['recipients', 'id' => $model->id],
            'icon' => 'fas fa-users',
            'class' => 'btn-outline-secondary',
        ],
        [
            'label' => 'Duplicate',
            'url' => ['duplicate', 'id' => $model->id],
            'icon' => 'fas fa-copy',
            'class' => 'btn-outline-secondary',
            'options' => ['data-method' => 'post'],
        ],
    ];

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Campaigns'),
        'actions' => array_filter($headerActions, function ($action) {
            return !isset($action['visible']) || $action['visible'];
        }),
    ]);

    // Statistics cards
    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $model->total_recipients, 'label' => 'Recipients', 'color' => 'primary'],
            ['value' => $model->sent_count, 'label' => 'Sent', 'color' => 'success'],
            ['value' => $model->opened_count, 'label' => 'Opened', 'color' => 'info'],
            ['value' => $model->clicked_count, 'label' => 'Clicked', 'color' => 'warning'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main details
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Campaign Details card
            echo AdminCard::widget([
                'title' => T::t('Campaign Details'),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        [
                            'label' => T::t('Name'),
                            'value' => $model->name,
                        ],
                        [
                            'label' => T::t('Subject'),
                            'value' => $model->subject,
                        ],
                        [
                            'label' => T::t('Preview Text'),
                            'value' => $model->preview_text ?: '-',
                        ],
                        [
                            'label' => T::t('Status'),
                            'format' => 'raw',
                            'value' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]),
                        ],
                        [
                            'label' => T::t('Type'),
                            'value' => ucfirst($model->type),
                        ],
                        [
                            'label' => T::t('From'),
                            'value' => $model->from_name . ' <' . $model->from_email . '>',
                        ],
                        [
                            'label' => T::t('Reply To'),
                            'value' => $model->reply_to ?: '-',
                        ],
                        [
                            'label' => T::t('Organization'),
                            'value' => $model->organization ? $model->organization->name : T::t('Site-wide'),
                        ],
                    ],
                ]),
            ]);

            // Linked Entity card (if applicable)
            if ($model->linked_entity_type && $model->linked_entity_id) {
                echo AdminCard::widget([
                    'title' => T::t('Linked Content'),
                    'icon' => 'fas fa-link',
                    'content' => Html::beginTag('div', ['class' => 'd-flex align-items-center']) .
                        Html::tag('span', ucfirst($model->linked_entity_type), ['class' => 'badge bg-secondary me-2']) .
                        Html::tag('span', 'ID: ' . $model->linked_entity_id) .
                        Html::endTag('div'),
                ]);
            }

            // Email Content Preview
            echo AdminCard::widget([
                'title' => T::t('Email Content'),
                'icon' => 'fas fa-envelope',
                'headerActions' => [
                    Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-external-link-alt me-1']) . T::t('Full Preview'),
                        ['preview', 'id' => $model->id],
                        ['class' => 'btn btn-sm btn-outline-primary', 'target' => '_blank']
                    ),
                ],
                'content' => Html::beginTag('div', ['class' => 'border rounded p-3', 'style' => 'max-height: 400px; overflow-y: auto;']) .
                    ($model->content_html ?: Html::tag('p', T::t('No content yet.'), ['class' => 'text-muted mb-0'])) .
                    Html::endTag('div'),
            ]);

            // Timeline card
            echo AdminCard::widget([
                'title' => T::t('Timeline'),
                'icon' => 'fas fa-clock',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        [
                            'label' => T::t('Created'),
                            'value' => Yii::$app->formatter->asDatetime($model->created_at),
                        ],
                        [
                            'label' => T::t('Scheduled For'),
                            'value' => $model->scheduled_at ? Yii::$app->formatter->asDatetime($model->scheduled_at) : '-',
                        ],
                        [
                            'label' => T::t('Started'),
                            'value' => $model->started_at ? Yii::$app->formatter->asDatetime($model->started_at) : '-',
                        ],
                        [
                            'label' => T::t('Completed'),
                            'value' => $model->completed_at ? Yii::$app->formatter->asDatetime($model->completed_at) : '-',
                        ],
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Quick Actions
            $quickActions = [
                [
                    'label' => 'Send Now',
                    'url' => ['send', 'id' => $model->id],
                    'icon' => 'fas fa-paper-plane',
                    'class' => 'btn-success',
                    'visible' => $model->status === EmailCampaign::STATUS_DRAFT,
                    'options' => [
                        'data-confirm' => T::t('Are you sure you want to send this campaign to {count} recipients?', ['count' => $model->total_recipients]),
                        'data-method' => 'post',
                    ],
                ],
                [
                    'label' => 'Schedule',
                    'url' => ['schedule', 'id' => $model->id],
                    'icon' => 'fas fa-calendar',
                    'class' => 'btn-info',
                    'visible' => $model->status === EmailCampaign::STATUS_DRAFT,
                ],
                [
                    'label' => 'Pause',
                    'url' => ['pause', 'id' => $model->id],
                    'icon' => 'fas fa-pause',
                    'class' => 'btn-warning',
                    'visible' => $model->status === EmailCampaign::STATUS_SENDING,
                    'options' => ['data-method' => 'post'],
                ],
                [
                    'label' => 'Resume',
                    'url' => ['resume', 'id' => $model->id],
                    'icon' => 'fas fa-play',
                    'class' => 'btn-success',
                    'visible' => $model->status === EmailCampaign::STATUS_PAUSED,
                    'options' => ['data-method' => 'post'],
                ],
                [
                    'label' => 'Cancel',
                    'url' => ['cancel', 'id' => $model->id],
                    'icon' => 'fas fa-times',
                    'class' => 'btn-danger',
                    'visible' => in_array($model->status, [EmailCampaign::STATUS_SCHEDULED, EmailCampaign::STATUS_SENDING, EmailCampaign::STATUS_PAUSED]),
                    'options' => [
                        'data-confirm' => T::t('Are you sure you want to cancel this campaign?'),
                        'data-method' => 'post',
                    ],
                ],
                [
                    'label' => 'Send Test Email',
                    'url' => ['test-send', 'id' => $model->id],
                    'icon' => 'fas fa-vial',
                    'class' => 'btn-outline-primary',
                    'visible' => $model->status === EmailCampaign::STATUS_DRAFT,
                ],
                [
                    'label' => 'Build Audience',
                    'url' => ['build-audience', 'id' => $model->id],
                    'icon' => 'fas fa-users-cog',
                    'class' => 'btn-outline-secondary',
                    'visible' => $model->status === EmailCampaign::STATUS_DRAFT,
                ],
            ];

            echo QuickActionsCard::widget([
                'actions' => array_filter($quickActions, function ($action) {
                    return !isset($action['visible']) || $action['visible'];
                }),
            ]);

            // Delivery Stats card
            echo AdminCard::widget([
                'title' => T::t('Delivery Statistics'),
                'icon' => 'fas fa-chart-pie',
                'content' => $this->render('_delivery-stats', ['model' => $model]),
            ]);

            // Audience Lists card
            echo AdminCard::widget([
                'title' => T::t('Audience Lists'),
                'icon' => 'fas fa-list',
                'content' => $this->render('_lists-summary', ['model' => $model]),
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
