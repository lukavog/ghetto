<?php
/**
 * Mega Menu Section Partial
 *
 * Renders a single category section within the mega menu.
 *
 * @var array $section Section data with label, icon, items
 * @var array $megaConfig Mega menu configuration
 */

use yii\helpers\Html;
use yii\helpers\Url;
use app\helpers\HeaderHelper;
use app\helpers\T;

$items = $section['items'] ?? [];
$showIcons = $megaConfig['showIcons'] ?? true;
$showDescriptions = $megaConfig['showDescriptions'] ?? true;
$showCategoryIcons = $megaConfig['showCategoryIcons'] ?? true;

// Build section classes
$sectionClasses = ['megamenu-section'];
$span = $section['span'] ?? 1;
if ($span > 1) {
    $sectionClasses[] = 'megamenu-section--span-' . $span;
}
?>

<?php echo Html::beginTag('div', ['class' => implode(' ', $sectionClasses)]); ?>

    <?php // Section header ?>
    <?php echo Html::beginTag('div', ['class' => 'megamenu-section__header']); ?>
        <?php if ($showCategoryIcons && !empty($section['icon'])): ?>
            <?php echo Html::tag('i', '', ['class' => $section['icon'] . ' megamenu-section__icon']); ?>
        <?php endif; ?>
        <?php echo Html::tag('span', Html::encode($section['label']), ['class' => 'megamenu-section__label']); ?>
    <?php echo Html::endTag('div'); ?>

    <?php // Section items ?>
    <?php echo Html::beginTag('ul', ['class' => 'megamenu-section__items']); ?>
        <?php foreach ($items as $item): ?>
            <?php echo Html::beginTag('li'); ?>
                <?php
                $url = is_array($item['url']) ? Url::to($item['url']) : $item['url'];
                $isActive = HeaderHelper::isMenuItemActive($item['url'] ?? null);

                echo Html::beginTag('a', [
                    'href' => $url,
                    'class' => 'megamenu-link' . ($isActive ? ' active' : ''),
                    'aria-current' => $isActive ? 'page' : null,
                ]);
                ?>

                    <?php // Item icon ?>
                    <?php if ($showIcons && !empty($item['icon'])): ?>
                        <?php echo Html::tag('span', Html::tag('i', '', ['class' => $item['icon']]), [
                            'class' => 'megamenu-link__icon',
                        ]); ?>
                    <?php endif; ?>

                    <?php // Item content ?>
                    <?php echo Html::beginTag('span', ['class' => 'megamenu-link__content']); ?>

                        <?php // Label with optional badge ?>
                        <?php echo Html::beginTag('span', ['class' => 'megamenu-link__label']); ?>
                            <?php echo Html::encode($item['label']); ?>
                            <?php if (!empty($item['badge'])): ?>
                                <?php echo Html::tag('span', Html::encode($item['badge']), [
                                    'class' => 'megamenu-link__badge ' . ($item['badgeClass'] ?? 'badge-primary-brand'),
                                ]); ?>
                            <?php endif; ?>
                        <?php echo Html::endTag('span'); ?>

                        <?php // Description ?>
                        <?php if ($showDescriptions && !empty($item['description'])): ?>
                            <?php echo Html::tag('span', Html::encode($item['description']), [
                                'class' => 'megamenu-link__description',
                            ]); ?>
                        <?php endif; ?>

                    <?php echo Html::endTag('span'); ?>

                <?php echo Html::endTag('a'); ?>
            <?php echo Html::endTag('li'); ?>
        <?php endforeach; ?>
    <?php echo Html::endTag('ul'); ?>

<?php echo Html::endTag('div'); ?>
