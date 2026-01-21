<?php

/**
 * Campaign Plain Text Email Template
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $campaign
 * @var array $recipient
 * @var string $content
 */

use app\helpers\ConfigHelper;

// Get site info
$siteName = ConfigHelper::getSiteName();

// Output plain text content
echo $content;

echo "\n\n";
echo "---\n";
echo $siteName . "\n";
echo "\n";
echo "You received this email because you are subscribed to our mailing list.\n";
echo "To unsubscribe, visit: {{unsubscribe_url}}\n";
