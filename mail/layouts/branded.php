<?php
/**
 * Branded HTML Email Layout
 *
 * Master layout for all HTML emails with consistent branding.
 * Uses colors from web/css/variables.css via CssVariablesHelper.
 *
 * Available variables:
 *   - $content: The email body content from the template
 *   - $this->title: Email title (optional)
 *   - $trackingPixel: Tracking pixel HTML (injected by EmailTrackingHelper)
 *
 * IMPORTANT: All styles are inline for email client compatibility.
 * Gmail, Outlook, and other clients strip <style> tags.
 */

use yii\helpers\Html;
use app\helpers\ConfigHelper;
use app\helpers\CssVariablesHelper;

/** @var \yii\web\View $this view component instance */
/** @var \yii\mail\MessageInterface $message the message being composed */
/** @var string $content main view render result */
/** @var string|null $trackingPixel tracking pixel HTML (optional) */

// Get colors from CSS variables (synced with web/css/variables.css)
$colors = CssVariablesHelper::getEmailColors();

// Get branding configuration (can override CSS variables)
$brandConfig = Yii::$app->params['email']['branding'] ?? [];
$primaryColor = $brandConfig['primaryColor'] ?? $colors['primary'];
$primaryDark = CssVariablesHelper::adjustBrightness($primaryColor, -15);
$secondaryColor = $brandConfig['secondaryColor'] ?? $colors['secondary'];
$textColor = $brandConfig['textColor'] ?? $colors['text'];
$backgroundColor = $brandConfig['backgroundColor'] ?? $colors['background'];
$contentBackground = $brandConfig['contentBackground'] ?? $colors['white'];
$borderColor = $colors['border'];
$textMuted = $colors['textSecondary'];
$fontFamily = CssVariablesHelper::getEmailFontFamily();
$logoUrl = $brandConfig['logoUrl'] ?? null;
$logoWidth = $brandConfig['logoWidth'] ?? 150;
$logoHeight = $brandConfig['logoHeight'] ?? 50;
$footerText = $brandConfig['footerText'] ?? null;

// Site info
$siteName = ConfigHelper::getSiteName() ?? Yii::$app->name;
$siteUrl = Yii::$app->urlManager->createAbsoluteUrl(['/']);

// Tracking pixel (will be set by EmailTrackingHelper if tracking enabled)
$trackingPixel = $trackingPixel ?? '';
?>
<?php $this->beginPage() ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?php echo Yii::$app->charset; ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="x-apple-disable-message-reformatting" />
    <meta name="color-scheme" content="light" />
    <meta name="supported-color-schemes" content="light" />
    <title><?php echo Html::encode($this->title ?? $siteName); ?></title>
    <!--[if mso]>
    <style type="text/css">
        body, table, td {font-family: Arial, Helvetica, sans-serif !important;}
    </style>
    <![endif]-->
    <?php $this->head() ?>
</head>
<body style="margin: 0; padding: 0; background-color: <?php echo $backgroundColor; ?>; font-family: <?php echo $fontFamily; ?>; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%;">
    <?php $this->beginBody() ?>

    <!-- Wrapper table -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: <?php echo $backgroundColor; ?>; margin: 0; padding: 0;">
        <tr>
            <td align="center" style="padding: 40px 20px;">

                <!-- Container -->
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px; width: 100%;">

                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 30px 0; border-bottom: 3px solid <?php echo $primaryColor; ?>;">
                            <a href="<?php echo Html::encode($siteUrl); ?>" style="text-decoration: none;">
                                <?php if ($logoUrl): ?>
                                    <?php echo Html::img($logoUrl, [
                                        'alt' => $siteName,
                                        'style' => "max-width: {$logoWidth}px; max-height: {$logoHeight}px; height: auto; border: 0; outline: none;",
                                        'width' => $logoWidth,
                                    ]); ?>
                                <?php else: ?>
                                    <span style="font-size: 28px; font-weight: 700; color: <?php echo $primaryColor; ?>; letter-spacing: -0.5px; text-decoration: none;">
                                        <?php echo Html::encode($siteName); ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </td>
                    </tr>

                    <!-- Content -->
                    <tr>
                        <td style="background-color: <?php echo $contentBackground; ?>; padding: 40px 30px; border-radius: 0 0 8px 8px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="font-family: <?php echo $fontFamily; ?>; font-size: 16px; line-height: 1.6; color: <?php echo $textColor; ?>;">
                                        <?php echo $content; ?>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 30px 20px; text-align: center;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="font-family: <?php echo $fontFamily; ?>; font-size: 13px; line-height: 1.5; color: <?php echo $textMuted; ?>; text-align: center;">
                                        <?php if ($footerText): ?>
                                            <p style="margin: 0 0 10px 0;"><?php echo Html::encode($footerText); ?></p>
                                        <?php endif; ?>
                                        <p style="margin: 0 0 10px 0;">
                                            &copy; <?php echo date('Y'); ?> <?php echo Html::encode($siteName); ?>. All rights reserved.
                                        </p>
                                        <p style="margin: 0; color: <?php echo $textMuted; ?>;">
                                            <a href="<?php echo Html::encode($siteUrl); ?>" style="color: <?php echo $textMuted; ?>; text-decoration: underline;">Visit our website</a>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
                <!-- End Container -->

            </td>
        </tr>
    </table>
    <!-- End Wrapper -->

    <!-- Tracking Pixel (invisible) -->
    <?php echo $trackingPixel; ?>

    <?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
