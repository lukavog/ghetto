<?php
/**
 * Floating theme switcher view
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

<?php
// Encode icons as JSON for inline script
$iconsJson = json_encode($icons);
?>
<div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?>">
    <!-- Theme Menu -->
    <div class="theme-switcher-menu" data-theme-menu>
        <?php foreach ($themes as $theme): ?>
            <div class="theme-option" data-theme-option="<?php echo Html::encode($theme) ?>">
                <span class="theme-option-icon"><?php echo Html::encode($icons[$theme]) ?></span>
                <?php if ($showLabels): ?>
                    <span class="theme-option-label"><?php echo T::t($labels[$theme]) ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Toggle Button -->
    <button class="theme-switcher-btn" data-theme-menu-toggle aria-label="<?php echo T::t('Toggle theme') ?>">
        <span class="theme-switcher-icon"></span>
    </button>
</div>
<script>
(function() {
    var icons = <?php echo $iconsJson ?>;
    var stored = null;
    try { stored = localStorage.getItem('theme-preference'); } catch(e) {}
    var pref = stored || 'system';
    var iconEl = document.querySelector('#<?php echo Html::encode($widgetId) ?> .theme-switcher-icon');
    if (iconEl) iconEl.textContent = icons[pref] || icons.system;
    var activeOpt = document.querySelector('#<?php echo Html::encode($widgetId) ?> [data-theme-option="' + pref + '"]');
    if (activeOpt) activeOpt.classList.add('active');
})();
</script>
