<?php

/**
 * Content Comment View
 *
 * @var yii\web\View $this
 * @var app\models\ContentComment $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\models\ContentComment;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Comment #{id}', ['id' => $model->id]);

echo Html::beginTag('div', ['class' => 'admin-content-comment-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Content Comments'),
        'titleHtml' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge ' . $model->getStatusBadgeClass()]) . ' ' .
            Html::tag('span', $model->getTimeAgo(), ['class' => 'text-muted']),
        'actions' => [
            [
                'label' => 'Approve',
                'url' => ['approve', 'id' => $model->id],
                'icon' => 'fas fa-check',
                'class' => 'btn-success',
                'visible' => $model->status !== ContentComment::STATUS_APPROVED,
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Spam',
                'url' => ['spam', 'id' => $model->id],
                'icon' => 'fas fa-ban',
                'class' => 'btn-warning',
                'visible' => $model->status !== ContentComment::STATUS_SPAM,
                'options' => ['data-method' => 'post'],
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

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Comment body
            echo AdminCard::widget([
                'title' => 'Comment',
                'content' => Html::tag('p', nl2br(Html::encode($model->body))),
            ]);

            // Content reference
            if ($model->content) {
                echo AdminCard::widget([
                    'title' => 'On Content',
                    'options' => ['class' => 'card'],
                    'content' => Html::a(Html::encode($model->content->title), ['/admin/content/view', 'id' => $model->content_id]),
                ]);
            }

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            echo AdminCard::widget([
                'title' => 'Details',
                'options' => ['class' => 'card'],
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-sm table-borderless mb-0'],
                    'attributes' => [
                        [
                            'label' => T::t('Author'),
                            'value' => $model->getAuthorDisplayName(),
                        ],
                        [
                            'attribute' => 'author_email',
                            'value' => $model->author_email ?: ($model->user ? $model->user->email : '-'),
                        ],
                        'ip_address',
                        [
                            'attribute' => 'created_at',
                            'value' => Yii::$app->formatter->asDatetime($model->created_at),
                        ],
                        [
                            'label' => T::t('Reply To'),
                            'value' => $model->parent ? '#' . $model->parent_id : '-',
                        ],
                    ],
                ]),
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
