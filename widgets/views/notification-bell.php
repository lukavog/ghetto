<?php

/**
 * Notification Bell Widget View
 *
 * @var yii\web\View $this
 * @var int $unreadCount
 * @var app\models\Notification[] $notifications
 * @var string $wrapperClass
 * @var bool $headerStyle
 */

use yii\helpers\Html;
use yii\helpers\Url;
use app\helpers\T;

$headerStyle = $headerStyle ?? false;

// Bell icon with badge
$bellHtml = Html::tag('i', '', ['class' => 'fas fa-bell']);
if ($unreadCount > 0) {
    $badgeText = $unreadCount > 99 ? '99+' : $unreadCount;
    $bellHtml .= Html::tag('span', $badgeText, [
        'class' => 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger',
        'style' => 'font-size: 0.6rem;',
    ]);
}

// Start wrapper only if not header style
if (!$headerStyle) {
    echo Html::beginTag('div', ['class' => $wrapperClass . ' dropdown']);
}

// Note: data-bs-toggle removed - unified DropdownManager handles all header dropdowns
echo Html::a($bellHtml, '#', [
    'class' => 'nav-link dropdown-toggle position-relative',
    'id' => 'notificationDropdown',
    'role' => 'button',
    'aria-expanded' => 'false',
    'title' => T::t('Notifications'),
]);

// Dropdown menu
echo Html::beginTag('div', [
    'class' => 'dropdown-menu dropdown-menu-end notification-dropdown',
    'aria-labelledby' => 'notificationDropdown',
    'style' => 'width: 320px; max-height: 400px; overflow-y: auto;',
]);

// Header
echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center px-3 py-2 border-bottom']);
    echo Html::tag('h6', T::t('Notifications'), ['class' => 'mb-0']);
    if ($unreadCount > 0) {
        echo Html::a(T::t('Mark all as read'), ['/notification/mark-all-read'], [
            'class' => 'small text-decoration-none',
            'data-method' => 'post',
        ]);
    }
echo Html::endTag('div');

// Notifications list
if (empty($notifications)) {
    echo Html::beginTag('div', ['class' => 'text-center py-4 text-muted']);
        echo Html::tag('i', '', ['class' => 'fas fa-bell-slash fa-2x mb-2 d-block']);
        echo Html::tag('span', T::t('No notifications'));
    echo Html::endTag('div');
} else {
    echo Html::beginTag('div', ['class' => 'list-group list-group-flush']);

    foreach ($notifications as $notification) {
        $itemClass = 'list-group-item list-group-item-action notification-item';
        if (!$notification->isRead()) {
            $itemClass .= ' notification-unread';
        }

        // Generate proper URL - if action_url exists use it, otherwise redirect to all notifications
        $itemUrl = $notification->action_url ?: Url::to(['/notification/index']);

        echo Html::beginTag('a', [
            'href' => $itemUrl,
            'class' => $itemClass,
        ]);

            echo Html::beginTag('div', ['class' => 'd-flex w-100']);
                // Icon
                echo Html::beginTag('div', ['class' => 'me-3']);
                    echo Html::tag('i', '', [
                        'class' => ($notification->icon ?: 'fas fa-bell') . ' ' . $notification->getTypeClass(),
                        'style' => 'font-size: 1.2rem;',
                    ]);
                echo Html::endTag('div');

                // Content
                echo Html::beginTag('div', ['class' => 'flex-grow-1']);
                    echo Html::beginTag('div', ['class' => 'd-flex w-100 justify-content-between']);
                        echo Html::tag('strong', Html::encode($notification->title), ['class' => 'mb-1 small']);
                        echo Html::tag('small', $notification->getTimeAgo(), ['class' => 'text-muted']);
                    echo Html::endTag('div');

                    if ($notification->message) {
                        echo Html::tag('small', Html::encode(mb_substr($notification->message, 0, 80) . (mb_strlen($notification->message) > 80 ? '...' : '')), [
                            'class' => 'text-muted d-block',
                        ]);
                    }
                echo Html::endTag('div');

                // Unread indicator
                if (!$notification->isRead()) {
                    echo Html::beginTag('div', ['class' => 'ms-2 align-self-center']);
                        echo Html::tag('span', '', ['class' => 'badge bg-primary rounded-circle', 'style' => 'width: 8px; height: 8px;']);
                    echo Html::endTag('div');
                }
            echo Html::endTag('div');

        echo Html::endTag('a');
    }

    echo Html::endTag('div');
}

// Footer - View all link
echo Html::beginTag('div', ['class' => 'border-top text-center py-2']);
    echo Html::a(
        T::t('View all notifications'),
        ['/notification/index'],
        ['class' => 'small text-decoration-none']
    );
echo Html::endTag('div');

// Close dropdown menu div
echo Html::endTag('div');

// End wrapper only if not header style
if (!$headerStyle) {
    echo Html::endTag('div');
}
