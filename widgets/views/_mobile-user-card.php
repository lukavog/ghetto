<?php

/**
 * Mobile User Card Component
 *
 * Displays user avatar, name, role badge, and quick action buttons
 *
 * @var yii\web\View $this
 * @var app\models\User $identity Current user identity
 */

use app\helpers\RbacHelper;
use app\helpers\T;
use yii\bootstrap5\Html;

$username = Html::encode($identity->username);
$avatarUrl = $identity->getAvatarUrl();
$userId = $identity->id;

// Get primary role
$roles = RbacHelper::getUserRoles($userId);
$primaryRole = !empty($roles) ? $roles[0] : 'user';

// Role badge styling
$roleBadgeClasses = [
    'superadmin' => 'bg-danger',
    'admin' => 'bg-warning text-dark',
    'moderator' => 'bg-info',
    'user' => 'bg-secondary',
];
$roleBadgeClass = $roleBadgeClasses[$primaryRole] ?? 'bg-secondary';

?>

<?php echo Html::beginTag('div', ['class' => 'mobile-user-card']); ?>

    <?php // User header with avatar and info ?>
    <?php echo Html::beginTag('div', ['class' => 'mobile-user-card-header']); ?>
        <?php echo Html::img($avatarUrl, [
            'class' => 'mobile-user-avatar',
            'alt' => $username,
        ]); ?>
        <?php echo Html::beginTag('div', ['class' => 'mobile-user-info']); ?>
            <?php echo Html::tag('span', $username, ['class' => 'mobile-user-name']); ?>
            <?php echo Html::tag('span', T::t(ucfirst($primaryRole)), ['class' => 'badge ' . $roleBadgeClass]); ?>
        <?php echo Html::endTag('div'); ?>
    <?php echo Html::endTag('div'); ?>

    <?php // Quick action buttons ?>
    <?php echo Html::beginTag('div', ['class' => 'mobile-user-actions']); ?>

        <?php // Profile ?>
        <?php echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-user']) . ' ' . T::t('Profile'),
            ['/user/profile'],
            ['class' => 'mobile-user-action']
        ); ?>

        <?php // Settings ?>
        <?php echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-cog']) . ' ' . T::t('Settings'),
            ['/user/settings'],
            ['class' => 'mobile-user-action']
        ); ?>

        <?php // Admin Panel (if permission) ?>
        <?php if (RbacHelper::checkAccess('viewAdminPanel')): ?>
            <?php echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-tachometer-alt']) . ' ' . T::t('Admin'),
                ['/admin/index'],
                ['class' => 'mobile-user-action']
            ); ?>
        <?php endif; ?>

        <?php // Logout ?>
        <?php echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-sign-out-alt']) . ' ' . T::t('Logout'),
            ['/site/logout'],
            ['class' => 'mobile-user-action mobile-user-action-logout', 'data-method' => 'post']
        ); ?>

    <?php echo Html::endTag('div'); ?>

<?php echo Html::endTag('div'); ?>
