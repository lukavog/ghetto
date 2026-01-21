<?php
/**
 * Mega Menu Featured Partial
 *
 * Renders the featured/highlighted section of a mega menu.
 *
 * @var array $featured Featured configuration with items and CTA
 * @var array $megaConfig Mega menu configuration
 */

use yii\helpers\Html;
use yii\helpers\Url;
use app\helpers\T;

$items = $featured['items'] ?? [];
$cta = $featured['cta'] ?? ['enabled' => false];
$title = $featured['title'] ?? '';
$position = $featured['position'] ?? 'right';
$showIcons = $megaConfig['showIcons'] ?? true;
$showDescriptions = $megaConfig['showDescriptions'] ?? true;

// Build featured classes
$featuredClasses = ['megamenu-featured'];
if ($position === 'bottom') {
    $featuredClasses[] = 'megamenu-featured--bottom';
}
?>

<?php echo Html::beginTag('div', ['class' => implode(' ', $featuredClasses)]); ?>

    <?php // Title ?>
    <?php if (!empty($title)): ?>
        <?php echo Html::tag('div', Html::encode($title), ['class' => 'megamenu-featured__title']); ?>
    <?php endif; ?>

    <?php // Featured items ?>
    <?php if (!empty($items)): ?>
        <?php echo Html::beginTag('ul', ['class' => 'megamenu-featured__items']); ?>
            <?php foreach ($items as $item): ?>
                <?php echo Html::beginTag('li'); ?>
                    <?php
                    $url = is_array($item['url']) ? Url::to($item['url']) : $item['url'];

                    echo Html::beginTag('a', [
                        'href' => $url,
                        'class' => 'megamenu-link',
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
    <?php endif; ?>

    <?php // CTA Card ?>
    <?php if (!empty($cta['enabled'])): ?>
        <?php echo Html::beginTag('div', ['class' => 'megamenu-cta']); ?>

            <?php // CTA Image ?>
            <?php if (!empty($cta['image'])): ?>
                <?php echo Html::img(Url::to($cta['image']), [
                    'alt' => $cta['title'] ?? '',
                    'class' => 'megamenu-cta__image',
                ]); ?>
            <?php endif; ?>

            <?php // CTA Title ?>
            <?php if (!empty($cta['title'])): ?>
                <?php echo Html::tag('div', Html::encode($cta['title']), [
                    'class' => 'megamenu-cta__title',
                ]); ?>
            <?php endif; ?>

            <?php // CTA Description ?>
            <?php if (!empty($cta['description'])): ?>
                <?php echo Html::tag('div', Html::encode($cta['description']), [
                    'class' => 'megamenu-cta__description',
                ]); ?>
            <?php endif; ?>

            <?php // CTA Button ?>
            <?php if (!empty($cta['buttonLabel']) && !empty($cta['buttonUrl'])): ?>
                <?php
                $buttonUrl = is_array($cta['buttonUrl']) ? Url::to($cta['buttonUrl']) : $cta['buttonUrl'];
                $buttonClass = 'btn ' . ($cta['buttonClass'] ?? 'btn-brand-primary') . ' megamenu-cta__button';

                echo Html::a(Html::encode($cta['buttonLabel']), $buttonUrl, [
                    'class' => $buttonClass,
                ]);
                ?>
            <?php endif; ?>

        <?php echo Html::endTag('div'); ?>
    <?php endif; ?>

<?php echo Html::endTag('div'); ?>
