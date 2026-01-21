<?php

namespace app\helpers;

use Yii;

/**
 * FlashHelper
 *
 * Consistent, user-friendly flash messages/alerts across the application.
 * Supports both Bootstrap 5 alerts (default) and Toastr toasts.
 *
 * Usage:
 *   // Simple messages (recommended)
 *   FlashHelper::success('Profile updated successfully!');
 *   FlashHelper::error('Something went wrong.');
 *   FlashHelper::warning('Your session will expire soon.');
 *   FlashHelper::info('New feature available!');
 *
 *   // With options
 *   FlashHelper::success('Saved!', [
 *       'title' => 'Success',
 *       'autoDismiss' => true,
 *       'dismissDelay' => 3000,
 *   ]);
 *
 *   // Multiple messages of same type
 *   FlashHelper::addSuccess('First message');
 *   FlashHelper::addSuccess('Second message');
 *
 * Configuration (params.php):
 *   'flashMessages' => [
 *       'library' => 'bootstrap',    // 'bootstrap' or 'toastr'
 *       'position' => 'bottom-right',
 *       'autoDismiss' => false,
 *       'dismissDelay' => 5000,
 *   ]
 */
class FlashHelper
{
    /**
     * Default icon mapping for message types (Font Awesome)
     */
    const DEFAULT_ICONS = [
        'success' => 'fas fa-check-circle',
        'error' => 'fas fa-times-circle',
        'danger' => 'fas fa-times-circle',
        'warning' => 'fas fa-exclamation-triangle',
        'info' => 'fas fa-info-circle',
    ];

    /**
     * Toastr position classes mapping
     */
    const TOASTR_POSITIONS = [
        'top-right' => 'toast-top-right',
        'top-left' => 'toast-top-left',
        'top-center' => 'toast-top-center',
        'bottom-right' => 'toast-bottom-right',
        'bottom-left' => 'toast-bottom-left',
        'bottom-center' => 'toast-bottom-center',
    ];

    /**
     * Check if flash messages feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['flashMessages'] ?? true;
        $configEnabled = Yii::$app->params['flashMessages']['enabled'] ?? true;

        return $featuresEnabled && $configEnabled;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['flashMessages'] ?? [];

        if ($key === null) {
            return $config;
        }

        return $config[$key] ?? $default;
    }

    /**
     * Get the library type ('bootstrap' or 'toastr')
     *
     * @return string
     */
    public static function getLibrary()
    {
        return self::getConfig('library', 'bootstrap');
    }

    /**
     * Check if using Toastr library
     *
     * @return bool
     */
    public static function isToastr()
    {
        return self::getLibrary() === 'toastr';
    }

    /**
     * Check if using Bootstrap alerts
     *
     * @return bool
     */
    public static function isBootstrap()
    {
        return self::getLibrary() === 'bootstrap';
    }

    /**
     * Set a success flash message
     *
     * @param string $message The message text
     * @param array $options Additional options (title, autoDismiss, etc.)
     */
    public static function success($message, $options = [])
    {
        self::setFlash('success', $message, $options);
    }

    /**
     * Set an error flash message
     *
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function error($message, $options = [])
    {
        self::setFlash('error', $message, $options);
    }

    /**
     * Set a warning flash message
     *
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function warning($message, $options = [])
    {
        self::setFlash('warning', $message, $options);
    }

    /**
     * Set an info flash message
     *
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function info($message, $options = [])
    {
        self::setFlash('info', $message, $options);
    }

    /**
     * Add a success flash message (allows multiple)
     *
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function addSuccess($message, $options = [])
    {
        self::addFlash('success', $message, $options);
    }

    /**
     * Add an error flash message (allows multiple)
     *
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function addError($message, $options = [])
    {
        self::addFlash('error', $message, $options);
    }

    /**
     * Add a warning flash message (allows multiple)
     *
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function addWarning($message, $options = [])
    {
        self::addFlash('warning', $message, $options);
    }

    /**
     * Add an info flash message (allows multiple)
     *
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function addInfo($message, $options = [])
    {
        self::addFlash('info', $message, $options);
    }

    /**
     * Set a flash message with type (replaces existing)
     *
     * @param string $type Message type (success, error, warning, info)
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function setFlash($type, $message, $options = [])
    {
        $flashData = self::buildFlashData($type, $message, $options);
        Yii::$app->session->setFlash($type, $flashData);
    }

    /**
     * Add a flash message (allows multiple messages of same type)
     *
     * @param string $type Message type
     * @param string $message The message text
     * @param array $options Additional options
     */
    public static function addFlash($type, $message, $options = [])
    {
        $flashData = self::buildFlashData($type, $message, $options);
        Yii::$app->session->addFlash($type, $flashData);
    }

    /**
     * Build flash data array
     *
     * @param string $type Message type
     * @param string $message The message text
     * @param array $options Additional options
     * @return array|string Flash data
     */
    protected static function buildFlashData($type, $message, $options = [])
    {
        // Translate the message
        $translatedMessage = T::t($message);

        // For simple messages without options, just return the string
        // This maintains backward compatibility
        if (empty($options)) {
            return $translatedMessage;
        }

        // Build flash data with options
        return [
            'message' => $translatedMessage,
            'icon' => $options['icon'] ?? self::getIcon($type),
            'title' => isset($options['title']) ? T::t($options['title']) : null,
            'autoDismiss' => $options['autoDismiss'] ?? self::getConfig('autoDismiss', false),
            'dismissDelay' => $options['dismissDelay'] ?? self::getConfig('dismissDelay', 5000),
        ];
    }

    /**
     * Get icon class for message type
     *
     * @param string $type
     * @return string
     */
    public static function getIcon($type)
    {
        $customIcons = self::getConfig('icons', []);
        return $customIcons[$type] ?? self::DEFAULT_ICONS[$type] ?? self::DEFAULT_ICONS['info'];
    }

    /**
     * Get Bootstrap alert class for message type
     *
     * @param string $type
     * @return string
     */
    public static function getAlertClass($type)
    {
        $map = [
            'error' => 'alert-danger',
            'danger' => 'alert-danger',
            'success' => 'alert-success',
            'warning' => 'alert-warning',
            'info' => 'alert-info',
        ];

        return $map[$type] ?? 'alert-info';
    }

    /**
     * Get Toastr method name for message type
     *
     * @param string $type
     * @return string
     */
    public static function getToastrMethod($type)
    {
        $map = [
            'error' => 'error',
            'danger' => 'error',
            'success' => 'success',
            'warning' => 'warning',
            'info' => 'info',
        ];

        return $map[$type] ?? 'info';
    }

    /**
     * Get Toastr options
     *
     * @return array
     */
    public static function getToastrOptions()
    {
        $autoDismiss = self::getConfig('autoDismiss', false);
        $dismissDelay = self::getConfig('dismissDelay', 5000);

        return [
            'closeButton' => true,
            'progressBar' => self::getConfig('showProgressBar', true),
            'positionClass' => self::getToastrPosition(),
            'timeOut' => $autoDismiss ? $dismissDelay : 0,
            'extendedTimeOut' => $autoDismiss ? 1000 : 0,
            'showDuration' => 300,
            'hideDuration' => 300,
            'showEasing' => 'swing',
            'hideEasing' => 'linear',
            'showMethod' => 'fadeIn',
            'hideMethod' => 'fadeOut',
        ];
    }

    /**
     * Get Toastr position class
     *
     * @return string
     */
    public static function getToastrPosition()
    {
        $position = self::getConfig('position', 'bottom-right');
        return self::TOASTR_POSITIONS[$position] ?? 'toast-bottom-right';
    }

    /**
     * Check if there are any flash messages
     *
     * @return bool
     */
    public static function hasFlashes()
    {
        $session = Yii::$app->session;
        $types = ['success', 'error', 'danger', 'warning', 'info'];

        foreach ($types as $type) {
            if ($session->hasFlash($type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get all flash types
     *
     * @return array
     */
    public static function getFlashTypes()
    {
        return ['success', 'error', 'danger', 'warning', 'info'];
    }

    /**
     * Check if icons should be shown
     *
     * @return bool
     */
    public static function showIcons()
    {
        return self::getConfig('showIcons', true);
    }

    /**
     * Check if auto-dismiss is enabled globally
     *
     * @return bool
     */
    public static function isAutoDismissEnabled()
    {
        return self::getConfig('autoDismiss', false);
    }

    /**
     * Get dismiss delay in milliseconds
     *
     * @return int
     */
    public static function getDismissDelay()
    {
        return self::getConfig('dismissDelay', 5000);
    }
}
