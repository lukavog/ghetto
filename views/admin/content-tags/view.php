<?php

/**
 * View Content Tag
 *
 * @var yii\web\View $this
 * @var app\models\ContentTag $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Tag') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-content-tag-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Content Tags'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'options' => [
                    'data-confirm' => T::t('Are you sure you want to delete this tag?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    // Details
    echo AdminCard::widget([
        'title' => 'Details',
        'content' => DetailView::widget([
            'model' => $model,
            'options' => ['class' => 'table table-bordered detail-view'],
            'attributes' => [
                'id',
                'name',
                'slug',
                [
                    'attribute' => 'usage_count',
                    'value' => function ($model) {
                        $class = $model->usage_count > 0 ? 'bg-success' : 'bg-secondary';
                        return Html::tag('span', $model->usage_count . ' ' . T::t('content items'), ['class' => 'badge ' . $class]);
                    },
                    'format' => 'raw',
                ],
                [
                    'attribute' => 'created_at',
                    'value' => function ($model) {
                        return Yii::$app->formatter->asDatetime($model->created_at);
                    },
                ],
            ],
        ]),
    ]);

echo Html::endTag('div');
