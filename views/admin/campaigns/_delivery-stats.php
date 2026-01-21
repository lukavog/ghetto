<?php

/**
 * Delivery Statistics Partial
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

// Calculate percentages
$total = $model->total_recipients ?: 1;
$sentPercent = round(($model->sent_count / $total) * 100, 1);
$openRate = $model->sent_count > 0 ? round(($model->opened_count / $model->sent_count) * 100, 1) : 0;
$clickRate = $model->sent_count > 0 ? round(($model->clicked_count / $model->sent_count) * 100, 1) : 0;
$bounceRate = $model->sent_count > 0 ? round(($model->bounced_count / $model->sent_count) * 100, 1) : 0;

echo Html::beginTag('div', ['class' => 'delivery-stats']);

    // Sent progress
    echo Html::beginTag('div', ['class' => 'mb-3']);
        echo Html::tag('div', T::t('Sent') . ': ' . $model->sent_count . '/' . $model->total_recipients, ['class' => 'd-flex justify-content-between small mb-1']);
        echo Html::tag('div',
            Html::tag('div', '', ['class' => 'progress-bar bg-success', 'style' => 'width: ' . $sentPercent . '%']),
            ['class' => 'progress', 'style' => 'height: 8px']
        );
    echo Html::endTag('div');

    // Stats list
    $stats = [
        ['label' => T::t('Open Rate'), 'value' => $openRate . '%', 'color' => 'info'],
        ['label' => T::t('Click Rate'), 'value' => $clickRate . '%', 'color' => 'warning'],
        ['label' => T::t('Bounce Rate'), 'value' => $bounceRate . '%', 'color' => 'danger'],
        ['label' => T::t('Unsubscribed'), 'value' => $model->unsubscribed_count, 'color' => 'secondary'],
        ['label' => T::t('Failed'), 'value' => $model->failed_count, 'color' => 'danger'],
    ];

    echo Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
        foreach ($stats as $stat) {
            echo Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center px-0 py-2']);
                echo Html::tag('span', $stat['label'], ['class' => 'small']);
                echo Html::tag('span', $stat['value'], ['class' => 'badge bg-' . $stat['color']]);
            echo Html::endTag('li');
        }
    echo Html::endTag('ul');

echo Html::endTag('div');
