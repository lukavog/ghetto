<?php

/**
 * View Organization
 *
 * @var yii\web\View $this
 * @var app\models\Organization $model
 * @var yii\data\ActiveDataProvider $membersProvider
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\AttachmentHelper;
use app\models\Organization;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = $model->name;

// Get attachments
$attachments = AttachmentHelper::getAttachments('Organization', $model->id);

echo Html::beginTag('div', ['class' => 'admin-organizations-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => 'Organizations',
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
                    'data-confirm' => T::t('Are you sure you want to delete this organization?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main details
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            echo AdminCard::widget([
                'title' => 'Organization Details',
                'icon' => 'fas fa-building',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped mb-0'],
                    'attributes' => [
                        'id',
                        'name',
                        'slug',
                        'description:ntext',
                        [
                            'label' => T::t('Owner'),
                            'value' => $model->owner ? $model->owner->username : '-',
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                $class = match ($model->status) {
                                    Organization::STATUS_ACTIVE => 'success',
                                    Organization::STATUS_SUSPENDED => 'warning',
                                    default => 'secondary',
                                };
                                return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                            },
                        ],
                        'created_at:datetime',
                        'updated_at:datetime',
                    ],
                ]),
            ]);

            // Members
            $membersGridContent = GridView::widget([
                'dataProvider' => $membersProvider,
                'tableOptions' => ['class' => 'table table-hover mb-0'],
                'layout' => '{items}{pager}',
                'columns' => [
                    [
                        'attribute' => 'user_id',
                        'label' => T::t('User'),
                        'value' => function ($model) {
                            return $model->user ? $model->user->username : '-';
                        },
                    ],
                    'role',
                    'joined_at:datetime',
                ],
            ]);

            echo AdminCard::widget([
                'title' => 'Members',
                'icon' => 'fas fa-users',
                'content' => $membersGridContent,
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Logo card
            if ($model->hasLogo()) {
                $logoContent = Html::img($model->getLogoUrl(), [
                    'class' => 'img-fluid rounded',
                    'alt' => $model->name,
                ]);
                echo AdminCard::widget([
                    'title' => T::t('Logo'),
                    'icon' => 'fas fa-image',
                    'content' => $logoContent,
                ]);
            }

            echo AdminCard::widget([
                'title' => 'Subscription',
                'icon' => 'fas fa-crown',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-sm mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'subscription_status',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                $class = match ($model->subscription_status) {
                                    Organization::SUBSCRIPTION_ACTIVE => 'success',
                                    Organization::SUBSCRIPTION_TRIALING => 'warning',
                                    Organization::SUBSCRIPTION_PAST_DUE => 'danger',
                                    default => 'secondary',
                                };
                                return Html::tag('span', $model->getSubscriptionStatusLabel(), ['class' => 'badge bg-' . $class]);
                            },
                        ],
                        [
                            'attribute' => 'subscription_plan_id',
                            'label' => T::t('Plan'),
                            'value' => $model->subscriptionPlan ? $model->subscriptionPlan->name : '-',
                        ],
                        'trial_ends_at:datetime',
                        'subscription_ends_at:datetime',
                    ],
                ]),
            ]);

            // Attachments card
            if (!empty($attachments)) {
                $attachmentContent = Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
                foreach ($attachments as $attachment) {
                    $icon = $attachment->getIconClass();
                    $attachmentContent .= Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center']);
                        $attachmentContent .= Html::beginTag('div');
                            $attachmentContent .= Html::tag('i', '', ['class' => $icon . ' me-2']);
                            $attachmentContent .= Html::encode($attachment->getDisplayName());
                        $attachmentContent .= Html::endTag('div');
                        $attachmentContent .= Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-download']),
                            $attachment->getUrl(),
                            ['class' => 'btn btn-sm btn-outline-primary', 'target' => '_blank']
                        );
                    $attachmentContent .= Html::endTag('li');
                }
                $attachmentContent .= Html::endTag('ul');

                echo AdminCard::widget([
                    'title' => T::t('Attachments') . ' (' . count($attachments) . ')',
                    'icon' => 'fas fa-paperclip',
                    'content' => $attachmentContent,
                    'bodyOptions' => ['class' => 'card-body p-0'],
                ]);
            }

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
