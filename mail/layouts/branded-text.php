<?php
/**
 * Branded Plain Text Email Layout
 *
 * Plain text version of the branded email layout.
 * Used as fallback for email clients that don't support HTML.
 *
 * Available variables:
 *   - $content: The email body content from the template
 */

use yii\helpers\Html;
use app\helpers\ConfigHelper;

/** @var \yii\web\View $this view component instance */
/** @var \yii\mail\MessageInterface $message the message being composed */
/** @var string $content main view render result */

// Site info
$siteName = ConfigHelper::getSiteName() ?? Yii::$app->name;
$siteUrl = Yii::$app->urlManager->createAbsoluteUrl(['/']);

// Get footer text
$footerText = Yii::$app->params['email']['branding']['footerText'] ?? null;
?>
<?php $this->beginPage() ?>
<?php $this->head() ?>
<?php $this->beginBody() ?>
============================================================
<?php echo $siteName; ?>

============================================================

<?php echo $content; ?>


------------------------------------------------------------
<?php if ($footerText): ?>
<?php echo $footerText; ?>

<?php endif; ?>
(c) <?php echo date('Y'); ?> <?php echo $siteName; ?>. All rights reserved.
<?php echo $siteUrl; ?>

<?php $this->endBody() ?>
<?php $this->endPage() ?>
