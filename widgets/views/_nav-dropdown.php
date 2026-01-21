<?php

/**
 * Regular dropdown menu with sub-items
 *
 * @var yii\web\View $this
 * @var array $item Menu item configuration with 'items' array
 */

use app\helpers\HeaderHelper;
use app\helpers\T;
use yii\bootstrap5\Html;

$label = T::t($item['label'] ?? '');

// Add icon if present
if (!empty($item['icon'])) {
    $label = Html::tag('i', '', ['class' => $item['icon'] . ' me-1']) . $label;
}

// Add chevron caret (like megamenu)
$label .= Html::tag('i', '', ['class' => 'fas fa-chevron-down dropdown-caret']);

$dropdownId = 'navbarDropdown' . rand(1000, 9999);

// Check if any sub-item is active (current route)
$hasActiveChild = false;
foreach ($item['items'] as $subItem) {
    if (HeaderHelper::isMenuItemActive($subItem['url'] ?? null)) {
        $hasActiveChild = true;
        break;
    }
}

echo Html::beginTag('li', ['class' => 'nav-item dropdown' . ($hasActiveChild ? ' active' : '')]);

    // Dropdown toggle
    // Note: data-bs-toggle removed - unified DropdownManager handles all header dropdowns
    echo Html::a($label, $item['url'] ?? '#', [
        'class' => 'nav-link dropdown-toggle' . ($hasActiveChild ? ' active' : ''),
        'id' => $dropdownId,
        'role' => 'button',
        'aria-expanded' => 'false',
    ]);

    // Dropdown menu
    echo Html::beginTag('ul', ['class' => 'dropdown-menu', 'aria-labelledby' => $dropdownId]);

        foreach ($item['items'] as $subItem) {
            $subLabel = T::t($subItem['label'] ?? '');
            $subIsActive = HeaderHelper::isMenuItemActive($subItem['url'] ?? null);

            // Add icon if present
            if (!empty($subItem['icon'])) {
                $subLabel = Html::tag('i', '', ['class' => $subItem['icon'] . ' me-2']) . $subLabel;
            }

            echo Html::tag('li', Html::a(
                $subLabel,
                $subItem['url'] ?? '#',
                ['class' => 'dropdown-item' . ($subIsActive ? ' active' : '')]
            ));
        }

    echo Html::endTag('ul');

echo Html::endTag('li');
