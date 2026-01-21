<?php

/**
 * Regular navigation link
 *
 * @var yii\web\View $this
 * @var array $item Menu item configuration
 */

use app\helpers\HeaderHelper;
use app\helpers\T;
use yii\bootstrap5\Html;

$isActive = HeaderHelper::isMenuItemActive($item['url'] ?? null);
$label = T::t($item['label'] ?? '');

// Add icon if present
if (!empty($item['icon'])) {
    $label = Html::tag('i', '', ['class' => $item['icon'] . ' me-1']) . $label;
}

echo Html::beginTag('li', ['class' => 'nav-item' . ($isActive ? ' active' : '')]);
    echo Html::a($label, $item['url'] ?? '#', [
        'class' => 'nav-link' . ($isActive ? ' active' : ''),
    ]);
echo Html::endTag('li');
