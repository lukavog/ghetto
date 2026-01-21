<?php

/**
 * View File
 *
 * @var yii\web\View $this
 * @var app\models\File $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = T::t('File') . ': ' . $model->original_name;

echo Html::beginTag('div', ['class' => 'admin-files-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Files'),
        'actions' => [
            [
                'label' => 'Download',
                'url' => $model->getUrl(),
                'icon' => 'fas fa-download',
                'class' => 'btn-primary',
                'target' => '_blank',
                'options' => ['download' => $model->original_name],
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'options' => [
                    'data-confirm' => T::t('Are you sure you want to delete this file?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row g-4']);

        // Preview Card
        $previewContent = '';
        if ($model->isImage()) {
            $previewContent = Html::img($model->getUrl(), [
                'class' => 'img-fluid rounded',
                'style' => 'max-height: 400px;',
                'alt' => $model->original_name,
            ]);
        } else {
            $previewContent = Html::beginTag('div', ['class' => 'py-5']);
            $previewContent .= Html::tag('i', '', ['class' => 'fas fa-file fa-5x text-muted mb-3 d-block']);
            $previewContent .= Html::tag('p', $model->mime_type, ['class' => 'text-muted']);
            $previewContent .= Html::endTag('div');
        }

        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo AdminCard::widget([
                'title' => T::t('Preview'),
                'icon' => 'fas fa-image',
                'options' => ['class' => 'card h-100'],
                'bodyOptions' => ['class' => 'card-body text-center'],
                'content' => $previewContent,
            ]);
        echo Html::endTag('div');

        // Details Card
        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo AdminCard::widget([
                'title' => T::t('File Details'),
                'icon' => 'fas fa-info-circle',
                'options' => ['class' => 'card h-100'],
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-bordered mb-0'],
                    'attributes' => [
                        'id',
                        'original_name',
                        'filename',
                        'mime_type',
                        [
                            'label' => T::t('Size'),
                            'value' => $model->getSizeFormatted(),
                        ],
                        [
                            'attribute' => 'type',
                            'value' => $model->getTypeLabel(),
                        ],
                        [
                            'label' => T::t('URL'),
                            'format' => 'raw',
                            'value' => Html::a($model->getUrl(), $model->getUrl(), ['target' => '_blank']),
                        ],
                        [
                            'attribute' => 'user_id',
                            'format' => 'raw',
                            'value' => $model->user ? Html::a($model->user->username, ['/admin/users/view', 'id' => $model->user_id]) : Html::tag('em', '-', ['class' => 'text-muted']),
                        ],
                        'created_at:datetime',
                        'updated_at:datetime',
                    ],
                ]),
            ]);
        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
