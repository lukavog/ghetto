<?php

/**
 * Campaign Recipients View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var string|null $status
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\EmailCampaignRecipient;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Recipients: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-campaigns-recipients']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['view', 'id' => $model->id],
        'backLabel' => $model->name,
        'actions' => [
            [
                'label' => 'Statistics',
                'url' => ['stats', 'id' => $model->id],
                'icon' => 'fas fa-chart-bar',
                'class' => 'btn-outline-info',
            ],
            [
                'label' => 'Export CSV',
                'url' => ['export-recipients', 'id' => $model->id],
                'icon' => 'fas fa-download',
                'class' => 'btn-outline-secondary',
            ],
        ],
    ]);

    // Filter tabs
    echo Html::beginTag('ul', ['class' => 'nav nav-tabs mb-3']);
        $filters = [
            '' => T::t('All') . ' (' . $model->total_recipients . ')',
            EmailCampaignRecipient::STATUS_SENT => T::t('Sent') . ' (' . $model->sent_count . ')',
            EmailCampaignRecipient::STATUS_FAILED => T::t('Failed') . ' (' . $model->failed_count . ')',
            'opened' => T::t('Opened') . ' (' . $model->opened_count . ')',
            'clicked' => T::t('Clicked') . ' (' . $model->clicked_count . ')',
        ];
        foreach ($filters as $key => $label) {
            $active = ($status === $key || ($status === null && $key === '')) ? ' active' : '';
            echo Html::tag('li',
                Html::a($label, ['recipients', 'id' => $model->id, 'status' => $key ?: null], ['class' => 'nav-link' . $active]),
                ['class' => 'nav-item']
            );
        }
    echo Html::endTag('ul');

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover table-sm'],
                'columns' => [
                    [
                        'label' => T::t('Email'),
                        'format' => 'raw',
                        'value' => function ($model) {
                            $email = Html::encode($model->email);
                            $name = $model->name ? Html::tag('small', Html::encode($model->name), ['class' => 'd-block text-muted']) : '';
                            return $email . $name;
                        },
                    ],
                    [
                        'label' => T::t('Source'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            if ($model->subscriber_id) {
                                return Html::tag('span', T::t('Subscriber'), ['class' => 'badge bg-info']);
                            }
                            if ($model->contact_id) {
                                return Html::tag('span', T::t('Contact'), ['class' => 'badge bg-success']);
                            }
                            if ($model->user_id) {
                                return Html::tag('span', T::t('User'), ['class' => 'badge bg-primary']);
                            }
                            return Html::tag('span', T::t('Manual'), ['class' => 'badge bg-secondary']);
                        },
                    ],
                    [
                        'label' => T::t('Status'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            $statusClasses = [
                                EmailCampaignRecipient::STATUS_PENDING => 'bg-secondary',
                                EmailCampaignRecipient::STATUS_QUEUED => 'bg-info',
                                EmailCampaignRecipient::STATUS_SENT => 'bg-success',
                                EmailCampaignRecipient::STATUS_FAILED => 'bg-danger',
                                EmailCampaignRecipient::STATUS_BOUNCED => 'bg-warning',
                                EmailCampaignRecipient::STATUS_UNSUBSCRIBED => 'bg-dark',
                            ];
                            $class = $statusClasses[$model->status] ?? 'bg-secondary';
                            return Html::tag('span', ucfirst($model->status), ['class' => 'badge ' . $class]);
                        },
                    ],
                    [
                        'label' => T::t('Sent'),
                        'headerOptions' => ['style' => 'width: 140px'],
                        'value' => function ($model) {
                            return $model->sent_at ? Yii::$app->formatter->asDatetime($model->sent_at, 'short') : '-';
                        },
                    ],
                    [
                        'label' => T::t('Opened'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 140px'],
                        'value' => function ($model) {
                            if ($model->opened_at) {
                                return Html::tag('span',
                                    Html::tag('i', '', ['class' => 'fas fa-check text-success me-1']) .
                                    Yii::$app->formatter->asDatetime($model->opened_at, 'short'),
                                    ['class' => 'small']
                                );
                            }
                            return '-';
                        },
                    ],
                    [
                        'label' => T::t('Clicked'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 140px'],
                        'value' => function ($model) {
                            if ($model->clicked_at) {
                                return Html::tag('span',
                                    Html::tag('i', '', ['class' => 'fas fa-check text-success me-1']) .
                                    Yii::$app->formatter->asDatetime($model->clicked_at, 'short'),
                                    ['class' => 'small']
                                );
                            }
                            return '-';
                        },
                    ],
                    [
                        'label' => T::t('Error'),
                        'attribute' => 'error_message',
                        'headerOptions' => ['style' => 'width: 200px'],
                        'value' => function ($model) {
                            return $model->error_message ? substr($model->error_message, 0, 50) . '...' : '-';
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
