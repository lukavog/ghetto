<?php

/**
 * Activity Logs Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\ActivityLogSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalLogs
 * @var int $todayLogs
 * @var array $actionsFilter
 * @var array $entityTypesFilter
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use app\helpers\T;
use app\helpers\RbacHelper;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Activity Logs');

// Build actions array dynamically based on permissions
$headerActions = [
    ['label' => 'Export', 'url' => array_merge(['export'], Yii::$app->request->queryParams), 'icon' => 'fas fa-download', 'class' => 'btn-success'],
];

echo Html::beginTag('div', ['class' => 'admin-activity-log-index']);

    echo AdminIndexHeader::widget([
        'description' => 'View system activity and audit trail.',
        'showCreate' => false,
        'actions' => $headerActions,
    ]);

    // Cleanup button (needs special handling for modal trigger)
    if (RbacHelper::checkAccess('manageSettings')) {
        echo Html::beginTag('div', ['class' => 'mb-3']);
            echo Html::button(
                Html::tag('i', '', ['class' => 'fas fa-broom me-2']) . T::t('Cleanup Old Logs'),
                [
                    'class' => 'btn btn-warning btn-sm',
                    'id' => 'btn-cleanup',
                    'data-bs-toggle' => 'modal',
                    'data-bs-target' => '#cleanupModal',
                ]
            );
        echo Html::endTag('div');
    }

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => number_format($totalLogs), 'label' => 'Total Log Entries', 'color' => 'primary'],
            ['value' => number_format($todayLogs), 'label' => 'Today', 'color' => 'info'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover table-sm'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    [
                        'attribute' => 'created_at',
                        'label' => T::t('Time'),
                        'value' => function ($model) {
                            return Yii::$app->formatter->asDatetime($model->created_at);
                        },
                        'filter' => false,
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
                    [
                        'attribute' => 'user_id',
                        'label' => T::t('User'),
                        'value' => function ($model) {
                            if ($model->user) {
                                return Html::a(
                                    Html::encode($model->user->username),
                                    ['/admin/users/view', 'id' => $model->user_id],
                                    ['class' => 'text-decoration-none']
                                );
                            }
                            return Html::tag('em', T::t('Guest'), ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'action',
                        'filter' => $actionsFilter,
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->action));
                        },
                        'format' => 'raw',
                    ],
                    [
                        'attribute' => 'entity_type',
                        'filter' => $entityTypesFilter,
                        'value' => function ($model) {
                            return $model->entity_type ?: Html::tag('span', '-', ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'ip_address',
                        'value' => function ($model) {
                            return $model->ip_address ?: Html::tag('span', '-', ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 130px'],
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

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// Cleanup Modal
if (RbacHelper::checkAccess('manageSettings')) {
    echo Html::beginTag('div', ['class' => 'modal fade', 'id' => 'cleanupModal', 'tabindex' => '-1']);
        echo Html::beginTag('div', ['class' => 'modal-dialog']);
            echo Html::beginTag('div', ['class' => 'modal-content']);
                echo Html::beginTag('div', ['class' => 'modal-header']);
                    echo Html::tag('h5', T::t('Cleanup Old Logs'), ['class' => 'modal-title']);
                    echo Html::button(Html::tag('span', '&times;', ['aria-hidden' => 'true']), [
                        'class' => 'btn-close',
                        'data-bs-dismiss' => 'modal',
                        'aria-label' => T::t('Close'),
                    ]);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'modal-body']);
                    echo Html::tag('p', T::t('Delete log entries older than:'));
                    echo Html::beginTag('div', ['class' => 'input-group']);
                        echo Html::textInput('days', '30', ['class' => 'form-control', 'id' => 'cleanup-days', 'type' => 'number', 'min' => 1]);
                        echo Html::tag('span', T::t('days'), ['class' => 'input-group-text']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'modal-footer']);
                    echo Html::button(T::t('Cancel'), ['class' => 'btn btn-secondary', 'data-bs-dismiss' => 'modal']);
                    echo Html::button(T::t('Delete Logs'), ['class' => 'btn btn-danger', 'id' => 'btn-do-cleanup']);
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

    // Cleanup JavaScript
    $cleanupUrl = Url::to(['cleanup']);
    $csrfToken = Yii::$app->request->csrfToken;
    $js = <<<JS
$('#btn-do-cleanup').on('click', function() {
    var days = $('#cleanup-days').val();
    if (!confirm('Are you sure you want to delete logs older than ' + days + ' days?')) {
        return;
    }

    $.ajax({
        url: '{$cleanupUrl}',
        type: 'POST',
        data: { days: days, _csrf: '{$csrfToken}' },
        success: function(response) {
            if (response.success) {
                alert(response.message);
                location.reload();
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('An error occurred');
        }
    });
});
JS;
    $this->registerJs($js);
}
