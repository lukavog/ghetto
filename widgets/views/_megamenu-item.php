<?php
/**
 * Mega Menu Item Partial
 *
 * Renders a single mega menu nav item with its panel.
 *
 * @var array $item Mega menu item data (supports both processed and raw format)
 * @var bool $isActive Whether this item is currently active
 */

use yii\helpers\Html;
use yii\helpers\Url;
use app\helpers\HeaderHelper;
use app\helpers\T;

// Handle both processed (megaConfig) and raw (megamenu) formats
if (isset($item['megaConfig'])) {
    // Already processed (from getMegaMenuItems)
    $megaConfig = $item['megaConfig'];
} else {
    // Raw format (from getMenuItemsByZone) - process it
    $megaConfig = HeaderHelper::getMegaMenuItemConfig($item);
    $megaConfig['sections'] = HeaderHelper::processMegaMenuSections($megaConfig['sections'] ?? []);

    // Process featured
    $featured = $megaConfig['featured'] ?? ['enabled' => false];
    if (!empty($featured['enabled']) && !empty($featured['items'])) {
        $featured['items'] = HeaderHelper::filterMegaMenuItemsByRole($featured['items']);
        $megaConfig['featured'] = $featured;
    }

    // Process footer
    $footer = $megaConfig['footer'] ?? ['enabled' => false];
    if (!empty($footer['enabled']) && !empty($footer['links'])) {
        $footer['links'] = array_map(function ($link) {
            return [
                'label' => T::t($link['label'] ?? ''),
                'url' => $link['url'] ?? '#',
                'icon' => $link['icon'] ?? '',
                'class' => $link['class'] ?? '',
            ];
        }, $footer['links']);
        $megaConfig['footer'] = $footer;
    }
}

$megaClasses = HeaderHelper::getMegaMenuCssClasses($megaConfig);
$sections = $megaConfig['sections'] ?? [];
$featured = $megaConfig['featured'] ?? ['enabled' => false];
$footer = $megaConfig['footer'] ?? ['enabled' => false];

// Check if active (any child URL matches)
$isActive = false;
foreach ($sections as $section) {
    foreach ($section['items'] ?? [] as $sectionItem) {
        if (HeaderHelper::isMenuItemActive($sectionItem['url'] ?? null)) {
            $isActive = true;
            break 2;
        }
    }
}
?>

<?php echo Html::beginTag('li', [
    'class' => 'nav-item megamenu-item' . ($isActive ? ' active' : ''),
]); ?>
    <?php
    // Build trigger label
    $triggerLabel = '';
    if (!empty($item['icon'])) {
        $triggerLabel .= Html::tag('i', '', ['class' => $item['icon'] . ' me-1']);
    }
    $triggerLabel .= Html::encode($item['label']);
    $triggerLabel .= Html::tag('i', '', ['class' => 'fas fa-chevron-down megamenu-caret']);

    // Render trigger link
    echo Html::a($triggerLabel, $item['url'], [
        'class' => 'nav-link megamenu-trigger' . ($isActive ? ' active' : ''),
        'aria-expanded' => 'false',
        'aria-haspopup' => 'true',
    ]);
    ?>

    <?php // Mega menu panel ?>
    <?php echo Html::beginTag('div', [
        'class' => 'megamenu-panel ' . $megaClasses,
    ]); ?>
        <?php echo Html::beginTag('div', ['class' => 'megamenu-container']); ?>
            <?php echo Html::beginTag('div', ['class' => 'megamenu-content']); ?>

                <?php // Sections ?>
                <?php if (!empty($sections)): ?>
                    <?php echo Html::beginTag('div', ['class' => 'megamenu-sections']); ?>
                        <?php foreach ($sections as $section): ?>
                            <?php echo $this->render('_megamenu-section', [
                                'section' => $section,
                                'megaConfig' => $megaConfig,
                            ]); ?>
                        <?php endforeach; ?>
                    <?php echo Html::endTag('div'); ?>
                <?php endif; ?>

                <?php // Featured area (right position) ?>
                <?php if (!empty($featured['enabled']) && ($featured['position'] ?? 'right') === 'right'): ?>
                    <?php echo $this->render('_megamenu-featured', [
                        'featured' => $featured,
                        'megaConfig' => $megaConfig,
                    ]); ?>
                <?php endif; ?>

            <?php echo Html::endTag('div'); ?>

            <?php // Featured area (bottom position) ?>
            <?php if (!empty($featured['enabled']) && ($featured['position'] ?? 'right') === 'bottom'): ?>
                <?php echo $this->render('_megamenu-featured', [
                    'featured' => $featured,
                    'megaConfig' => $megaConfig,
                ]); ?>
            <?php endif; ?>

            <?php // Footer ?>
            <?php if (!empty($footer['enabled'])): ?>
                <?php echo $this->render('_megamenu-footer', [
                    'footer' => $footer,
                ]); ?>
            <?php endif; ?>

        <?php echo Html::endTag('div'); ?>
    <?php echo Html::endTag('div'); ?>

<?php echo Html::endTag('li'); ?>
