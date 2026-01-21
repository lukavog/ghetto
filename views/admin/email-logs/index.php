<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use app\helpers\T;
use app\models\EmailLog;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

/** @var yii\web\View $this */
/** @var app\models\search\EmailLogSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $stats */
/** @var array $statsByTemplate */
/** @var array $templatesFilter */
/** @var array $statusFilter */

$this->title = T::t('Email Logs');
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'email-logs-index']);

    echo AdminIndexHeader::widget([
        'description' => 'View email delivery logs and statistics.',
        'showCreate' => false,
        'actions' => [
            ['label' => 'Export CSV', 'url' => ['export', 'EmailLogSearch' => Yii::$app->request->get('EmailLogSearch', [])], 'icon' => 'fas fa-download', 'class' => 'btn-outline-secondary'],
        ],
    ]);

    // Custom 6-column stats row for email logs
    echo Html::beginTag('div', ['class' => 'row mb-4']);
        foreach ([
            ['value' => number_format($stats['total']), 'label' => 'Total Emails', 'color' => 'light'],
            ['value' => number_format($stats['sent']), 'label' => 'Sent', 'color' => 'success'],
            ['value' => $stats['open_rate'] . '%', 'label' => 'Open Rate', 'color' => 'info'],
            ['value' => number_format($stats['opened']), 'label' => 'Opened', 'color' => 'light'],
            ['value' => number_format($stats['failed']), 'label' => 'Failed', 'color' => 'danger'],
            ['value' => $stats['delivery_rate'] . '%', 'label' => 'Delivery Rate', 'color' => 'light'],
        ] as $stat) {
            $bgClass = $stat['color'] === 'light' ? '' : 'bg-' . $stat['color'] . ' text-white';
            echo Html::beginTag('div', ['class' => 'col-md-2']);
                echo Html::beginTag('div', ['class' => 'card text-center ' . $bgClass]);
                    echo Html::beginTag('div', ['class' => 'card-body']);
                        echo Html::tag('h3', $stat['value'], ['class' => 'mb-0']);
                        echo Html::tag('small', T::t($stat['label']), ['class' => $stat['color'] === 'light' ? 'text-muted' : 'opacity-75']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');
        }
    echo Html::endTag('div');

    echo Html::tag('small', T::t('Showing last 30 days statistics'), ['class' => 'text-muted d-block mb-3']);

    Pjax::begin(['id' => 'email-logs-grid']);

    echo GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'tableOptions' => ['class' => 'table table-striped table-hover'],
        'columns' => [
            [
                'attribute' => 'id',
                'headerOptions' => ['style' => 'width: 60px;'],
            ],
            [
                'attribute' => 'template_key',
                'value' => function ($model) {
                    return $model->getTemplateLabel();
                },
                'filter' => $templatesFilter,
            ],
            [
                'attribute' => 'recipient_email',
                'format' => 'email',
            ],
            [
                'attribute' => 'subject',
                'value' => function ($model) {
                    return mb_strlen($model->subject) > 40
                        ? mb_substr($model->subject, 0, 40) . '...'
                        : $model->subject;
                },
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => function ($model) {
                    return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]);
                },
                'filter' => $statusFilter,
                'headerOptions' => ['style' => 'width: 90px;'],
            ],
            [
                'attribute' => 'opened_at',
                'format' => 'raw',
                'value' => function ($model) {
                    if ($model->opened_at) {
                        return Html::tag('span', Yii::$app->formatter->asRelativeTime($model->opened_at), [
                            'title' => Yii::$app->formatter->asDatetime($model->opened_at),
                            'data-bs-toggle' => 'tooltip',
                        ]) . ' ' . Html::tag('span', '(' . $model->open_count . 'x)', ['class' => 'text-muted small']);
                    }
                    return Html::tag('span', '-', ['class' => 'text-muted']);
                },
                'headerOptions' => ['style' => 'width: 130px;'],
            ],
            [
                'attribute' => 'created_at',
                'format' => 'raw',
                'value' => function ($model) {
                    return Html::tag('span', Yii::$app->formatter->asRelativeTime($model->created_at), [
                        'title' => Yii::$app->formatter->asDatetime($model->created_at),
                        'data-bs-toggle' => 'tooltip',
                    ]);
                },
                'headerOptions' => ['style' => 'width: 120px;'],
            ],
            [
                'class' => AdminActionColumn::class,
                'dropdown' => true,
                'dropdownItems' => function ($model) {
                    return [
                        AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                    ];
                },
            ],
        ],
    ]);

    Pjax::end();

echo Html::endTag('div');
