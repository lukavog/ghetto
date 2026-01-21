<?php

/**
 * Campaign List View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaignList $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = $model->name;

echo Html::beginTag('div', ['class' => 'admin-campaign-lists-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Campaign Lists'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Preview Recipients',
                'url' => ['preview-recipients', 'id' => $model->id],
                'icon' => 'fas fa-users',
                'class' => 'btn-outline-secondary',
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main details
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // List Details card
            echo AdminCard::widget([
                'title' => T::t('List Details'),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        [
                            'label' => T::t('Name'),
                            'value' => $model->name,
                        ],
                        [
                            'label' => T::t('Description'),
                            'value' => $model->description ?: '-',
                        ],
                        [
                            'label' => T::t('Organization'),
                            'value' => $model->organization ? $model->organization->name : T::t('Site-wide'),
                        ],
                        [
                            'label' => T::t('Recipients'),
                            'format' => 'raw',
                            'value' => Html::tag('span', Yii::$app->formatter->asInteger($model->recipient_count), ['class' => 'badge bg-primary fs-6']),
                        ],
                        [
                            'label' => T::t('Last Synced'),
                            'value' => $model->last_synced_at ? Yii::$app->formatter->asDatetime($model->last_synced_at) : T::t('Never'),
                        ],
                        [
                            'label' => T::t('Created'),
                            'value' => Yii::$app->formatter->asDatetime($model->created_at),
                        ],
                    ],
                ]),
            ]);

            // Criteria card
            $criteria = $model->getCriteriaArray();
            echo AdminCard::widget([
                'title' => T::t('Audience Criteria'),
                'icon' => 'fas fa-filter',
                'content' => function () use ($criteria) {
                    $html = '';

                    // Sources
                    $sources = $criteria['sources'] ?? [];
                    if (!empty($sources)) {
                        $html .= Html::tag('h6', T::t('Sources'));
                        $html .= Html::beginTag('ul', ['class' => 'list-unstyled mb-3']);
                        foreach ($sources as $source => $enabled) {
                            if ($enabled) {
                                $icon = [
                                    'subscribers' => 'fas fa-envelope',
                                    'contacts' => 'fas fa-address-book',
                                    'users' => 'fas fa-users',
                                ][$source] ?? 'fas fa-check';
                                $label = [
                                    'subscribers' => T::t('Newsletter Subscribers'),
                                    'contacts' => T::t('CRM Contacts'),
                                    'users' => T::t('Registered Users'),
                                ][$source] ?? ucfirst($source);
                                $html .= Html::tag('li',
                                    Html::tag('i', '', ['class' => $icon . ' text-primary me-2']) . $label
                                );
                            }
                        }
                        $html .= Html::endTag('ul');
                    }

                    // Filters
                    $filters = $criteria['filters'] ?? [];
                    if (!empty($filters)) {
                        $html .= Html::tag('h6', T::t('Filters'));
                        $html .= Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                        foreach ($filters as $filter => $value) {
                            if ($value) {
                                $html .= Html::tag('li', ucfirst(str_replace('_', ' ', $filter)) . ': ' . Html::encode($value));
                            }
                        }
                        $html .= Html::endTag('ul');
                    }

                    if (empty($sources) && empty($filters)) {
                        $html .= Html::tag('p', T::t('No criteria defined.'), ['class' => 'text-muted mb-0']);
                    }

                    return $html;
                },
            ]);

            // Campaigns using this list
            $campaigns = $model->getCampaigns()->all();
            if (!empty($campaigns)) {
                echo AdminCard::widget([
                    'title' => T::t('Campaigns Using This List'),
                    'icon' => 'fas fa-megaphone',
                    'content' => function () use ($campaigns) {
                        $html = Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
                        foreach ($campaigns as $campaign) {
                            $html .= Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center px-0']);
                                $html .= Html::a(Html::encode($campaign->name), ['/admin/campaigns/view', 'id' => $campaign->id]);
                                $html .= Html::tag('span', $campaign->getStatusLabel(), ['class' => 'badge ' . $campaign->getStatusBadgeClass()]);
                            $html .= Html::endTag('li');
                        }
                        $html .= Html::endTag('ul');
                        return $html;
                    },
                ]);
            }

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => 'Sync Recipients',
                        'url' => ['sync', 'id' => $model->id],
                        'icon' => 'fas fa-sync',
                        'class' => 'btn-info',
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Preview Recipients',
                        'url' => ['preview-recipients', 'id' => $model->id],
                        'icon' => 'fas fa-users',
                        'class' => 'btn-outline-primary',
                    ],
                    [
                        'label' => 'Create Campaign with List',
                        'url' => ['/admin/campaigns/create', 'list_id' => $model->id],
                        'icon' => 'fas fa-plus',
                        'class' => 'btn-outline-success',
                    ],
                    [
                        'label' => 'Delete List',
                        'url' => ['delete', 'id' => $model->id],
                        'icon' => 'fas fa-trash',
                        'class' => 'btn-outline-danger',
                        'options' => [
                            'data-confirm' => T::t('Are you sure you want to delete this list?'),
                            'data-method' => 'post',
                        ],
                    ],
                ],
            ]);

            // Stats card
            echo AdminCard::widget([
                'title' => T::t('Statistics'),
                'icon' => 'fas fa-chart-pie',
                'content' => function () use ($model) {
                    $stats = [
                        ['label' => T::t('Total Recipients'), 'value' => $model->recipient_count],
                        ['label' => T::t('Campaigns'), 'value' => $model->getCampaigns()->count()],
                    ];

                    $html = Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
                    foreach ($stats as $stat) {
                        $html .= Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center px-0 py-2']);
                            $html .= Html::tag('span', $stat['label'], ['class' => 'small']);
                            $html .= Html::tag('span', $stat['value'], ['class' => 'badge bg-primary']);
                        $html .= Html::endTag('li');
                    }
                    $html .= Html::endTag('ul');
                    return $html;
                },
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
