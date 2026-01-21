<?php

/** @var yii\web\View $this */

use app\widgets\ThemeWidget;
use yii\helpers\Html;
use app\helpers\T;
use app\helpers\SeoHelper;

$this->title = T::t('Theme Widget Test');
SeoHelper::setTitle($this->title);
$this->params['breadcrumbs'][] = $this->title;
?>
<?php
echo Html::beginTag('div', ['class' => 'site-theme-test']);
    echo Html::tag('h1', Html::encode($this->title), []);
    echo Html::tag('p', T::t('Testing all theme widget types and configurations'), ['class' => 'lead']);

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('1. Floating Widget (Default)'), []);
    echo Html::tag('p', T::t('Fixed position floating button (check bottom-right corner)'), []);
    echo Html::tag('code', '&lt;?= ThemeWidget::widget() ?&gt;', []);

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('2. Bootstrap Dropdown'), []);
    echo Html::tag('p', T::t('Inline dropdown widget for navbar or inline placement:'), []);
    echo ThemeWidget::widget([
        'type' => 'dropdown',
        'showLabels' => true,
    ]);
    echo Html::tag('br', '', []);
    echo Html::tag('br', '', []);
    echo Html::tag('code', '&lt;?= ThemeWidget::widget([\'type\' =&gt; \'dropdown\']) ?&gt;', []);

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('3. Toggle Switch'), []);
    echo Html::tag('p', T::t('Simple light/dark toggle (no system option):'), []);
    echo ThemeWidget::widget([
        'type' => 'toggle',
        'showLabels' => true,
        'size' => 'medium',
    ]);
    echo Html::tag('br', '', []);
    echo Html::tag('br', '', []);
    echo Html::tag('code', '&lt;?= ThemeWidget::widget([\'type\' =&gt; \'toggle\']) ?&gt;', []);

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('4. Segmented Control'), []);
    echo Html::tag('p', T::t('iOS-style segmented control with all options visible:'), []);
    echo ThemeWidget::widget([
        'type' => 'segmented',
        'showLabels' => true,
        'size' => 'medium',
    ]);
    echo Html::tag('br', '', []);
    echo Html::tag('br', '', []);
    echo Html::tag('code', '&lt;?= ThemeWidget::widget([\'type\' =&gt; \'segmented\']) ?&gt;', []);

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('5. Custom Configuration'), []);
    echo Html::tag('p', T::t('Dropdown with custom icons and labels:'), []);
    echo ThemeWidget::widget([
        'type' => 'dropdown',
        'showLabels' => true,
        'icons' => [
            'light' => '🔆',
            'dark' => '🌑',
            'system' => '🖥️'
        ],
        'labels' => [
            'light' => 'Bright',
            'dark' => 'Night',
            'system' => 'Auto'
        ],
    ]);
    echo Html::tag('br', '', []);
    echo Html::tag('br', '', []);
    echo Html::tag('code', '&lt;?= ThemeWidget::widget([\'icons\' =&gt; [...], \'labels\' =&gt; [...]]) ?&gt;', []);

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('6. Size Variations'), []);
    echo Html::beginTag('div', ['class' => 'row']);
        echo Html::beginTag('div', ['class' => 'col-md-4']);
            echo Html::tag('h4', T::t('Small'), []);
            echo ThemeWidget::widget([
                'type' => 'segmented',
                'size' => 'small',
                'showLabels' => false,
            ]);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'col-md-4']);
            echo Html::tag('h4', T::t('Medium (default)'), []);
            echo ThemeWidget::widget([
                'type' => 'segmented',
                'size' => 'medium',
                'showLabels' => false,
            ]);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'col-md-4']);
            echo Html::tag('h4', T::t('Large'), []);
            echo ThemeWidget::widget([
                'type' => 'segmented',
                'size' => 'large',
                'showLabels' => false,
            ]);
        echo Html::endTag('div');
    echo Html::endTag('div');

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('Configuration in params.php'), []);
    echo Html::tag('p', T::t('Default widget settings are configured in') . ' ' . Html::tag('code', 'config/params.php') . ':', []);
    echo Html::tag('pre', Html::tag('code', "'theme' => [
    'widget' => [
        'type' => 'floating',           // 'floating', 'dropdown', 'toggle', 'segmented'
        'position' => 'bottom-right',   // 'bottom-right', 'bottom-left', 'top-right', 'top-left'
        'size' => 'medium',             // 'small', 'medium', 'large'
        'shape' => 'circle',            // 'circle', 'square', 'rounded'
        'showLabels' => true,
        'icons' => ['light' => '☀️', 'dark' => '🌙', 'system' => '💻'],
        'labels' => ['light' => 'Light', 'dark' => 'Dark', 'system' => 'System'],
    ],
]"), []);

    echo Html::tag('hr', '', []);

    echo Html::tag('h2', T::t('JavaScript API'), []);
    echo Html::tag('p', T::t('Control theme programmatically:'), []);
    echo Html::beginTag('div', ['class' => 'btn-group', 'role' => 'group']);
        echo Html::button(T::t('Set Light'), ['type' => 'button', 'class' => 'btn btn-outline-primary', 'onclick' => "setTheme('light')"]);
        echo Html::button(T::t('Set Dark'), ['type' => 'button', 'class' => 'btn btn-outline-primary', 'onclick' => "setTheme('dark')"]);
        echo Html::button(T::t('Set System'), ['type' => 'button', 'class' => 'btn btn-outline-primary', 'onclick' => "setTheme('system')"]);
        echo Html::button(T::t('Toggle'), ['type' => 'button', 'class' => 'btn btn-outline-secondary', 'onclick' => 'toggleTheme()']);
        echo Html::button(T::t('Get Current'), ['type' => 'button', 'class' => 'btn btn-outline-info', 'onclick' => "alert('Current: ' + getCurrentTheme())"]);
    echo Html::endTag('div');
    echo Html::tag('br', '', []);
    echo Html::tag('br', '', []);
    echo Html::tag('pre', Html::tag('code', "window.setTheme('dark');      // " . T::t('Set specific theme') . "

window.toggleTheme();          // " . T::t('Toggle between light/dark') . "

window.getCurrentTheme();      // " . T::t('Get current theme')), []);
echo Html::endTag('div');
?>
