<?php

/**
 * Campaign HTML Email Template
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $campaign
 * @var array $recipient
 * @var string $content
 * @var string|null $trackingPixel
 */

use yii\helpers\Html;
use app\helpers\ConfigHelper;

// Get site info
$siteName = ConfigHelper::getSiteName();
$siteUrl = Yii::$app->request->hostInfo ?? '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php echo Html::encode($campaign->subject); ?></title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style type="text/css">
        /* Reset styles */
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; }

        /* Reset defaults */
        img { border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        table { border-collapse: collapse !important; }
        body { height: 100% !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }

        /* iOS BLUE LINKS */
        a[x-apple-data-detectors] {
            color: inherit !important;
            text-decoration: none !important;
            font-size: inherit !important;
            font-family: inherit !important;
            font-weight: inherit !important;
            line-height: inherit !important;
        }

        /* Gmail blue links */
        u + #body a {
            color: inherit;
            text-decoration: none;
            font-size: inherit;
            font-family: inherit;
            font-weight: inherit;
            line-height: inherit;
        }

        /* Samsung Mail */
        #MessageViewBody a {
            color: inherit;
            text-decoration: none;
            font-size: inherit;
            font-family: inherit;
            font-weight: inherit;
            line-height: inherit;
        }

        /* Responsive styles */
        @media only screen and (max-width: 620px) {
            .wrapper { width: 100% !important; max-width: 100% !important; }
            .content-block { padding: 20px !important; }
            .column { width: 100% !important; display: block !important; }
        }
    </style>
</head>
<body id="body" style="background-color: #f4f4f4; margin: 0 !important; padding: 0 !important;">

<!-- Preview text -->
<?php if (!empty($campaign->preview_text)): ?>
<div style="display: none; font-size: 1px; color: #f4f4f4; line-height: 1px; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden;">
    <?php echo Html::encode($campaign->preview_text); ?>
</div>
<?php endif; ?>

<!-- Email wrapper -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f4f4f4;">
    <tr>
        <td align="center" style="padding: 20px 10px;">

            <!-- Email container -->
            <table border="0" cellpadding="0" cellspacing="0" width="600" class="wrapper" style="background-color: #ffffff; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">

                <!-- Header -->
                <tr>
                    <td align="center" style="padding: 30px 40px 20px; border-bottom: 1px solid #eeeeee;">
                        <table border="0" cellpadding="0" cellspacing="0" width="100%">
                            <tr>
                                <td align="center">
                                    <a href="<?php echo Html::encode($siteUrl); ?>" target="_blank" style="color: #333333; font-size: 24px; font-family: Arial, sans-serif; font-weight: bold; text-decoration: none;">
                                        <?php echo Html::encode($campaign->from_name ?: $siteName); ?>
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Content -->
                <tr>
                    <td class="content-block" style="padding: 40px; font-family: Arial, sans-serif; font-size: 16px; line-height: 1.6; color: #333333;">
                        <?php echo $content; ?>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="padding: 20px 40px 30px; border-top: 1px solid #eeeeee; background-color: #f9f9f9;">
                        <table border="0" cellpadding="0" cellspacing="0" width="100%">
                            <tr>
                                <td align="center" style="font-family: Arial, sans-serif; font-size: 12px; color: #999999; line-height: 1.5;">
                                    <p style="margin: 0 0 10px;">
                                        <?php echo Html::encode($siteName); ?><br>
                                        <?php echo Html::encode($siteUrl); ?>
                                    </p>
                                    <p style="margin: 0;">
                                        You received this email because you are subscribed to our mailing list.<br>
                                        <a href="{{unsubscribe_url}}" style="color: #666666;">Unsubscribe</a>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

<!-- Tracking pixel -->
<?php if (!empty($trackingPixel)): ?>
<?php echo $trackingPixel; ?>
<?php endif; ?>

</body>
</html>
