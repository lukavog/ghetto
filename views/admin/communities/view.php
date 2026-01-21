<?php

/**
 * View Community
 *
 * @var yii\web\View $this
 * @var app\models\Community $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\AttachmentHelper;
use app\models\Community;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Community') . ': ' . $model->name;

// Determine status badge class
$statusClass = $model->status === Community::STATUS_ACTIVE ? 'success' : 'secondary';

// Get attachments
$attachments = AttachmentHelper::getAttachments('Community', $model->id);

echo Html::beginTag('div', ['class' => 'admin-communities-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Communities'),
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

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Community Details card
            echo AdminCard::widget([
                'title' => T::t('Community Details'),
                'icon' => 'fas fa-users',
                'headerActions' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped'],
                    'attributes' => [
                        'id',
                        'name',
                        'slug',
                        'description:ntext',
                        ['attribute' => 'type', 'value' => $model->getTypeLabel()],
                        ['attribute' => 'organization_id', 'value' => $model->organization ? $model->organization->name : '-'],
                        'member_count',
                        'post_count',
                        'created_at:datetime',
                        'updated_at:datetime',
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Cover Image card
            if ($model->hasFeaturedImage()) {
                $imageContent = Html::img($model->getFeaturedImageUrl(), [
                    'class' => 'img-fluid rounded',
                    'alt' => $model->name,
                ]);
                echo AdminCard::widget([
                    'title' => T::t('Cover Image'),
                    'icon' => 'fas fa-image',
                    'content' => $imageContent,
                ]);
            }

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
