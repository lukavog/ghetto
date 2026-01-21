<?php
/**
 * Segmented control theme switcher view
 *
 * @var string $widgetId Unique widget ID
 * @var string $classes CSS classes
 * @var array $icons Theme icons
 * @var array $labels Theme labels
 * @var bool $showLabels Show labels flag
 * @var array $themes Available themes
 */

use app\helpers\T;
use yii\helpers\Html;
?>

<div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?>">
    <div class="theme-segmented-control">
        <?php foreach ($themes as $theme): ?>
            <button type="button"
                    class="theme-segment-btn"
                    data-theme-option="<?php echo Html::encode($theme) ?>"
                    aria-label="<?php echo T::t('Switch to') ?> <?php echo T::t($labels[$theme]) ?> <?php echo T::t('theme') ?>">
                <span class="theme-segment-icon"><?php echo Html::encode($icons[$theme]) ?></span>
                <?php if ($showLabels): ?>
                    <span class="theme-segment-label"><?php echo T::t($labels[$theme]) ?></span>
                <?php endif; ?>
            </button>
        <?php endforeach; ?>
        <div class="theme-segment-indicator"></div>
    </div>
</div>
<script>
(function() {
    var stored = null;
    try { stored = localStorage.getItem('theme-preference'); } catch(e) {}
    var pref = stored || 'system';
    var activeBtn = document.querySelector('#<?php echo Html::encode($widgetId) ?> [data-theme-option="' + pref + '"]');
    if (activeBtn) activeBtn.classList.add('active');
})();
</script>
