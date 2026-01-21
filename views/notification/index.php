<?php

/**
 * Notification Center View
 *
 * @var yii\web\View $this
 * @var app\models\Notification[] $notifications
 * @var int $unreadCount
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->params['breadcrumbs'][] = T::t('Notifications');

echo Html::beginTag('div', ['class' => 'notification-index py-4']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Header
            echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
                echo Html::beginTag('div');
                    echo Html::tag('h2',
                        Html::tag('i', '', ['class' => 'fas fa-bell me-2']) . T::t('Notifications'),
                        ['class' => 'mb-0']
                    );
                    if ($unreadCount > 0) {
                        echo Html::tag('span', strtr(T::t('{count} unread'), ['{count}' => $unreadCount]), ['class' => 'text-muted small']);
                    }
                echo Html::endTag('div');

                if ($unreadCount > 0) {
                    echo Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-check-double me-2']) . T::t('Mark all as read'),
                        ['mark-all-read'],
                        ['class' => 'btn btn-outline-primary', 'data-method' => 'post']
                    );
                }
            echo Html::endTag('div');

            // Notifications list
            if (empty($notifications)) {
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'card-body text-center py-5']);
                        echo Html::tag('i', '', ['class' => 'fas fa-bell-slash fa-3x text-muted mb-3 d-block']);
                        echo Html::tag('h5', T::t('No notifications'), ['class' => 'text-muted']);
                        echo Html::tag('p', T::t('You will see notifications here when there is something to tell you.'), ['class' => 'text-muted mb-0']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            } else {
                echo Html::beginTag('div', ['class' => 'card']);
                    echo Html::beginTag('div', ['class' => 'list-group list-group-flush']);

                    foreach ($notifications as $notification) {
                        $itemClass = 'list-group-item list-group-item-action notification-item';
                        if (!$notification->isRead()) {
                            $itemClass .= ' notification-unread';
                        }

                        echo Html::beginTag('div', ['class' => $itemClass]);

                            echo Html::beginTag('div', ['class' => 'd-flex w-100']);
                                // Icon
                                echo Html::beginTag('div', ['class' => 'me-3 pt-1']);
                                    echo Html::tag('i', '', [
                                        'class' => ($notification->icon ?: 'fas fa-bell') . ' ' . $notification->getTypeClass(),
                                        'style' => 'font-size: 1.5rem;',
                                    ]);
                                echo Html::endTag('div');

                                // Content
                                echo Html::beginTag('div', ['class' => 'flex-grow-1']);
                                    echo Html::beginTag('div', ['class' => 'd-flex w-100 justify-content-between align-items-start']);
                                        echo Html::beginTag('div');
                                            echo Html::tag('h6', Html::encode($notification->title), [
                                                'class' => 'mb-1' . (!$notification->isRead() ? ' fw-bold' : ''),
                                            ]);
                                        echo Html::endTag('div');

                                        echo Html::beginTag('div', ['class' => 'text-end']);
                                            echo Html::tag('small', $notification->getTimeAgo(), ['class' => 'text-muted d-block']);
                                            if (!$notification->isRead()) {
                                                echo Html::tag('span', T::t('Unread'), ['class' => 'badge bg-primary']);
                                            }
                                        echo Html::endTag('div');
                                    echo Html::endTag('div');

                                    if ($notification->message) {
                                        echo Html::tag('p', Html::encode($notification->message), ['class' => 'mb-2 text-muted']);
                                    }

                                    // Actions
                                    echo Html::beginTag('div', ['class' => 'd-flex gap-2']);
                                        if ($notification->action_url) {
                                            echo Html::a(
                                                Html::tag('i', '', ['class' => 'fas fa-external-link-alt me-1']) . T::t('View'),
                                                $notification->action_url,
                                                ['class' => 'btn btn-sm btn-primary']
                                            );
                                        }

                                        if (!$notification->isRead()) {
                                            echo Html::a(
                                                Html::tag('i', '', ['class' => 'fas fa-check me-1']) . T::t('Mark as read'),
                                                ['mark-read', 'id' => $notification->id],
                                                ['class' => 'btn btn-sm btn-outline-secondary', 'data-method' => 'post']
                                            );
                                        }

                                        echo Html::a(
                                            Html::tag('i', '', ['class' => 'fas fa-times']),
                                            ['dismiss', 'id' => $notification->id],
                                            [
                                                'class' => 'btn btn-sm btn-outline-danger',
                                                'data-method' => 'post',
                                                'title' => T::t('Dismiss'),
                                            ]
                                        );
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');

                        echo Html::endTag('div');
                    }

                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
