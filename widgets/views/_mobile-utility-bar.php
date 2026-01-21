<?php

/**
 * Mobile Utility Bar
 *
 * Bottom bar with language, theme, and notifications
 * Language selector expands inline to show all available languages
 *
 * @var yii\web\View $this
 * @var array $utilities Utility items from right zone
 * @var bool $isGuest Whether user is guest
 */

use app\helpers\LanguageHelper;
use app\helpers\NotificationHelper;
use app\helpers\T;
use yii\bootstrap5\Html;

// Get current language info
$currentLang = Yii::$app->language;
$shortLang = substr($currentLang, 0, 2);

// Language flags mapping
$flags = [
    'en' => '🇬🇧',
    'de' => '🇩🇪',
    'fr' => '🇫🇷',
    'es' => '🇪🇸',
    'it' => '🇮🇹',
    'hr' => '🇭🇷',
    'sl' => '🇸🇮',
];
$currentFlag = $flags[$shortLang] ?? '🌐';

// Get all available languages
$languages = LanguageHelper::getLanguages();

// Get notification count for authenticated users
$unreadCount = 0;
if (!$isGuest) {
    $unreadCount = NotificationHelper::getUnreadCount(Yii::$app->user->id);
}

?>

<?php echo Html::beginTag('div', ['class' => 'mobile-utility-wrapper']); ?>

    <?php // Language Selector (expandable) ?>
    <?php if (isset($utilities['language']) && count($languages) > 1): ?>
        <?php echo Html::beginTag('div', ['class' => 'mobile-language-selector', 'id' => 'mobileLanguageSelector']); ?>

            <?php // Toggle button ?>
            <?php echo Html::beginTag('button', [
                'class' => 'mobile-utility-item mobile-language-toggle',
                'data-utility' => 'language',
                'id' => 'mobileUtilityLanguage',
                'type' => 'button',
                'aria-label' => T::t('Change language'),
                'aria-expanded' => 'false',
            ]); ?>
                <?php echo Html::tag('span', $currentFlag, ['class' => 'mobile-utility-icon']); ?>
                <?php echo Html::tag('span', strtoupper($shortLang), ['class' => 'mobile-utility-label']); ?>
                <?php echo Html::tag('i', '', ['class' => 'fas fa-chevron-up mobile-language-chevron']); ?>
            <?php echo Html::endTag('button'); ?>

            <?php // Expandable language list ?>
            <?php echo Html::beginTag('div', ['class' => 'mobile-language-list', 'id' => 'mobileLanguageList']); ?>
                <?php foreach ($languages as $language): ?>
                    <?php
                    $langCode = substr($language->lang_code, 0, 2);
                    $langFlag = $flags[$langCode] ?? '🌐';
                    $isCurrent = ($langCode === $shortLang);
                    $langUrl = LanguageHelper::getLanguageUrl($language->lang_code);
                    ?>
                    <?php echo Html::a(
                        Html::tag('span', $langFlag, ['class' => 'mobile-lang-flag']) .
                        Html::tag('span', $language->name, ['class' => 'mobile-lang-name']) .
                        ($isCurrent ? Html::tag('i', '', ['class' => 'fas fa-check mobile-lang-check']) : ''),
                        $langUrl,
                        [
                            'class' => 'mobile-language-option' . ($isCurrent ? ' active' : ''),
                            'data-lang' => $langCode,
                            'hreflang' => $language->lang_code,
                        ]
                    ); ?>
                <?php endforeach; ?>
            <?php echo Html::endTag('div'); ?>

        <?php echo Html::endTag('div'); ?>
    <?php endif; ?>

    <?php // Main utility buttons ?>
    <?php echo Html::beginTag('div', ['class' => 'mobile-utility-bar']); ?>

        <?php // Theme ?>
        <?php if (isset($utilities['theme'])): ?>
            <?php echo Html::beginTag('button', [
                'class' => 'mobile-utility-item',
                'data-utility' => 'theme',
                'id' => 'mobileUtilityTheme',
                'type' => 'button',
                'aria-label' => T::t('Change theme'),
            ]); ?>
                <?php echo Html::tag('span', '', ['class' => 'mobile-utility-icon mobile-theme-icon']); ?>
                <?php echo Html::tag('span', T::t('Theme'), ['class' => 'mobile-utility-label']); ?>
            <?php echo Html::endTag('button'); ?>
        <?php endif; ?>

        <?php // Notifications (authenticated only) ?>
        <?php if (!$isGuest && isset($utilities['notification'])): ?>
            <?php echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-bell mobile-utility-icon']) .
                ($unreadCount > 0 ? Html::tag('span', $unreadCount > 99 ? '99+' : $unreadCount, ['class' => 'mobile-utility-badge']) : '') .
                Html::tag('span', T::t('Alerts'), ['class' => 'mobile-utility-label']),
                ['/notification/index'],
                [
                    'class' => 'mobile-utility-item',
                    'data-utility' => 'notifications',
                    'id' => 'mobileUtilityNotifications',
                    'aria-label' => T::t('View notifications'),
                ]
            ); ?>
        <?php endif; ?>

    <?php echo Html::endTag('div'); ?>

<?php echo Html::endTag('div'); ?>
