<?php

use app\helpers\LanguageHelper;
use app\helpers\T;
use yii\helpers\Html;

/** @var string $widgetId */
/** @var string $classes */
/** @var app\models\Language[] $languages */
/** @var string $currentLang */
/** @var bool $showFlags */
/** @var bool $showNames */
/** @var bool $showCodes */
/** @var array $layoutParts */
/** @var string $location */

/**
 * Build display string from layout parts
 */
$buildDisplay = function($lang) use ($layoutParts) {
    $display = '';
    foreach ($layoutParts as $part) {
        switch ($part['type']) {
            case 'flag':
                $display .= Html::tag('span', LanguageHelper::getFlag($lang->lang_code), ['class' => 'language-flag-icon']);
                break;
            case 'name':
                $display .= T::t($lang->name);
                break;
            case 'code':
                $display .= strtoupper($lang->lang_code);
                break;
        }
        if ($part['spaceAfter']) {
            $display .= ' ';
        }
    }
    return $display;
};

// Get current language details
$currentLanguage = null;
foreach ($languages as $lang) {
    if ($lang->lang_code === $currentLang) {
        $currentLanguage = $lang;
        break;
    }
}

// Build current language display text using layout parts
$currentDisplay = $currentLanguage ? $buildDisplay($currentLanguage) : strtoupper($currentLang);

// Determine if this is header location for nav-link styling
$isHeader = $location === 'header';

?>
<?php if ($isHeader): ?>
    <?php // Header style: Clean nav-link dropdown without extra wrapper ?>
    <?php
    // Note: data-bs-toggle removed - unified DropdownManager handles all header dropdowns
    echo Html::a(
        $currentDisplay,
        '#',
        [
            'class' => 'nav-link dropdown-toggle d-flex align-items-center',
            'id' => $widgetId . '-button',
            'role' => 'button',
            'aria-expanded' => 'false',
        ]
    );
    ?>
    <?php echo Html::beginTag('ul', [
        'class' => 'dropdown-menu dropdown-menu-end language-dropdown-menu',
        'aria-labelledby' => $widgetId . '-button',
    ]); ?>
        <?php foreach ($languages as $lang): ?>
            <?php
            $isActive = $lang->lang_code === $currentLang;
            $url = LanguageHelper::getLanguageUrl($lang->lang_code);
            $display = $buildDisplay($lang);
            ?>
            <?php echo Html::beginTag('li'); ?>
                <?php
                echo Html::a(
                    $display . ($isActive ? Html::tag('span', T::t('Current'), ['class' => 'badge bg-primary ms-auto']) : ''),
                    $url,
                    [
                        'class' => 'dropdown-item language-dropdown-item d-flex align-items-center' . ($isActive ? ' active' : ''),
                        'data-lang' => $lang->lang_code,
                    ]
                );
                ?>
            <?php echo Html::endTag('li'); ?>
        <?php endforeach; ?>
    <?php echo Html::endTag('ul'); ?>
<?php else: ?>
    <?php // Other locations: button dropdown with wrapper ?>
    <?php echo Html::beginTag('div', ['id' => $widgetId, 'class' => $classes]); ?>
        <?php echo Html::beginTag('div', ['class' => 'dropdown']); ?>
            <?php
            echo Html::button(
                $currentDisplay,
                [
                    'class' => 'btn btn-sm dropdown-toggle language-dropdown-button',
                    'type' => 'button',
                    'id' => $widgetId . '-button',
                    'data-bs-toggle' => 'dropdown',
                    'aria-expanded' => 'false',
                ]
            );
            ?>
            <?php echo Html::beginTag('ul', [
                'class' => 'dropdown-menu dropdown-menu-end language-dropdown-menu',
                'aria-labelledby' => $widgetId . '-button',
            ]); ?>
                <?php foreach ($languages as $lang): ?>
                    <?php
                    $isActive = $lang->lang_code === $currentLang;
                    $url = LanguageHelper::getLanguageUrl($lang->lang_code);
                    $display = $buildDisplay($lang);
                    ?>
                    <?php echo Html::beginTag('li'); ?>
                        <?php
                        $linkContent = $display;
                        if ($isActive) {
                            $linkContent .= Html::tag('span', T::t('Current'), ['class' => 'badge bg-primary ms-2']);
                        }
                        echo Html::a(
                            $linkContent,
                            $url,
                            [
                                'class' => 'dropdown-item language-dropdown-item' . ($isActive ? ' active' : ''),
                                'data-lang' => $lang->lang_code,
                            ]
                        );
                        ?>
                    <?php echo Html::endTag('li'); ?>
                <?php endforeach; ?>
            <?php echo Html::endTag('ul'); ?>
        <?php echo Html::endTag('div'); ?>
    <?php echo Html::endTag('div'); ?>
<?php endif; ?>
