<?php

/**
 * Events Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $stats
 * @var string $filter
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\ContentEvent;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\FilterTabs;
use app\widgets\admin\AdminGridCard;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Events');

echo Html::beginTag('div', ['class' => 'admin-events-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage events and their tickets.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Event',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total'], 'label' => 'Total Events', 'color' => 'primary'],
            ['value' => $stats['upcoming'], 'label' => 'Upcoming', 'color' => 'success'],
            ['value' => $stats['registrations'], 'label' => 'Total Registrations', 'color' => 'info'],
            ['value' => $stats['past'], 'label' => 'Past Events', 'color' => 'secondary'],
        ],
    ]);

    echo FilterTabs::widget([
        'filters' => [
            '' => ['label' => 'All', 'count' => $stats['total']],
            'upcoming' => ['label' => 'Upcoming', 'count' => $stats['upcoming'], 'badgeClass' => 'bg-success'],
            'past' => ['label' => 'Past', 'count' => $stats['past'], 'badgeClass' => 'bg-secondary'],
        ],
        'currentFilter' => $filter,
        'filterParam' => 'filter',
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'label' => T::t('Image'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            if (!empty($model->content->featured_image)) {
                                return Html::img($model->content->getFeaturedImageThumbUrl(), [
                                    'class' => 'img-thumbnail',
                                    'style' => 'width: 60px; height: 45px; object-fit: cover;',
                                    'alt' => Html::encode($model->content->title),
                                ]);
                            }
                            // Placeholder
                            return Html::tag('div', Html::tag('i', '', ['class' => 'fas fa-calendar-alt text-muted']), [
                                'class' => 'd-flex align-items-center justify-content-center bg-light rounded',
                                'style' => 'width: 60px; height: 45px;',
                            ]);
                        },
                    ],
                    [
                        'label' => T::t('Event'),
                        'value' => function ($model) {
                            $title = Html::encode($model->content->title);
                            if ($model->content->is_featured) {
                                $title .= ' ' . Html::tag('i', '', ['class' => 'fas fa-star text-warning', 'title' => T::t('Featured')]);
                            }
                            return $title;
                        },
                        'format' => 'raw',
                    ],
                    [
                        'label' => T::t('Date'),
                        'value' => function ($model) {
                            $date = Yii::$app->formatter->asDatetime($model->start_datetime, 'short');
                            if ($model->end_datetime) {
                                $date .= ' - ' . Yii::$app->formatter->asDatetime($model->end_datetime, 'short');
                            }
                            return $date;
                        },
                        'headerOptions' => ['style' => 'width: 180px'],
                    ],
                    [
                        'label' => T::t('Location'),
                        'value' => function ($model) {
                            if ($model->is_online) {
                                return Html::tag('span', Html::tag('i', '', ['class' => 'fas fa-video me-1']) . T::t('Online'), ['class' => 'text-info']);
                            }
                            return Html::encode($model->location_name ?: $model->location_city ?: '-');
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
                    [
                        'label' => T::t('Status'),
                        'value' => function ($model) {
                            $badges = [];
                            // Content status
                            $badges[] = Html::tag('span', $model->content->getStatusLabel(), ['class' => 'badge ' . $model->content->getStatusBadgeClass()]);
                            // Event status
                            $eventStatusClass = [
                                ContentEvent::EVENT_STATUS_SCHEDULED => 'bg-primary',
                                ContentEvent::EVENT_STATUS_POSTPONED => 'bg-warning',
                                ContentEvent::EVENT_STATUS_COMPLETED => 'bg-secondary',
                                ContentEvent::EVENT_STATUS_CANCELLED => 'bg-danger',
                            ][$model->event_status] ?? 'bg-secondary';
                            $badges[] = Html::tag('span', $model->getEventStatusLabel(), ['class' => 'badge ' . $eventStatusClass]);
                            return implode(' ', $badges);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 160px'],
                    ],
                    [
                        'label' => T::t('Registrations'),
                        'value' => function ($model) {
                            $count = $model->getRegistrations()->count();
                            $confirmed = $model->getRegistrations()->andWhere(['status' => 'confirmed'])->count();
                            return Html::a("{$confirmed}/{$count}", ['/admin/event-registrations/event', 'event_id' => $model->id], ['class' => 'badge bg-info text-decoration-none']);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::item('Manage Tickets', ['tickets', 'id' => $model->id], 'fas fa-ticket-alt', ['class' => 'text-warning']),
                                AdminActionsDropdown::item('Registrations', ['/admin/event-registrations/event', 'event_id' => $model->id], 'fas fa-users', ['class' => 'text-success']),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(['delete', 'id' => $model->id]),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
