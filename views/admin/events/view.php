<?php

/**
 * Event View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $model
 * @var array $stats
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\models\Content;
use app\models\ContentEvent;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\QuickActionsCard;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\AdminViewLayout;

$this->title = $model->content->title;

echo Html::beginTag('div', ['class' => 'admin-events-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Events'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Tickets',
                'url' => ['tickets', 'id' => $model->id],
                'icon' => 'fas fa-ticket-alt',
                'class' => 'btn-info',
            ],
            [
                'label' => 'Registrations',
                'url' => ['/admin/event-registrations/event', 'event_id' => $model->id],
                'icon' => 'fas fa-users',
                'class' => 'btn-success',
            ],
            [
                'label' => 'Export',
                'url' => ['export', 'id' => $model->id],
                'icon' => 'fas fa-download',
                'class' => 'btn-outline-secondary',
            ],
        ],
    ]);

    // Statistics cards
    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total_registrations'] ?? 0, 'label' => 'Total Registrations', 'color' => 'primary'],
            ['value' => $stats['confirmed'] ?? 0, 'label' => 'Confirmed', 'color' => 'success'],
            ['value' => $stats['pending'] ?? 0, 'label' => 'Pending', 'color' => 'warning'],
            ['value' => $stats['checked_in'] ?? 0, 'label' => 'Checked In', 'color' => 'info'],
        ],
    ]);

    echo AdminViewLayout::widget([
        'main' => function() use ($model) {
            // Featured Image card (if exists)
            if (!empty($model->content->featured_image)) {
                echo AdminCard::widget([
                    'title' => T::t('Featured Image'),
                    'icon' => 'fas fa-image',
                    'content' => Html::img($model->content->getFeaturedImageUrl(), [
                        'class' => 'img-fluid rounded',
                        'style' => 'max-height: 300px',
                        'alt' => Html::encode($model->content->title),
                    ]),
                ]);
            }

            // Event Details card
            echo AdminCard::widget([
                'title' => T::t('Event Details'),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped detail-view'],
                    'attributes' => [
                        [
                            'label' => T::t('Title'),
                            'value' => $model->content->title,
                        ],
                        [
                            'label' => T::t('Status'),
                            'format' => 'raw',
                            'value' => Html::tag('span', $model->content->getStatusLabel(), ['class' => 'badge ' . $model->content->getStatusBadgeClass()]) .
                                       ' ' . Html::tag('span', $model->getEventStatusLabel(), ['class' => 'badge bg-secondary']),
                        ],
                        [
                            'label' => T::t('Start Date'),
                            'value' => Yii::$app->formatter->asDatetime($model->start_datetime),
                        ],
                        [
                            'label' => T::t('End Date'),
                            'value' => $model->end_datetime ? Yii::$app->formatter->asDatetime($model->end_datetime) : '-',
                        ],
                        [
                            'label' => T::t('Timezone'),
                            'value' => $model->timezone,
                        ],
                        [
                            'label' => T::t('Event Type'),
                            'format' => 'raw',
                            'value' => $model->is_online
                                ? Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-video me-1']) . T::t('Online Event'), ['class' => 'text-info'])
                                : Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-1']) . T::t('In-Person Event'), ['class' => 'text-primary']),
                        ],
                        [
                            'label' => T::t('Visibility'),
                            'value' => $model->getVisibilityLabel(),
                        ],
                        [
                            'label' => T::t('Registration Type'),
                            'value' => $model->getRegistrationTypeLabel(),
                        ],
                        [
                            'label' => T::t('Capacity'),
                            'value' => $model->capacity ? $model->capacity . ' ' . T::t('attendees') : T::t('Unlimited'),
                        ],
                    ],
                ]),
            ]);

            // Location card (for in-person events)
            if (!$model->is_online) {
                echo AdminCard::widget([
                    'title' => T::t('Location'),
                    'icon' => 'fas fa-map-marker-alt',
                    'content' => DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped detail-view'],
                        'attributes' => [
                            [
                                'label' => T::t('Venue'),
                                'value' => $model->location_name ?: '-',
                            ],
                            [
                                'label' => T::t('Address'),
                                'value' => $model->location_address ?: '-',
                            ],
                            [
                                'label' => T::t('City'),
                                'value' => $model->location_city ?: '-',
                            ],
                            [
                                'label' => T::t('Country'),
                                'value' => $model->location_country ?: '-',
                            ],
                        ],
                    ]),
                ]);
            }

            // Attendee Instructions card
            if ($model->attendee_instructions) {
                echo AdminCard::widget([
                    'title' => T::t('Attendee Instructions'),
                    'icon' => 'fas fa-info-circle',
                    'content' => Html::tag('p', Html::encode($model->attendee_instructions)) .
                                 Html::tag('small', T::t('Revealed: {when}', ['when' => $model->getInstructionsRevealLabel()]), ['class' => 'text-muted']),
                ]);
            }
        },
        'sidebar' => function() use ($model) {
            // Quick Actions
            echo QuickActionsCard::widget([
                'actions' => [
                    [
                        'label' => 'Publish Event',
                        'url' => ['publish', 'id' => $model->id],
                        'icon' => 'fas fa-check',
                        'class' => 'btn-success',
                        'visible' => $model->content->status === Content::STATUS_DRAFT,
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Unpublish',
                        'url' => ['unpublish', 'id' => $model->id],
                        'icon' => 'fas fa-eye-slash',
                        'class' => 'btn-warning',
                        'visible' => $model->content->status !== Content::STATUS_DRAFT,
                        'options' => ['data-method' => 'post'],
                    ],
                    [
                        'label' => 'Cancel Event',
                        'url' => ['cancel', 'id' => $model->id],
                        'icon' => 'fas fa-times',
                        'class' => 'btn-danger',
                        'visible' => $model->event_status === ContentEvent::EVENT_STATUS_SCHEDULED,
                        'options' => [
                            'data-confirm' => T::t('Are you sure you want to cancel this event?'),
                            'data-method' => 'post',
                        ],
                    ],
                    [
                        'label' => 'Check-in Scanner',
                        'url' => ['/admin/event-registrations/scanner', 'event_id' => $model->id],
                        'icon' => 'fas fa-qrcode',
                        'class' => 'btn-outline-primary',
                    ],
                    [
                        'label' => $model->content->status === Content::STATUS_DRAFT ? 'Preview' : 'View Public Page',
                        'url' => ['/event/view', 'slug' => $model->content->slug],
                        'icon' => 'fas fa-external-link-alt',
                        'class' => 'btn-outline-secondary',
                        'target' => '_blank',
                    ],
                ],
            ]);

            // Tickets card
            echo AdminCard::widget([
                'title' => T::t('Tickets'),
                'icon' => 'fas fa-ticket-alt',
                'content' => $this->render('_tickets-summary', ['model' => $model]),
            ]);

            // Attachments card
            echo AttachmentsCard::widget([
                'entityType' => 'ContentEvent',
                'entityId' => $model->id,
            ]);
        },
    ]);

echo Html::endTag('div');
