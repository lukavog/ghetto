<?php

/**
 * View Activity Log Entry
 *
 * @var yii\web\View $this
 * @var app\models\ActivityLog $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Activity Log') . ' #' . $model->id;

echo Html::beginTag('div', ['class' => 'admin-activity-log-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Activity Logs'),
        'actions' => [],
    ]);

    echo Html::beginTag('div', ['class' => 'row g-4']);

        // Basic Details
        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo AdminCard::widget([
                'title' => T::t('Log Details'),
                'icon' => 'fas fa-info-circle',
                'options' => ['class' => 'card h-100'],
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-bordered mb-0'],
                    'attributes' => [
                        'id',
                        [
                            'attribute' => 'created_at',
                            'value' => Yii::$app->formatter->asDatetime($model->created_at),
                        ],
                        [
                            'attribute' => 'user_id',
                            'label' => T::t('User'),
                            'value' => function ($model) {
                                if ($model->user) {
                                    return Html::a(
                                        Html::encode($model->user->username) . ' (ID: ' . $model->user_id . ')',
                                        ['/admin/users/view', 'id' => $model->user_id]
                                    );
                                }
                                return Html::tag('em', T::t('Guest / Anonymous'), ['class' => 'text-muted']);
                            },
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'action',
                            'value' => Html::tag('code', Html::encode($model->action)),
                            'format' => 'raw',
                        ],
                        'entity_type',
                        'entity_id',
                        'ip_address',
                        [
                            'attribute' => 'user_agent',
                            'value' => $model->user_agent
                                ? Html::tag('small', Html::encode(mb_substr($model->user_agent, 0, 150) . (mb_strlen($model->user_agent) > 150 ? '...' : '')))
                                : Html::tag('span', '-', ['class' => 'text-muted']),
                            'format' => 'raw',
                        ],
                        [
                            'attribute' => 'referrer',
                            'value' => $model->referrer
                                ? Html::a(Html::encode(mb_substr($model->referrer, 0, 80)), $model->referrer, ['target' => '_blank'])
                                : Html::tag('span', '-', ['class' => 'text-muted']),
                            'format' => 'raw',
                        ],
                    ],
                ]),
            ]);
        echo Html::endTag('div');

        // Value Changes
        echo Html::beginTag('div', ['class' => 'col-lg-6']);

            // Old Value
            $oldValueContent = '';
            if ($model->old_value) {
                $oldValue = is_string($model->old_value) ? json_decode($model->old_value, true) : $model->old_value;
                if (is_array($oldValue)) {
                    $oldValueContent = Html::tag('pre', Html::encode(json_encode($oldValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), ['class' => 'mb-0', 'style' => 'max-height: 200px; overflow: auto;']);
                } else {
                    $oldValueContent = Html::tag('pre', Html::encode($model->old_value), ['class' => 'mb-0']);
                }
            } else {
                $oldValueContent = Html::tag('em', T::t('No previous value'), ['class' => 'text-muted']);
            }

            echo AdminCard::widget([
                'title' => T::t('Old Value'),
                'icon' => 'fas fa-minus-circle',
                'headerOptions' => ['class' => 'card-header bg-danger text-white'],
                'options' => ['class' => 'card mb-4'],
                'content' => $oldValueContent,
            ]);

            // New Value
            $newValueContent = '';
            if ($model->new_value) {
                $newValue = is_string($model->new_value) ? json_decode($model->new_value, true) : $model->new_value;
                if (is_array($newValue)) {
                    $newValueContent = Html::tag('pre', Html::encode(json_encode($newValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), ['class' => 'mb-0', 'style' => 'max-height: 200px; overflow: auto;']);
                } else {
                    $newValueContent = Html::tag('pre', Html::encode($model->new_value), ['class' => 'mb-0']);
                }
            } else {
                $newValueContent = Html::tag('em', T::t('No new value'), ['class' => 'text-muted']);
            }

            echo AdminCard::widget([
                'title' => T::t('New Value'),
                'icon' => 'fas fa-plus-circle',
                'headerOptions' => ['class' => 'card-header bg-success text-white'],
                'content' => $newValueContent,
            ]);

        echo Html::endTag('div');

        // Metadata
        if ($model->metadata) {
            $metadataContent = '';
            $metadata = is_string($model->metadata) ? json_decode($model->metadata, true) : $model->metadata;
            if (is_array($metadata)) {
                $metadataContent = Html::tag('pre', Html::encode(json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), ['class' => 'mb-0']);
            } else {
                $metadataContent = Html::tag('pre', Html::encode($model->metadata), ['class' => 'mb-0']);
            }

            echo Html::beginTag('div', ['class' => 'col-12']);
                echo AdminCard::widget([
                    'title' => T::t('Metadata'),
                    'icon' => 'fas fa-code',
                    'content' => $metadataContent,
                ]);
            echo Html::endTag('div');
        }

    echo Html::endTag('div');

echo Html::endTag('div');
