<?php

/**
 * Mobile Menu - Full-screen off-canvas navigation for mobile devices
 *
 * @var yii\web\View $this
 * @var array $leftItems Menu items for left zone
 * @var array $centerItems Menu items for center zone
 * @var array $rightItems Menu items for right zone (includes utilities)
 * @var array $mobileMenuConfig Mobile menu configuration
 */

use app\helpers\HeaderHelper;
use app\helpers\T;
use yii\bootstrap5\Html;

$user = Yii::$app->user;
$isGuest = $user->isGuest;
$identity = $isGuest ? null : $user->identity;

// Get menu panel position (left, right, bottom)
$menuPosition = $mobileMenuConfig['menuPosition'] ?? 'right';
$validPositions = ['left', 'right', 'bottom'];
if (!in_array($menuPosition, $validPositions)) {
    $menuPosition = 'right';
}

// Combine navigation items (left + center zones)
$navItems = array_merge($leftItems, $centerItems);

// Extract utility widgets from right zone
$utilityTypes = ['language', 'theme', 'notification'];
$utilities = [];
foreach ($rightItems as $item) {
    $type = HeaderHelper::getItemType($item);
    if (in_array($type, $utilityTypes)) {
        $utilities[$type] = $item;
    }
}

?>

<?php // Backdrop ?>
<?php echo Html::tag('div', '', ['class' => 'mobile-menu-backdrop', 'id' => 'mobileMenuBackdrop']); ?>

<?php // Mobile Menu Container ?>
<?php echo Html::beginTag('div', [
    'class' => 'mobile-menu-container mobile-menu-' . $menuPosition,
    'id' => 'mobileMenuContainer',
    'data-position' => $menuPosition,
]); ?>

    <?php // Header ?>
    <?php echo Html::beginTag('div', ['class' => 'mobile-menu-header']); ?>
        <?php echo Html::button(
            Html::tag('i', '', ['class' => 'fas fa-times']),
            ['class' => 'mobile-menu-close', 'id' => 'mobileMenuClose', 'aria-label' => T::t('Close menu')]
        ); ?>
        <?php echo Html::tag('span', T::t('Menu'), ['class' => 'mobile-menu-title']); ?>
        <?php // Spacer for centering ?>
        <?php echo Html::tag('div', '', ['style' => 'width: 40px;']); ?>
    <?php echo Html::endTag('div'); ?>

    <?php // User Card or Guest Login ?>
    <?php if (!$isGuest): ?>
        <?php echo $this->render('_mobile-user-card', ['identity' => $identity]); ?>
    <?php else: ?>
        <?php echo Html::beginTag('div', ['class' => 'mobile-guest-section']); ?>
            <?php echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-sign-in-alt me-2']) . T::t('Login'),
                ['/site/login'],
                ['class' => 'mobile-login-btn']
            ); ?>
        <?php echo Html::endTag('div'); ?>
    <?php endif; ?>

    <?php // Navigation Section ?>
    <?php echo Html::beginTag('nav', ['class' => 'mobile-nav-section']); ?>
        <?php foreach ($navItems as $item): ?>
            <?php echo $this->render('_mobile-nav-item', ['item' => $item]); ?>
        <?php endforeach; ?>
    <?php echo Html::endTag('nav'); ?>

    <?php // Utility Bar ?>
    <?php echo $this->render('_mobile-utility-bar', [
        'utilities' => $utilities,
        'isGuest' => $isGuest,
    ]); ?>

<?php echo Html::endTag('div'); ?>
