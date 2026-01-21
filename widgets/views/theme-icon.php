<?php
/**
 * Icon button theme switcher view
 *
 * A simple icon button that cycles through themes on click.
 * Designed for header/navbar integration.
 *
 * @var string $widgetId Unique widget ID
 * @var string $classes CSS classes
 * @var array $icons Theme icons
 * @var array $labels Theme labels
 * @var bool $showLabels Show labels flag (ignored for icon type)
 * @var bool $headerStyle Use header styling
 * @var array $themes Available themes
 */

use app\helpers\T;
use yii\helpers\Html;

// Build button classes
$buttonClasses = ['admin-header-icon', 'theme-icon-button'];
if (!empty($headerStyle)) {
    $buttonClasses[] = 'header-style';
}
?>

<?php echo Html::beginTag('div', ['id' => $widgetId, 'class' => $classes]); ?>
    <?php
    echo Html::button(
        Html::tag('i', '', [
            'class' => 'fas fa-moon theme-icon-dark',
            'style' => 'display: none;',
        ]) .
        Html::tag('i', '', [
            'class' => 'fas fa-sun theme-icon-light',
            'style' => 'display: none;',
        ]) .
        Html::tag('i', '', [
            'class' => 'fas fa-desktop theme-icon-system',
            'style' => 'display: none;',
        ]),
        [
            'type' => 'button',
            'class' => implode(' ', $buttonClasses),
            'data-theme-icon-toggle' => true,
            'title' => T::t('Toggle theme'),
            'aria-label' => T::t('Toggle theme'),
        ]
    );
    ?>
<?php echo Html::endTag('div'); ?>

<?php
// Register inline script to handle theme icon display
$js = <<<JS
(function() {
    var container = document.getElementById('$widgetId');
    if (!container) return;

    var button = container.querySelector('[data-theme-icon-toggle]');
    if (!button) return;

    var darkIcon = button.querySelector('.theme-icon-dark');
    var lightIcon = button.querySelector('.theme-icon-light');
    var systemIcon = button.querySelector('.theme-icon-system');

    function updateIcon() {
        var stored = null;
        try { stored = localStorage.getItem('theme-preference'); } catch(e) {}
        var pref = stored || 'system';

        // Hide all icons
        darkIcon.style.display = 'none';
        lightIcon.style.display = 'none';
        systemIcon.style.display = 'none';

        // Show current theme icon
        if (pref === 'dark') {
            darkIcon.style.display = '';
        } else if (pref === 'light') {
            lightIcon.style.display = '';
        } else {
            systemIcon.style.display = '';
        }
    }

    function cycleTheme() {
        var stored = null;
        try { stored = localStorage.getItem('theme-preference'); } catch(e) {}
        var current = stored || 'system';

        // Cycle: light -> dark -> system -> light
        var next = 'light';
        if (current === 'light') next = 'dark';
        else if (current === 'dark') next = 'system';

        // Save preference
        try { localStorage.setItem('theme-preference', next); } catch(e) {}

        // Apply theme
        var effectiveTheme = next;
        if (next === 'system') {
            effectiveTheme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', effectiveTheme);
        document.documentElement.setAttribute('data-bs-theme', effectiveTheme);

        // Update icon
        updateIcon();

        // Dispatch event for other components
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: next, effective: effectiveTheme } }));
    }

    button.addEventListener('click', cycleTheme);

    // Initial icon update
    updateIcon();

    // Listen for theme changes from other sources
    window.addEventListener('themeChanged', updateIcon);
})();
JS;

$this->registerJs($js, \yii\web\View::POS_END);
?>
