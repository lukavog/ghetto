<?php
/**
 * Bootstrap dropdown theme switcher view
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

$iconsJson = json_encode($icons);
$headerStyle = $headerStyle ?? false;
?>

<?php if ($headerStyle): ?>
    <?php // Header style: Clean nav-link dropdown ?>
    <?php // Note: data-bs-toggle removed - unified DropdownManager handles all header dropdowns ?>
    <span id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?>">
        <a class="nav-link dropdown-toggle d-flex align-items-center"
           href="#"
           id="<?php echo Html::encode($widgetId) ?>-toggle"
           role="button"
           aria-expanded="false"
           data-theme-menu-toggle>
            <span class="theme-switcher-icon"></span>
            <?php if ($showLabels): ?>
                <span class="theme-switcher-label ms-1"><?php echo T::t('Theme') ?></span>
            <?php endif; ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end theme-switcher-menu" aria-labelledby="<?php echo Html::encode($widgetId) ?>-toggle" data-theme-menu>
            <?php foreach ($themes as $theme): ?>
                <li>
                    <a class="dropdown-item theme-option d-flex align-items-center"
                       href="#"
                       data-theme-option="<?php echo Html::encode($theme) ?>">
                        <span class="theme-option-icon me-2"><?php echo Html::encode($icons[$theme]) ?></span>
                        <span class="theme-option-label"><?php echo T::t($labels[$theme]) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </span>
    <script>
    (function() {
        var icons = <?php echo $iconsJson ?>;
        var stored = null;
        try { stored = localStorage.getItem('theme-preference'); } catch(e) {}
        var pref = stored || 'system';
        var toggleEl = document.getElementById('<?php echo Html::encode($widgetId) ?>-toggle');
        if (toggleEl) {
            var iconEl = toggleEl.querySelector('.theme-switcher-icon');
            if (iconEl) iconEl.textContent = icons[pref] || icons.system;
        }
        var menuEl = toggleEl ? toggleEl.nextElementSibling : null;
        if (menuEl) {
            var activeOpt = menuEl.querySelector('[data-theme-option="' + pref + '"]');
            if (activeOpt) activeOpt.classList.add('active');
        }
    })();
    </script>
<?php else: ?>
    <?php // Regular button style with wrapper ?>
    <div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?> dropdown">
        <button class="btn theme-switcher-btn dropdown-toggle"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                data-theme-menu-toggle>
            <span class="theme-switcher-icon"></span>
            <?php if ($showLabels): ?>
                <span class="theme-switcher-label"><?php echo T::t('Theme') ?></span>
            <?php endif; ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end theme-switcher-menu" data-theme-menu>
            <?php foreach ($themes as $theme): ?>
                <li>
                    <a class="dropdown-item theme-option"
                       href="#"
                       data-theme-option="<?php echo Html::encode($theme) ?>">
                        <span class="theme-option-icon"><?php echo Html::encode($icons[$theme]) ?></span>
                        <?php if ($showLabels): ?>
                            <span class="theme-option-label"><?php echo T::t($labels[$theme]) ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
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
<?php endif; ?>
