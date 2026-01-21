<?php

/**
 * Mobile Menu Button
 *
 * Configurable button to open mobile menu
 * Supports multiple styles, appearances, effects, and positions
 *
 * @var yii\web\View $this
 * @var array $config Button configuration from params
 * @var string $buttonPosition Screen corner position
 */

use app\helpers\T;
use yii\bootstrap5\Html;

// Get config with defaults
$style = $config['style'] ?? 'hamburger';
$appearance = $config['appearance'] ?? 'ghost';
$effect = $config['effect'] ?? 'scale';
$size = $config['size'] ?? 'md';
$position = $buttonPosition ?? 'top-right';

// Build CSS classes
$classes = [
    'mobile-menu-btn',
    'mobile-menu-btn-' . $style,
    'mobile-menu-btn-' . $appearance,
    'mobile-menu-btn-' . $size,
    'mobile-menu-btn-pos-' . $position,
];

if ($effect !== 'none') {
    $classes[] = 'mobile-menu-btn-effect-' . $effect;
}

?>

<?php echo Html::beginTag('button', [
    'class' => implode(' ', $classes),
    'id' => 'mobileMenuBtn',
    'type' => 'button',
    'aria-label' => T::t('Open menu'),
    'aria-expanded' => 'false',
    'aria-controls' => 'mobileMenuContainer',
]); ?>

    <?php // Ripple effect container ?>
    <?php if ($effect === 'ripple'): ?>
        <?php echo Html::tag('span', '', ['class' => 'mobile-menu-btn-ripple']); ?>
    <?php endif; ?>

    <?php // Button content based on style ?>
    <?php if ($style === 'hamburger'): ?>
        <?php // Animated hamburger lines with inline styles as failsafe ?>
        <?php echo Html::beginTag('span', [
            'class' => 'hamburger-box',
            'style' => 'display:block !important;width:24px !important;height:18px !important;min-width:24px !important;min-height:18px !important;position:relative !important;',
        ]); ?>
            <?php echo Html::tag('span', '', [
                'class' => 'hamburger-line hamburger-line-1',
                'style' => 'display:block !important;position:absolute !important;left:0 !important;width:100% !important;height:3px !important;background-color:#333 !important;top:0 !important;border-radius:2px !important;',
            ]); ?>
            <?php echo Html::tag('span', '', [
                'class' => 'hamburger-line hamburger-line-2',
                'style' => 'display:block !important;position:absolute !important;left:0 !important;width:100% !important;height:3px !important;background-color:#333 !important;top:50% !important;transform:translateY(-50%) !important;border-radius:2px !important;',
            ]); ?>
            <?php echo Html::tag('span', '', [
                'class' => 'hamburger-line hamburger-line-3',
                'style' => 'display:block !important;position:absolute !important;left:0 !important;width:100% !important;height:3px !important;background-color:#333 !important;bottom:0 !important;border-radius:2px !important;',
            ]); ?>
        <?php echo Html::endTag('span'); ?>

    <?php elseif ($style === 'dots'): ?>
        <?php // Dot grid (3x2) ?>
        <?php echo Html::beginTag('span', ['class' => 'dots-grid']); ?>
            <?php for ($i = 1; $i <= 6; $i++): ?>
                <?php echo Html::tag('span', '', ['class' => 'dot dot-' . $i]); ?>
            <?php endfor; ?>
        <?php echo Html::endTag('span'); ?>

    <?php elseif ($style === 'circle'): ?>
        <?php // Circle with icon ?>
        <?php echo Html::tag('span', '', ['class' => 'circle-icon']); ?>
        <?php echo Html::tag('i', '', ['class' => 'fas fa-bars circle-icon-open']); ?>
        <?php echo Html::tag('i', '', ['class' => 'fas fa-times circle-icon-close']); ?>

    <?php elseif ($style === 'text'): ?>
        <?php // Text with icon ?>
        <?php echo Html::tag('i', '', ['class' => 'fas fa-bars text-icon-open']); ?>
        <?php echo Html::tag('i', '', ['class' => 'fas fa-times text-icon-close']); ?>
        <?php echo Html::tag('span', T::t('Menu'), ['class' => 'btn-text']); ?>

    <?php endif; ?>

<?php echo Html::endTag('button'); ?>
