<?php

/** @var yii\web\View $this */
/** @var array $column */

use app\helpers\SubscriberHelper;
use app\widgets\NewsletterWidget;

// Check if newsletter is enabled
if (!SubscriberHelper::isEnabled()) {
    return;
}

// Check if newsletter is enabled for footer
$newsletterConfig = $column['config'] ?? [];
if (isset($newsletterConfig['enabled']) && !$newsletterConfig['enabled']) {
    return;
}

// Render newsletter widget
echo NewsletterWidget::widget([
    'type' => 'footer',
]);
?>
