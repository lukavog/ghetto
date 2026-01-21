<?php

/**
 * Mobile Navigation Item
 *
 * Renders a navigation item that supports:
 * - Simple links
 * - Dropdown items (rendered as accordions)
 * - Mega menu items (flattened into accordion sections)
 *
 * @var yii\web\View $this
 * @var array $item Menu item configuration
 */

use app\helpers\HeaderHelper;
use app\helpers\T;
use yii\bootstrap5\Html;

$itemType = HeaderHelper::getItemType($item);

// Skip utility items - they're rendered in the utility bar
if (in_array($itemType, ['language', 'theme', 'notification', 'user'])) {
    return;
}

$label = T::t($item['label'] ?? '');
$icon = $item['icon'] ?? '';
$url = $item['url'] ?? '#';
$isActive = HeaderHelper::isMenuItemActive($url);

// Collect sub-items based on item type
$subItems = [];
$hasSubItems = false;

if ($itemType === 'megamenu') {
    // Flatten mega menu sections into a single list
    $megaConfig = isset($item['megaConfig']) ? $item['megaConfig'] : ($item['megamenu'] ?? []);
    $sections = $megaConfig['sections'] ?? [];
    foreach ($sections as $section) {
        foreach ($section['items'] ?? [] as $sectionItem) {
            $subItems[] = $sectionItem;
        }
    }
    $hasSubItems = !empty($subItems);

    // Check if any sub-item is active
    if (!$isActive) {
        foreach ($subItems as $subItem) {
            if (HeaderHelper::isMenuItemActive($subItem['url'] ?? null)) {
                $isActive = true;
                break;
            }
        }
    }
} elseif ($itemType === 'dropdown' || !empty($item['items'])) {
    $subItems = $item['items'] ?? [];
    $hasSubItems = !empty($subItems);

    // Check if any sub-item is active
    if (!$isActive) {
        foreach ($subItems as $subItem) {
            if (HeaderHelper::isMenuItemActive($subItem['url'] ?? null)) {
                $isActive = true;
                break;
            }
        }
    }
}

// Generate unique ID for accordion
$itemId = 'mobile-nav-' . md5($label . rand(1000, 9999));

// Build icon HTML
$iconHtml = '';
if (!empty($icon)) {
    $iconHtml = Html::tag('i', '', ['class' => $icon . ' mobile-nav-icon']);
}

?>

<?php if ($hasSubItems): ?>
    <?php // Expandable item with accordion ?>
    <?php echo Html::beginTag('div', ['class' => 'mobile-nav-accordion']); ?>

        <?php // Accordion trigger button ?>
        <?php echo Html::button(
            $iconHtml .
            Html::tag('span', $label, ['class' => 'mobile-nav-label']) .
            Html::tag('i', '', ['class' => 'fas fa-chevron-down mobile-nav-chevron']),
            [
                'class' => 'mobile-nav-item' . ($isActive ? ' active' : ''),
                'data-toggle' => 'mobile-accordion',
                'data-target' => $itemId,
                'type' => 'button',
            ]
        ); ?>

        <?php // Accordion content ?>
        <?php echo Html::beginTag('div', ['class' => 'mobile-nav-subitems', 'id' => $itemId]); ?>
            <?php foreach ($subItems as $subItem): ?>
                <?php
                $subLabel = T::t($subItem['label'] ?? '');
                $subIcon = $subItem['icon'] ?? '';
                $subUrl = $subItem['url'] ?? '#';
                $subIsActive = HeaderHelper::isMenuItemActive($subUrl);

                $subIconHtml = '';
                if (!empty($subIcon)) {
                    $subIconHtml = Html::tag('i', '', ['class' => $subIcon]);
                }
                ?>
                <?php echo Html::a(
                    $subIconHtml . $subLabel,
                    $subUrl,
                    ['class' => 'mobile-nav-subitem' . ($subIsActive ? ' active' : '')]
                ); ?>
            <?php endforeach; ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('div'); ?>

<?php else: ?>
    <?php // Simple link ?>
    <?php echo Html::a(
        $iconHtml . Html::tag('span', $label, ['class' => 'mobile-nav-label']),
        $url,
        ['class' => 'mobile-nav-item' . ($isActive ? ' active' : '')]
    ); ?>

<?php endif; ?>
