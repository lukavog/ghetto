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
                $display .= LanguageHelper::getFlag($lang->lang_code);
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

?>
<?php echo Html::beginTag('div', ['id' => $widgetId, 'class' => $classes]); ?>
    <?php echo Html::beginTag('div', ['class' => 'language-text-links']); ?>
        <?php
        $languageLinks = [];
        foreach ($languages as $lang) {
            $isActive = $lang->lang_code === $currentLang;
            $url = LanguageHelper::getLanguageUrl($lang->lang_code);
            $title = T::t($lang->name);
            $display = $buildDisplay($lang);

            $linkClass = 'language-text-link' . ($isActive ? ' active' : '');

            $languageLinks[] = Html::a(
                $display,
                $url,
                [
                    'class' => $linkClass,
                    'data-lang' => $lang->lang_code,
                    'title' => $title,
                ]
            );
        }

        echo implode(' ' . Html::tag('span', '|', ['class' => 'language-separator']) . ' ', $languageLinks);
        ?>
    <?php echo Html::endTag('div'); ?>
<?php echo Html::endTag('div'); ?>
