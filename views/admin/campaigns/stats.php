<?php

/**
 * Campaign Statistics View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 * @var array $hourlyStats
 * @var array $topLinks
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\AdminStatsRow;

$this->title = T::t('Statistics: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-campaigns-stats']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['view', 'id' => $model->id],
        'backLabel' => $model->name,
        'actions' => [
            [
                'label' => 'Recipients',
                'url' => ['recipients', 'id' => $model->id],
                'icon' => 'fas fa-users',
                'class' => 'btn-outline-primary',
            ],
            [
                'label' => 'Export Stats',
                'url' => ['export-stats', 'id' => $model->id],
                'icon' => 'fas fa-download',
                'class' => 'btn-outline-secondary',
            ],
        ],
    ]);

    // Main statistics
    $total = $model->total_recipients ?: 1;
    $openRate = $model->sent_count > 0 ? round(($model->opened_count / $model->sent_count) * 100, 1) : 0;
    $clickRate = $model->sent_count > 0 ? round(($model->clicked_count / $model->sent_count) * 100, 1) : 0;
    $bounceRate = $model->sent_count > 0 ? round(($model->bounced_count / $model->sent_count) * 100, 1) : 0;
    $unsubRate = $model->sent_count > 0 ? round(($model->unsubscribed_count / $model->sent_count) * 100, 1) : 0;

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $model->total_recipients, 'label' => 'Total Recipients', 'color' => 'primary'],
            ['value' => $model->sent_count, 'label' => 'Successfully Sent', 'color' => 'success'],
            ['value' => $openRate . '%', 'label' => 'Open Rate', 'color' => 'info'],
            ['value' => $clickRate . '%', 'label' => 'Click Rate', 'color' => 'warning'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Left column - Detailed metrics
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Delivery Overview
            echo AdminCard::widget([
                'title' => T::t('Delivery Overview'),
                'icon' => 'fas fa-chart-bar',
                'content' => function () use ($model, $total) {
                    $metrics = [
                        ['label' => T::t('Sent'), 'count' => $model->sent_count, 'percent' => round(($model->sent_count / $total) * 100, 1), 'color' => 'success'],
                        ['label' => T::t('Failed'), 'count' => $model->failed_count, 'percent' => round(($model->failed_count / $total) * 100, 1), 'color' => 'danger'],
                        ['label' => T::t('Pending'), 'count' => $total - $model->sent_count - $model->failed_count, 'percent' => round((($total - $model->sent_count - $model->failed_count) / $total) * 100, 1), 'color' => 'secondary'],
                    ];

                    $html = Html::beginTag('div', ['class' => 'row']);
                    foreach ($metrics as $metric) {
                        $html .= Html::beginTag('div', ['class' => 'col-md-4 mb-3']);
                            $html .= Html::beginTag('div', ['class' => 'text-center']);
                                $html .= Html::tag('h3', $metric['count'], ['class' => 'mb-0 text-' . $metric['color']]);
                                $html .= Html::tag('small', $metric['label'] . ' (' . $metric['percent'] . '%)', ['class' => 'text-muted']);
                            $html .= Html::endTag('div');
                        $html .= Html::endTag('div');
                    }
                    $html .= Html::endTag('div');

                    // Progress bar
                    $html .= Html::tag('div',
                        Html::tag('div', '', ['class' => 'progress-bar bg-success', 'style' => 'width: ' . $metrics[0]['percent'] . '%']) .
                        Html::tag('div', '', ['class' => 'progress-bar bg-danger', 'style' => 'width: ' . $metrics[1]['percent'] . '%']) .
                        Html::tag('div', '', ['class' => 'progress-bar bg-secondary', 'style' => 'width: ' . $metrics[2]['percent'] . '%']),
                        ['class' => 'progress', 'style' => 'height: 20px']
                    );

                    return $html;
                },
            ]);

            // Engagement Metrics
            echo AdminCard::widget([
                'title' => T::t('Engagement Metrics'),
                'icon' => 'fas fa-mouse-pointer',
                'content' => function () use ($model, $openRate, $clickRate, $bounceRate, $unsubRate) {
                    $metrics = [
                        ['label' => T::t('Opened'), 'count' => $model->opened_count, 'rate' => $openRate, 'color' => 'info', 'icon' => 'fas fa-envelope-open'],
                        ['label' => T::t('Clicked'), 'count' => $model->clicked_count, 'rate' => $clickRate, 'color' => 'warning', 'icon' => 'fas fa-mouse-pointer'],
                        ['label' => T::t('Bounced'), 'count' => $model->bounced_count, 'rate' => $bounceRate, 'color' => 'danger', 'icon' => 'fas fa-exclamation-triangle'],
                        ['label' => T::t('Unsubscribed'), 'count' => $model->unsubscribed_count, 'rate' => $unsubRate, 'color' => 'secondary', 'icon' => 'fas fa-user-minus'],
                    ];

                    $html = Html::beginTag('div', ['class' => 'row']);
                    foreach ($metrics as $metric) {
                        $html .= Html::beginTag('div', ['class' => 'col-md-3 mb-3']);
                            $html .= Html::beginTag('div', ['class' => 'card border-' . $metric['color']]);
                                $html .= Html::beginTag('div', ['class' => 'card-body text-center']);
                                    $html .= Html::tag('i', '', ['class' => $metric['icon'] . ' fa-2x text-' . $metric['color'] . ' mb-2']);
                                    $html .= Html::tag('h4', $metric['rate'] . '%', ['class' => 'mb-0']);
                                    $html .= Html::tag('small', $metric['label'], ['class' => 'text-muted d-block']);
                                    $html .= Html::tag('small', '(' . $metric['count'] . ')', ['class' => 'text-muted']);
                                $html .= Html::endTag('div');
                            $html .= Html::endTag('div');
                        $html .= Html::endTag('div');
                    }
                    $html .= Html::endTag('div');

                    return $html;
                },
            ]);

            // Top Clicked Links (if available)
            if (!empty($topLinks)) {
                echo AdminCard::widget([
                    'title' => T::t('Top Clicked Links'),
                    'icon' => 'fas fa-link',
                    'content' => function () use ($topLinks) {
                        $html = Html::beginTag('table', ['class' => 'table table-sm']);
                        $html .= Html::beginTag('thead');
                            $html .= Html::tag('tr',
                                Html::tag('th', T::t('URL')) .
                                Html::tag('th', T::t('Clicks'), ['style' => 'width: 100px'])
                            );
                        $html .= Html::endTag('thead');
                        $html .= Html::beginTag('tbody');
                        foreach ($topLinks as $link) {
                            $html .= Html::beginTag('tr');
                                $html .= Html::tag('td', Html::a(Html::encode($link['url']), $link['url'], ['target' => '_blank', 'class' => 'small']));
                                $html .= Html::tag('td', Html::tag('span', $link['clicks'], ['class' => 'badge bg-primary']));
                            $html .= Html::endTag('tr');
                        }
                        $html .= Html::endTag('tbody');
                        $html .= Html::endTag('table');
                        return $html;
                    },
                ]);
            }

        echo Html::endTag('div');

        // Right column - Timeline & Details
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Campaign Details
            echo AdminCard::widget([
                'title' => T::t('Campaign Details'),
                'icon' => 'fas fa-info-circle',
                'content' => function () use ($model) {
                    $items = [
                        T::t('Subject') => Html::encode($model->subject),
                        T::t('From') => Html::encode($model->from_name . ' <' . $model->from_email . '>'),
                        T::t('Type') => ucfirst($model->type),
                        T::t('Status') => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]),
                    ];

                    $html = Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
                    foreach ($items as $label => $value) {
                        $html .= Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between px-0 py-2']);
                            $html .= Html::tag('span', $label, ['class' => 'text-muted small']);
                            $html .= Html::tag('span', $value, ['class' => 'small']);
                        $html .= Html::endTag('li');
                    }
                    $html .= Html::endTag('ul');
                    return $html;
                },
            ]);

            // Timeline
            echo AdminCard::widget([
                'title' => T::t('Timeline'),
                'icon' => 'fas fa-clock',
                'content' => function () use ($model) {
                    $events = [];
                    if ($model->created_at) {
                        $events[] = ['time' => $model->created_at, 'label' => T::t('Created'), 'icon' => 'fas fa-plus'];
                    }
                    if ($model->scheduled_at) {
                        $events[] = ['time' => $model->scheduled_at, 'label' => T::t('Scheduled'), 'icon' => 'fas fa-calendar'];
                    }
                    if ($model->started_at) {
                        $events[] = ['time' => $model->started_at, 'label' => T::t('Started Sending'), 'icon' => 'fas fa-paper-plane'];
                    }
                    if ($model->completed_at) {
                        $events[] = ['time' => $model->completed_at, 'label' => T::t('Completed'), 'icon' => 'fas fa-check'];
                    }

                    $html = Html::beginTag('ul', ['class' => 'list-unstyled mb-0']);
                    foreach ($events as $event) {
                        $html .= Html::beginTag('li', ['class' => 'mb-2']);
                            $html .= Html::tag('i', '', ['class' => $event['icon'] . ' text-muted me-2']);
                            $html .= Html::tag('strong', $event['label'], ['class' => 'small']);
                            $html .= Html::tag('br');
                            $html .= Html::tag('small', Yii::$app->formatter->asDatetime($event['time']), ['class' => 'text-muted ms-4']);
                        $html .= Html::endTag('li');
                    }
                    $html .= Html::endTag('ul');
                    return $html;
                },
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
