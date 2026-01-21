<?php

/** @var yii\web\View $this */
/** @var array $column */

use app\helpers\LanguageHelper;
use app\widgets\LanguageWidget;

// Check if language switcher is enabled
if (!LanguageHelper::isEnabled()) {
    return;
}

// Check if language switcher should show in footer
if (!LanguageHelper::getConfig('showInFooter', true)) {
    return;
}

// Render language widget for footer
echo LanguageWidget::widget([
    'location' => 'footer',
]);
?>
