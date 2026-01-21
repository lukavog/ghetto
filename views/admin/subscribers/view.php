<?php

/**
 * View Subscriber
 *
 * @var yii\web\View $this
 * @var app\models\Subscriber $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\AttachmentHelper;
use app\models\Subscriber;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\AttachmentsCard;

$this->title = T::t('Subscriber') . ': ' . $model->email;

// Get attachments
$attachments = AttachmentHelper::getAttachments('Subscriber', $model->id);

echo Html::beginTag('div', ['class' => 'admin-subscribers-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Subscribers'),
        'actions' => [
            [
                'label' => 'Delete',
                'url' => ['delete', 'id' => $model->id],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'options' => [
                    'data-confirm' => T::t('Are you sure you want to delete this subscriber?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    // Detail card
    echo AdminCard::widget([
        'title' => T::t('Subscriber Details'),
        'icon' => 'fas fa-envelope',
        'content' => DetailView::widget([
            'model' => $model,
            'options' => ['class' => 'table table-bordered mb-0'],
            'attributes' => [
                'id',
                'email:email',
                [
                    'attribute' => 'status',
                    'value' => function ($model) {
                        $class = match ($model->status) {
                            Subscriber::STATUS_ACTIVE => 'success',
                            Subscriber::STATUS_PENDING => 'warning',
                            Subscriber::STATUS_UNSUBSCRIBED => 'secondary',
                            default => 'secondary',
                        };
                        return Html::tag('span', $model->getStatusName(), ['class' => 'badge bg-' . $class]);
                    },
                    'format' => 'raw',
                ],
                [
                    'attribute' => 'user_id',
                    'label' => T::t('Linked User'),
                    'value' => function ($model) {
                        if ($model->user_id && $model->user) {
                            return Html::a(
                                Html::encode($model->user->username) . ' (ID: ' . $model->user_id . ')',
                                ['/admin/users/view', 'id' => $model->user_id]
                            );
                        }
                        return Html::tag('em', T::t('Not linked'), ['class' => 'text-muted']);
                    },
                    'format' => 'raw',
                ],
                [
                    'attribute' => 'verified_at',
                    'value' => function ($model) {
                        return $model->verified_at
                            ? Yii::$app->formatter->asDatetime($model->verified_at)
                            : Html::tag('em', T::t('Not verified'), ['class' => 'text-muted']);
                    },
                    'format' => 'raw',
                ],
                [
                    'attribute' => 'unsubscribed_at',
                    'value' => function ($model) {
                        return $model->unsubscribed_at
                            ? Yii::$app->formatter->asDatetime($model->unsubscribed_at)
                            : Html::tag('span', '-', ['class' => 'text-muted']);
                    },
                    'format' => 'raw',
                ],
                'ip_address',
                [
                    'attribute' => 'user_agent',
                    'value' => function ($model) {
                        if ($model->user_agent) {
                            return Html::tag('small', Html::encode(mb_substr($model->user_agent, 0, 100) . (mb_strlen($model->user_agent) > 100 ? '...' : '')));
                        }
                        return Html::tag('span', '-', ['class' => 'text-muted']);
                    },
                    'format' => 'raw',
                ],
                'created_at:datetime',
                'updated_at:datetime',
            ],
        ]),
    ]);

    // Attachments card
    echo AttachmentsCard::widget([
        'entityType' => 'Subscriber',
        'entityId' => $model->id,
    ]);

echo Html::endTag('div');
