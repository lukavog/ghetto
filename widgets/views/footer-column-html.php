<?php

/** @var yii\web\View $this */
/** @var array $column */

use app\helpers\LanguageHelper;
use app\widgets\LanguageWidget;

$content = $column['content'] ?? '';

// Check if this column should contain the language widget
// (for backwards compatibility with current footer setup)
if (empty($content) && LanguageHelper::isEnabled() && LanguageHelper::getConfig('showInFooter', true)) {
    // Check if this is a footer column that should show language widget
    $customClass = $column['customClass'] ?? '';
    if (str_contains($customClass, 'text-md-end')) {
        echo LanguageWidget::widget(['location' => 'footer']);
        return;
    }
}

// Render HTML content
echo $content;
?>
