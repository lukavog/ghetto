<?php
/**
 * Toggle switch theme switcher view (Light/Dark only)
 *
 * @var string $widgetId Unique widget ID
 * @var string $classes CSS classes
 * @var array $icons Theme icons
 * @var array $labels Theme labels
 * @var bool $showLabels Show labels flag
 * @var bool $headerStyle Use nav-link styling for header
 * @var array $themes Available themes
 */

use app\helpers\T;
use yii\helpers\Html;

$headerStyle = $headerStyle ?? false;
?>

<?php if ($headerStyle): ?>
    <?php // Header style: nav-item compatible toggle ?>
    <div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?> nav-link d-flex align-items-center">
        <label class="theme-toggle-switch theme-toggle-header mb-0">
            <?php if ($showLabels): ?>
                <span class="theme-toggle-label theme-toggle-label-light">
                    <?php echo Html::encode($icons['light']) ?>
                    <span class="d-none d-lg-inline ms-1"><?php echo T::t($labels['light']) ?></span>
                </span>
            <?php else: ?>
                <span class="theme-toggle-icon"><?php echo Html::encode($icons['light']) ?></span>
            <?php endif; ?>

            <input type="checkbox"
                   class="theme-toggle-input"
                   data-theme-toggle
                   aria-label="<?php echo T::t('Toggle theme') ?>">
            <span class="theme-toggle-slider"></span>

            <?php if ($showLabels): ?>
                <span class="theme-toggle-label theme-toggle-label-dark">
                    <?php echo Html::encode($icons['dark']) ?>
                    <span class="d-none d-lg-inline ms-1"><?php echo T::t($labels['dark']) ?></span>
                </span>
            <?php else: ?>
                <span class="theme-toggle-icon"><?php echo Html::encode($icons['dark']) ?></span>
            <?php endif; ?>
        </label>
    </div>
<?php else: ?>
    <?php // Regular style with wrapper ?>
    <div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?>">
        <label class="theme-toggle-switch">
            <?php if ($showLabels): ?>
                <span class="theme-toggle-label theme-toggle-label-light">
                    <?php echo Html::encode($icons['light']) ?>
                    <?php echo T::t($labels['light']) ?>
                </span>
            <?php endif; ?>

            <input type="checkbox"
                   class="theme-toggle-input"
                   data-theme-toggle
                   aria-label="<?php echo T::t('Toggle theme') ?>">
            <span class="theme-toggle-slider"></span>

            <?php if ($showLabels): ?>
                <span class="theme-toggle-label theme-toggle-label-dark">
                    <?php echo Html::encode($icons['dark']) ?>
                    <?php echo T::t($labels['dark']) ?>
                </span>
            <?php endif; ?>
        </label>
    </div>
<?php endif; ?>
