<?php

/**
 * User dropdown menu
 *
 * Shows login link for guests, user menu for authenticated users
 *
 * @var yii\web\View $this
 * @var array $item Menu item configuration (optional config)
 */

use app\helpers\RbacHelper;
use app\helpers\T;
use yii\bootstrap5\Html;

$user = Yii::$app->user;

if ($user->isGuest) {
    // Guest: Show Login link
    echo Html::beginTag('li', ['class' => 'nav-item']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-sign-in-alt me-1']) . T::t('Login'),
            ['/site/login'],
            ['class' => 'nav-link']
        );
    echo Html::endTag('li');
} else {
    // Authenticated: Show user dropdown
    $identity = $user->identity;
    $username = Html::encode($identity->username);
    $avatarUrl = $identity->getAvatarUrl();

    echo Html::beginTag('li', ['class' => 'nav-item dropdown']);
        // Note: data-bs-toggle removed - unified DropdownManager handles all header dropdowns
        echo Html::a(
            Html::img($avatarUrl, [
                'class' => 'rounded-circle me-1',
                'alt' => $username,
                'style' => 'width: 24px; height: 24px; object-fit: cover;',
            ]) . $username,
            '#',
            [
                'class' => 'nav-link dropdown-toggle d-flex align-items-center',
                'id' => 'userDropdown',
                'role' => 'button',
                'aria-expanded' => 'false',
            ]
        );

        echo Html::beginTag('ul', ['class' => 'dropdown-menu dropdown-menu-end', 'aria-labelledby' => 'userDropdown']);

            // Profile link
            echo Html::tag('li', Html::a(
                Html::tag('i', '', ['class' => 'fas fa-user me-2']) . T::t('My Profile'),
                ['/user/profile'],
                ['class' => 'dropdown-item']
            ));

            // Settings link
            echo Html::tag('li', Html::a(
                Html::tag('i', '', ['class' => 'fas fa-cog me-2']) . T::t('Settings'),
                ['/user/settings'],
                ['class' => 'dropdown-item']
            ));

            // Admin Panel link (if user has permission)
            if (RbacHelper::checkAccess('viewAdminPanel')) {
                echo Html::tag('li', Html::tag('hr', '', ['class' => 'dropdown-divider']));
                echo Html::tag('li', Html::a(
                    Html::tag('i', '', ['class' => 'fas fa-tachometer-alt me-2']) . T::t('Admin Panel'),
                    ['/admin/index'],
                    ['class' => 'dropdown-item']
                ));
            }

            // Divider and Logout
            echo Html::tag('li', Html::tag('hr', '', ['class' => 'dropdown-divider']));
            echo Html::tag('li', Html::a(
                Html::tag('i', '', ['class' => 'fas fa-sign-out-alt me-2']) . T::t('Logout'),
                ['/site/logout'],
                ['class' => 'dropdown-item', 'data-method' => 'post']
            ));

        echo Html::endTag('ul');
    echo Html::endTag('li');
}
