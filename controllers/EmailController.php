<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\helpers\EmailTrackingHelper;

/**
 * Email Controller
 *
 * Handles email-related public endpoints including tracking pixel.
 *
 * Actions:
 *   - track: Returns 1x1 transparent GIF and records email open
 */
class EmailController extends Controller
{
    /**
     * Disable CSRF validation for tracking endpoint
     * (pixel is loaded as img src, not a form submission)
     */
    public $enableCsrfValidation = false;

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            // No access control - tracking must work for everyone
        ];
    }

    /**
     * Track email open via invisible pixel
     *
     * This endpoint is called when an email client loads the tracking pixel image.
     * It records the open event and returns a 1x1 transparent GIF.
     *
     * @param string $id Tracking ID (UUID)
     * @return string Binary GIF image data
     */
    public function actionTrack($id)
    {
        // Record the open event
        if (!empty($id)) {
            EmailTrackingHelper::recordOpen(
                $id,
                Yii::$app->request->userIP,
                Yii::$app->request->userAgent
            );
        }

        // Return 1x1 transparent GIF
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;

        // Set headers for image
        $response->headers->set('Content-Type', 'image/gif');
        $response->headers->set('Content-Length', 43);

        // Prevent caching so each open is tracked
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');

        // Return the smallest valid 1x1 transparent GIF
        return EmailTrackingHelper::getTrackingPixelImage();
    }
}
