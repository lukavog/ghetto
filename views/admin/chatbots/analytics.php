<?php

/**
 * Admin chatbot analytics view
 *
 * @var \yii\web\View $this
 * @var \app\models\ChatBot[] $chatbots
 * @var \app\models\ChatBot|null $selectedChatbot
 * @var int|null $selectedId
 * @var array $summary
 * @var array $dailyStats
 * @var array $topChatbots
 * @var int $days
 */

use yii\helpers\Html;
use yii\helpers\Json;
use app\helpers\T;

$this->title = T::t('ChatBot Analytics');
$this->params['breadcrumbs'][] = ['label' => T::t('Admin'), 'url' => ['/admin']];
$this->params['breadcrumbs'][] = ['label' => T::t('ChatBots'), 'url' => ['index']];
$this->params['breadcrumbs'][] = T::t('Analytics');

// Prepare chart data
$chartLabels = [];
$chartMessages = [];
$chartSessions = [];
$chartCosts = [];

foreach ($dailyStats as $stat) {
    $chartLabels[] = date('M j', strtotime($stat['date']));
    $chartMessages[] = (int)$stat['messages'];
    $chartSessions[] = (int)$stat['sessions'];
    $chartCosts[] = (float)$stat['cost'];
}

echo Html::beginTag('div', ['class' => 'chatbot-analytics']);

    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::tag('h1', Html::encode($this->title), ['class' => 'h3 mb-0']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-1']) . T::t('Back to ChatBots'),
            ['index'],
            ['class' => 'btn btn-outline-secondary']
        );
    echo Html::endTag('div');

    // Filters
    echo Html::beginTag('div', ['class' => 'card mb-4']);
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo Html::beginForm(['analytics'], 'get', ['class' => 'row g-3']);
                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::label(T::t('ChatBot'), 'id', ['class' => 'form-label']);
                    $chatbotOptions = ['' => T::t('All ChatBots')];
                    foreach ($chatbots as $bot) {
                        $chatbotOptions[$bot->id] = $bot->name . ' (' . $bot->title . ')';
                    }
                    echo Html::dropDownList('id', $selectedId, $chatbotOptions, ['class' => 'form-select']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo Html::label(T::t('Time Period'), 'days', ['class' => 'form-label']);
                    echo Html::dropDownList('days', $days, [
                        7 => T::t('Last 7 days'),
                        30 => T::t('Last 30 days'),
                        90 => T::t('Last 90 days'),
                        365 => T::t('Last year'),
                    ], ['class' => 'form-select']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'col-md-4 d-flex align-items-end']);
                    echo Html::submitButton(T::t('Apply'), ['class' => 'btn btn-primary']);
                echo Html::endTag('div');
            echo Html::endForm();
        echo Html::endTag('div');
    echo Html::endTag('div');

    // Summary Cards
    echo Html::beginTag('div', ['class' => 'row g-4 mb-4']);

        echo Html::beginTag('div', ['class' => 'col-md-3']);
            echo Html::beginTag('div', ['class' => 'card h-100']);
                echo Html::beginTag('div', ['class' => 'card-body text-center']);
                    echo Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-users fa-2x text-primary']), ['class' => 'mb-2']);
                    echo Html::tag('h3', number_format($summary['total_sessions'] ?? 0), ['class' => 'mb-1']);
                    echo Html::tag('div', T::t('Sessions'), ['class' => 'text-muted']);
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-3']);
            echo Html::beginTag('div', ['class' => 'card h-100']);
                echo Html::beginTag('div', ['class' => 'card-body text-center']);
                    echo Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-comments fa-2x text-success']), ['class' => 'mb-2']);
                    echo Html::tag('h3', number_format($summary['total_messages'] ?? 0), ['class' => 'mb-1']);
                    echo Html::tag('div', T::t('Messages'), ['class' => 'text-muted']);
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-3']);
            echo Html::beginTag('div', ['class' => 'card h-100']);
                echo Html::beginTag('div', ['class' => 'card-body text-center']);
                    echo Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-microchip fa-2x text-info']), ['class' => 'mb-2']);
                    echo Html::tag('h3', number_format($summary['total_tokens'] ?? 0), ['class' => 'mb-1']);
                    echo Html::tag('div', T::t('Tokens Used'), ['class' => 'text-muted']);
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-3']);
            echo Html::beginTag('div', ['class' => 'card h-100']);
                echo Html::beginTag('div', ['class' => 'card-body text-center']);
                    echo Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-dollar-sign fa-2x text-warning']), ['class' => 'mb-2']);
                    echo Html::tag('h3', '$' . number_format($summary['estimated_cost'] ?? 0, 2), ['class' => 'mb-1']);
                    echo Html::tag('div', T::t('Estimated Cost'), ['class' => 'text-muted']);
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');

    // Chart
    if (!empty($dailyStats)) {
        echo Html::beginTag('div', ['class' => 'card mb-4']);
            echo Html::beginTag('div', ['class' => 'card-header']);
                echo Html::tag('h5', T::t('Usage Over Time'), ['class' => 'card-title mb-0']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);
                echo Html::tag('canvas', '', ['id' => 'usageChart', 'height' => '300']);
            echo Html::endTag('div');
        echo Html::endTag('div');
    }

    // Top ChatBots (when viewing all)
    if (!$selectedId && !empty($topChatbots)) {
        echo Html::beginTag('div', ['class' => 'card mb-4']);
            echo Html::beginTag('div', ['class' => 'card-header']);
                echo Html::tag('h5', T::t('Top ChatBots'), ['class' => 'card-title mb-0']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body p-0']);
                echo Html::beginTag('table', ['class' => 'table table-hover mb-0']);
                    echo Html::beginTag('thead');
                        echo Html::beginTag('tr');
                            echo Html::tag('th', T::t('ChatBot'));
                            echo Html::tag('th', T::t('Messages'), ['class' => 'text-end']);
                            echo Html::tag('th', T::t('Sessions'), ['class' => 'text-end']);
                            echo Html::tag('th', T::t('Cost'), ['class' => 'text-end']);
                        echo Html::endTag('tr');
                    echo Html::endTag('thead');
                    echo Html::beginTag('tbody');
                        foreach ($topChatbots as $bot) {
                            $chatbotModel = \app\models\ChatBot::findOne($bot['chatbot_id']);
                            echo Html::beginTag('tr');
                                echo Html::tag('td', $chatbotModel ? Html::encode($chatbotModel->name) : 'ID: ' . $bot['chatbot_id']);
                                echo Html::tag('td', number_format($bot['total_messages']), ['class' => 'text-end']);
                                echo Html::tag('td', number_format($bot['total_sessions']), ['class' => 'text-end']);
                                echo Html::tag('td', '$' . number_format($bot['total_cost'], 2), ['class' => 'text-end']);
                            echo Html::endTag('tr');
                        }
                    echo Html::endTag('tbody');
                echo Html::endTag('table');
            echo Html::endTag('div');
        echo Html::endTag('div');
    }

    // Additional Stats
    echo Html::beginTag('div', ['class' => 'row g-4']);
        echo Html::beginTag('div', ['class' => 'col-md-6']);
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5', T::t('Message Breakdown'), ['class' => 'card-title mb-0']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between mb-2']);
                        echo Html::tag('span', T::t('User Messages:'));
                        echo Html::tag('strong', number_format($summary['user_messages'] ?? 0));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between mb-2']);
                        echo Html::tag('span', T::t('Bot Responses:'));
                        echo Html::tag('strong', number_format($summary['bot_messages'] ?? 0));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between']);
                        echo Html::tag('span', T::t('Errors:'));
                        echo Html::tag('strong', number_format($summary['total_errors'] ?? 0), ['class' => ($summary['total_errors'] ?? 0) > 0 ? 'text-danger' : '']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-md-6']);
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5', T::t('Token Usage'), ['class' => 'card-title mb-0']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between mb-2']);
                        echo Html::tag('span', T::t('Input Tokens:'));
                        echo Html::tag('strong', number_format($summary['input_tokens'] ?? 0));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between mb-2']);
                        echo Html::tag('span', T::t('Output Tokens:'));
                        echo Html::tag('strong', number_format($summary['output_tokens'] ?? 0));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between']);
                        echo Html::tag('span', T::t('Avg Response Time:'));
                        $avgTime = $summary['avg_response_time'] ?? 0;
                        $timeStr = $avgTime > 0 ? ($avgTime < 1000 ? $avgTime . 'ms' : number_format($avgTime / 1000, 2) . 's') : '-';
                        echo Html::tag('strong', $timeStr);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// Chart.js
if (!empty($dailyStats)) {
    $this->registerJsFile('@web/js/chart.min.js', ['position' => \yii\web\View::POS_END]);
    $chartData = Json::htmlEncode([
        'labels' => $chartLabels,
        'messages' => $chartMessages,
        'sessions' => $chartSessions,
    ]);
    $this->registerJs("
        const ctx = document.getElementById('usageChart').getContext('2d');
        const chartData = {$chartData};
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: '" . T::t('Messages') . "',
                        data: chartData.messages,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: '" . T::t('Sessions') . "',
                        data: chartData.sessions,
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        fill: true,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    ", \yii\web\View::POS_READY);
}
