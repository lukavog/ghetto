<?php

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

/**
 * Email Log View
 *
 * @var yii\web\View $this
 * @var app\models\EmailLog $model
 */

$this->title = T::t('Email Log #{id}', ['id' => $model->id]);

echo Html::beginTag('div', ['class' => 'admin-email-log-view']);

    // Header with back button
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Email Logs'),
    ]);

    // Email details card
    echo AdminCard::widget([
        'title' => T::t('Email Details'),
        'icon' => 'fas fa-envelope',
        'content' => DetailView::widget([
            'model' => $model,
            'options' => ['class' => 'table table-striped detail-view'],
            'attributes' => [
                'id',
                'tracking_id',
                [
                    'attribute' => 'template_key',
                    'value' => $model->getTemplateLabel(),
                ],
                'recipient_email:email',
                'recipient_name',
                [
                    'attribute' => 'user_id',
                    'value' => $model->user ? Html::a($model->user->username, ['/admin/users/view', 'id' => $model->user_id]) : T::t('Guest'),
                    'format' => 'raw',
                ],
                'subject',
                [
                    'attribute' => 'status',
                    'value' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]),
                    'format' => 'raw',
                ],
                [
                    'attribute' => 'opened_at',
                    'value' => $model->opened_at ? Yii::$app->formatter->asDatetime($model->opened_at) : T::t('Not opened'),
                ],
                'open_count',
                [
                    'attribute' => 'last_opened_at',
                    'value' => $model->last_opened_at ? Yii::$app->formatter->asDatetime($model->last_opened_at) : '-',
                ],
                'opened_ip',
                'opened_user_agent',
                [
                    'attribute' => 'clicked_at',
                    'value' => $model->clicked_at ? Yii::$app->formatter->asDatetime($model->clicked_at) : T::t('Not clicked'),
                ],
                'click_count',
                [
                    'attribute' => 'error_message',
                    'visible' => !empty($model->error_message),
                    'format' => 'raw',
                    'value' => Html::tag('code', Html::encode($model->error_message), ['class' => 'text-danger']),
                ],
                [
                    'attribute' => 'metadata',
                    'format' => 'raw',
                    'value' => function ($model) {
                        $data = $model->getMetadataArray();
                        return $data ? Html::tag('pre', Html::encode(json_encode($data, JSON_PRETTY_PRINT)), ['class' => 'bg-light p-2 rounded']) : '-';
                    },
                ],
                'ip_address',
                'created_at:datetime',
                'updated_at:datetime',
            ],
        ]),
    ]);

echo Html::endTag('div');
