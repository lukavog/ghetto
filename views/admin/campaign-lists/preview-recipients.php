<?php

/**
 * Preview Recipients View
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaignList $model
 * @var array $recipients
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Preview Recipients: {name}', ['name' => $model->name]);

echo Html::beginTag('div', ['class' => 'admin-campaign-lists-preview-recipients']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['view', 'id' => $model->id],
        'backLabel' => $model->name,
        'actions' => [
            [
                'label' => 'Sync List',
                'url' => ['sync', 'id' => $model->id],
                'icon' => 'fas fa-sync',
                'class' => 'btn-outline-info',
                'options' => ['data-method' => 'post'],
            ],
        ],
    ]);

    // Summary
    echo Html::beginTag('div', ['class' => 'alert alert-info mb-4']);
        echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
        echo T::t('Showing first 100 of {total} recipients.', ['total' => $model->recipient_count]);
    echo Html::endTag('div');

    // Recipients table
    echo AdminCard::widget([
        'title' => T::t('Recipients'),
        'icon' => 'fas fa-users',
        'content' => function () use ($recipients) {
            if (empty($recipients)) {
                return Html::tag('p', T::t('No recipients found.'), ['class' => 'text-muted mb-0']);
            }

            $html = Html::beginTag('div', ['class' => 'table-responsive']);
            $html .= Html::beginTag('table', ['class' => 'table table-sm table-hover']);

            // Header
            $html .= Html::beginTag('thead');
            $html .= Html::beginTag('tr');
            $html .= Html::tag('th', T::t('Email'));
            $html .= Html::tag('th', T::t('Name'), ['style' => 'width: 200px']);
            $html .= Html::tag('th', T::t('Source'), ['style' => 'width: 120px']);
            $html .= Html::endTag('tr');
            $html .= Html::endTag('thead');

            // Body
            $html .= Html::beginTag('tbody');
            foreach ($recipients as $recipient) {
                $html .= Html::beginTag('tr');
                $html .= Html::tag('td', Html::encode($recipient['email']));
                $html .= Html::tag('td', Html::encode($recipient['name'] ?? '-'));

                // Source badge
                $sourceClass = [
                    'subscriber' => 'bg-info',
                    'contact' => 'bg-success',
                    'user' => 'bg-primary',
                ][$recipient['source']] ?? 'bg-secondary';
                $html .= Html::tag('td', Html::tag('span', ucfirst($recipient['source']), ['class' => 'badge ' . $sourceClass]));

                $html .= Html::endTag('tr');
            }
            $html .= Html::endTag('tbody');

            $html .= Html::endTag('table');
            $html .= Html::endTag('div');

            return $html;
        },
    ]);

echo Html::endTag('div');
