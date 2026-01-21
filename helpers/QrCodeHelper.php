<?php

namespace app\helpers;

use Yii;
use yii\helpers\Url;
use yii\helpers\Html;
use yii\web\View;
use app\models\ContentEventRegistration;
use app\models\Booking;

/**
 * QrCodeHelper
 *
 * Helper class for generating QR codes using client-side JavaScript.
 * Uses qrcode.js library via CDN for reliable QR generation.
 *
 * Usage:
 *   QrCodeHelper::widget('https://example.com');
 *   QrCodeHelper::forEventCheckIn($registration);
 *   QrCodeHelper::forBookingCheckIn($booking);
 */
class QrCodeHelper
{
    /**
     * Default QR code size in pixels
     */
    const DEFAULT_SIZE = 200;

    /**
     * Whether JS has been registered
     */
    private static $jsRegistered = false;

    /**
     * Generate QR code widget (div + JS)
     *
     * @param string $data Content to encode in QR code
     * @param int $size Size in pixels (width = height)
     * @param array $options HTML options for container div
     * @param bool $showDownload Whether to show download button
     * @param string $downloadFilename Filename for download (without extension)
     * @return string HTML for QR code
     */
    public static function widget($data, $size = self::DEFAULT_SIZE, $options = [], $showDownload = false, $downloadFilename = 'qr-code')
    {
        self::registerJs();

        $id = 'qr-' . md5($data . microtime());

        $defaultOptions = [
            'id' => $id,
            'class' => 'qr-code-container',
            'style' => 'display: inline-block;',
        ];

        $options = array_merge($defaultOptions, $options);

        // Escape data for JavaScript
        $jsData = json_encode($data);
        $jsFilename = json_encode($downloadFilename);

        // Register the QR code generation for this specific element
        $js = "if(typeof QRCode !== 'undefined') { new QRCode(document.getElementById('{$id}'), {text: {$jsData}, width: {$size}, height: {$size}, colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M}); }";

        Yii::$app->view->registerJs($js, View::POS_READY);

        $html = Html::tag('div', '', $options);

        // Add download button if requested
        if ($showDownload) {
            self::registerDownloadJs();
            $html .= Html::tag('div',
                Html::button(
                    Html::tag('i', '', ['class' => 'fas fa-download me-1']) . Yii::t('app', 'Download'),
                    [
                        'class' => 'btn btn-sm btn-outline-secondary mt-2',
                        'onclick' => "downloadQrCode('{$id}', {$jsFilename})",
                    ]
                ),
                ['class' => 'text-center']
            );
        }

        return $html;
    }

    /**
     * Generate QR code for event registration check-in
     *
     * @param ContentEventRegistration $registration
     * @param int $size Size in pixels
     * @param array $options HTML options
     * @param bool $showDownload Whether to show download button
     * @return string HTML for QR code
     */
    public static function forEventCheckIn($registration, $size = self::DEFAULT_SIZE, $options = [], $showDownload = false)
    {
        $checkInUrl = self::getEventCheckInUrl($registration);
        $filename = 'checkin-' . $registration->check_in_token;
        return self::widget($checkInUrl, $size, $options, $showDownload, $filename);
    }

    /**
     * Generate QR code for booking check-in
     *
     * @param Booking $booking
     * @param int $size Size in pixels
     * @param array $options HTML options
     * @param bool $showDownload Whether to show download button
     * @return string HTML for QR code
     */
    public static function forBookingCheckIn($booking, $size = self::DEFAULT_SIZE, $options = [], $showDownload = false)
    {
        $checkInUrl = self::getBookingCheckInUrl($booking);
        $filename = 'booking-' . $booking->check_in_token;
        return self::widget($checkInUrl, $size, $options, $showDownload, $filename);
    }

    /**
     * Get check-in URL for event registration (the URL encoded in QR)
     *
     * @param ContentEventRegistration $registration
     * @param bool $absolute Whether to return absolute URL
     * @return string
     */
    public static function getEventCheckInUrl($registration, $absolute = true)
    {
        return Url::to(['/event/check-in', 'token' => $registration->check_in_token], $absolute);
    }

    /**
     * Get check-in URL for booking (the URL encoded in QR)
     *
     * @param Booking $booking
     * @param bool $absolute Whether to return absolute URL
     * @return string
     */
    public static function getBookingCheckInUrl($booking, $absolute = true)
    {
        return Url::to(['/booking/check-in', 'token' => $booking->check_in_token], $absolute);
    }

    /**
     * Register the QR code JavaScript library
     */
    protected static function registerJs()
    {
        if (self::$jsRegistered) {
            return;
        }

        // Use CDN for qrcode.js library
        Yii::$app->view->registerJsFile(
            'https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js',
            ['position' => View::POS_HEAD]
        );

        self::$jsRegistered = true;
    }

    /**
     * Whether download JS has been registered
     */
    private static $downloadJsRegistered = false;

    /**
     * Register the download JavaScript function
     */
    protected static function registerDownloadJs()
    {
        if (self::$downloadJsRegistered) {
            return;
        }

        $js = <<<JS
function downloadQrCode(containerId, filename) {
    var container = document.getElementById(containerId);
    if (!container) return;

    // Try to find canvas first (qrcodejs creates canvas)
    var canvas = container.querySelector('canvas');
    if (canvas) {
        var link = document.createElement('a');
        link.download = filename + '.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
        return;
    }

    // Fallback: try to find img element
    var img = container.querySelector('img');
    if (img) {
        var link = document.createElement('a');
        link.download = filename + '.png';
        link.href = img.src;
        link.click();
    }
}
JS;

        Yii::$app->view->registerJs($js, View::POS_HEAD);
        self::$downloadJsRegistered = true;
    }
}
