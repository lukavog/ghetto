<?php

/**
 * Content Category View
 *
 * @var yii\web\View $this
 * @var app\models\ContentCategory $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = $model->name;

echo Html::beginTag('div', ['class' => 'admin-content-category-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Content Categories'),
        'titleHtml' => Html::tag('h4', Html::encode($model->getFullPath()), ['class' => 'mb-0']),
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
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure?'),
                ],
            ],
        ],
    ]);

    echo AdminCard::widget([
        'title' => 'Details',
        'content' => DetailView::widget([
            'model' => $model,
            'options' => ['class' => 'table table-borderless'],
            'attributes' => [
                'id',
                'name',
                'slug',
                [
                    'attribute' => 'content_type_id',
                    'value' => $model->contentType ? $model->contentType->label : T::t('All Types'),
                ],
                [
                    'attribute' => 'parent_id',
                    'value' => $model->parent ? $model->parent->name : '-',
                ],
                'description:ntext',
                [
                    'label' => T::t('Content Count'),
                    'value' => $model->getContentCount(),
                ],
                [
                    'attribute' => 'status',
                    'value' => $model->getStatusLabel(),
                ],
                'sort_order',
                [
                    'attribute' => 'created_at',
                    'value' => Yii::$app->formatter->asDatetime($model->created_at),
                ],
            ],
        ]),
    ]);

echo Html::endTag('div');
