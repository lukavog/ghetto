<?php

namespace app\widgets;

use Yii;
use yii\helpers\Html;
use yii\helpers\Json;
use app\helpers\FlashHelper;
use app\assets\ToastrAsset;

/**
 * Alert widget renders flash messages.
 *
 * Supports two display modes based on configuration:
 * - Bootstrap 5 alerts (default) - inline dismissible alerts
 * - Toastr toast notifications - floating toasts in corner
 *
 * Usage:
 * ```php
 * // In layout (typically after header, inside main container)
 * echo Alert::widget();
 *
 * // With custom alert type mapping
 * echo Alert::widget([
 *     'alertTypes' => [
 *         'error' => 'alert-danger',
 *         'success' => 'alert-success',
 *         'info' => 'alert-info',
 *         'warning' => 'alert-warning',
 *         'custom' => 'alert-primary',  // Custom type
 *     ],
 * ]);
 *
 * // Disable icons in alerts
 * echo Alert::widget([
 *     'showIcons' => false,
 * ]);
 *
 * // Custom close button
 * echo Alert::widget([
 *     'closeButton' => [
 *         'class' => 'btn-close custom-close',
 *         'aria-label' => 'Dismiss',
 *     ],
 * ]);
 * ```
 *
 * Setting Flash Messages in Controllers:
 * ```php
 * // Using FlashHelper (recommended)
 * FlashHelper::success('Profile updated successfully!');
 * FlashHelper::error('Failed to save changes.');
 * FlashHelper::warning('Your session will expire soon.');
 * FlashHelper::info('New features are available.');
 *
 * // With custom icon
 * FlashHelper::success('Order placed!', 'fas fa-shopping-cart');
 *
 * // Traditional Yii way (still works)
 * Yii::$app->session->setFlash('success', 'Message');
 *
 * // Multiple messages of same type
 * Yii::$app->session->addFlash('error', 'First error');
 * Yii::$app->session->addFlash('error', 'Second error');
 *
 * // With title (for Toastr mode)
 * Yii::$app->session->setFlash('success', [
 *     'message' => 'Profile updated!',
 *     'title' => 'Success',
 * ]);
 *
 * // With auto-dismiss override
 * Yii::$app->session->setFlash('info', [
 *     'message' => 'This will auto-dismiss in 3 seconds',
 *     'autoDismiss' => true,
 *     'dismissDelay' => 3000,
 * ]);
 * ```
 *
 * Bootstrap 5 Mode (default):
 * - Renders inline dismissible alerts
 * - Supports icons via FlashHelper
 * - Auto-dismiss with configurable delay
 * - Keyboard accessible close button
 *
 * Toastr Mode:
 * - Renders floating toast notifications
 * - Configurable position (top-right, bottom-left, etc.)
 * - Stacking multiple notifications
 * - Progress bar for auto-dismiss
 *
 * Configuration via params.php 'flashMessages' section:
 * ```php
 * 'flashMessages' => [
 *     'enabled' => true,
 *     'library' => 'bootstrap',     // 'bootstrap' or 'toastr'
 *     'showIcons' => true,          // Show icons in alerts
 *     'autoDismiss' => true,        // Auto-dismiss alerts
 *     'dismissDelay' => 5000,       // Auto-dismiss delay (ms)
 *
 *     // Toastr-specific options
 *     'toastr' => [
 *         'positionClass' => 'toast-top-right',
 *         'showDuration' => 300,
 *         'hideDuration' => 1000,
 *         'timeOut' => 5000,
 *         'progressBar' => true,
 *         'closeButton' => true,
 *     ],
 * ],
 * ```
 *
 * Alert Types:
 * - 'success' - Green, for successful actions
 * - 'error'/'danger' - Red, for errors and failures
 * - 'warning' - Yellow, for warnings and cautions
 * - 'info' - Blue, for informational messages
 *
 * @see \app\helpers\FlashHelper
 * @author Kartik Visweswaran <kartikv2@gmail.com>
 * @author Alexander Makarov <sam@rmcreative.ru>
 * @author Enhanced for dual-library support
 */
class Alert extends \yii\bootstrap5\Widget
{
    /**
     * @var array the alert types configuration for the flash messages.
     * This array is setup as $key => $value, where:
     * - key: the name of the session flash variable
     * - value: the bootstrap alert type (i.e. danger, success, info, warning)
     */
    public $alertTypes = [
        'error'   => 'alert-danger',
        'danger'  => 'alert-danger',
        'success' => 'alert-success',
        'info'    => 'alert-info',
        'warning' => 'alert-warning'
    ];

    /**
     * @var array the options for rendering the close button tag.
     * Array will be passed to [[\yii\bootstrap5\Alert::closeButton]].
     */
    public $closeButton = [];

    /**
     * @var bool whether to show icons in alerts (can be overridden by config)
     */
    public $showIcons = true;

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        // Check feature configuration
        if (FlashHelper::isEnabled() && FlashHelper::isToastr()) {
            return $this->renderToastrAlerts();
        }

        return $this->renderBootstrapAlerts();
    }

    /**
     * Render Bootstrap 5 alerts (default)
     *
     * @return string
     */
    protected function renderBootstrapAlerts()
    {
        $session = Yii::$app->session;
        $appendClass = isset($this->options['class']) ? ' ' . $this->options['class'] : '';
        $showIcons = FlashHelper::isEnabled() ? FlashHelper::showIcons() : $this->showIcons;
        $autoDismiss = FlashHelper::isEnabled() ? FlashHelper::isAutoDismissEnabled() : false;
        $dismissDelay = FlashHelper::isEnabled() ? FlashHelper::getDismissDelay() : 5000;

        $output = '';
        $autoDismissAlerts = [];

        foreach (array_keys($this->alertTypes) as $type) {
            $flash = $session->getFlash($type);

            foreach ((array) $flash as $i => $message) {
                // Handle both simple string and array flash data
                $messageText = is_array($message) ? ($message['message'] ?? '') : $message;
                $icon = is_array($message) ? ($message['icon'] ?? FlashHelper::getIcon($type)) : FlashHelper::getIcon($type);
                $shouldAutoDismiss = is_array($message) ? ($message['autoDismiss'] ?? $autoDismiss) : $autoDismiss;
                $delay = is_array($message) ? ($message['dismissDelay'] ?? $dismissDelay) : $dismissDelay;

                // Build message body with optional icon
                $body = '';
                if ($showIcons && $icon) {
                    $body .= Html::tag('i', '', ['class' => $icon . ' me-2']);
                }
                $body .= $messageText;

                $alertId = $this->getId() . '-' . $type . '-' . $i;

                $output .= \yii\bootstrap5\Alert::widget([
                    'body' => $body,
                    'closeButton' => $this->closeButton,
                    'options' => array_merge($this->options, [
                        'id' => $alertId,
                        'class' => $this->alertTypes[$type] . $appendClass,
                    ]),
                ]);

                // Track alerts that need auto-dismiss
                if ($shouldAutoDismiss) {
                    $autoDismissAlerts[] = [
                        'id' => $alertId,
                        'delay' => $delay,
                    ];
                }
            }

            $session->removeFlash($type);
        }

        // Add auto-dismiss JavaScript if any alerts need it
        if (!empty($autoDismissAlerts)) {
            $js = '';
            foreach ($autoDismissAlerts as $alert) {
                $js .= "setTimeout(function() {
                    var alertEl = document.getElementById('{$alert['id']}');
                    if (alertEl) {
                        var bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
                        bsAlert.close();
                    }
                }, {$alert['delay']});\n";
            }
            $this->getView()->registerJs($js, \yii\web\View::POS_READY, 'flash-auto-dismiss');
        }

        return $output;
    }

    /**
     * Render Toastr toast notifications
     *
     * @return string
     */
    protected function renderToastrAlerts()
    {
        $session = Yii::$app->session;

        // Register Toastr assets
        ToastrAsset::register($this->getView());

        // Build Toastr options
        $toastrOptions = FlashHelper::getToastrOptions();
        $optionsJson = Json::encode($toastrOptions);

        $js = "toastr.options = {$optionsJson};\n";

        foreach (array_keys($this->alertTypes) as $type) {
            $flash = $session->getFlash($type);

            foreach ((array) $flash as $message) {
                // Handle both simple string and array flash data
                $messageText = is_array($message) ? ($message['message'] ?? '') : $message;
                $title = is_array($message) ? ($message['title'] ?? '') : '';

                $method = FlashHelper::getToastrMethod($type);
                $messageJs = Json::encode($messageText);
                $titleJs = Json::encode($title);

                if (!empty($title)) {
                    $js .= "toastr.{$method}({$messageJs}, {$titleJs});\n";
                } else {
                    $js .= "toastr.{$method}({$messageJs});\n";
                }
            }

            $session->removeFlash($type);
        }

        // Register the JavaScript
        $this->getView()->registerJs($js, \yii\web\View::POS_READY, 'toastr-alerts');

        // Return empty string since toasts are rendered via JS
        return '';
    }
}
