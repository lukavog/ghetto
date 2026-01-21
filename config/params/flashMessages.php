<?php
/**
 * Flash Messages Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Configures the flash message/alert system.
 * Supports both Bootstrap 5 alerts (default) and Toastr toasts.
 *
 * INTEGRATION POINTS:
 *   - Helper: FlashHelper (helpers/FlashHelper.php)
 *   - Widget: Alert (widgets/Alert.php)
 *   - Asset: ToastrAsset (assets/ToastrAsset.php) - only when library='toastr'
 *   - Layout: views/layouts/main.php (Alert::widget())
 *
 * USAGE IN CONTROLLERS:
 *   // Simple (recommended)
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
 *   // Traditional Yii way (still works, backward compatible)
 *   Yii::$app->session->setFlash('success', 'Message');
 *
 * LIBRARY OPTIONS:
 *   'bootstrap' - Bootstrap 5 dismissible alerts (default)
 *     - Rendered inline in content area
 *     - Requires user to click X to dismiss (unless autoDismiss=true)
 *     - Better for important messages that require acknowledgment
 *
 *   'toastr' - Toast notifications (CDN included, no npm required)
 *     - Rendered as floating toasts
 *     - Auto-dismisses by default (configurable)
 *     - Better for non-critical status updates
 *
 * CROSS-REFERENCES:
 *   - Feature toggle: features.flashMessages
 *   - Alert widget: widgets/Alert.php
 */

return [
    'enabled' => true,

    // Library to use: 'bootstrap' or 'toastr'
    'library' => 'bootstrap',

    // Toast position (only for Toastr)
    // Options: 'top-right', 'top-left', 'top-center',
    //          'bottom-right', 'bottom-left', 'bottom-center'
    'position' => 'bottom-right',

    // Auto-dismiss messages after delay
    'autoDismiss' => false,                 // false = stay until user closes
    'dismissDelay' => 5000,                 // Milliseconds (5 seconds)

    // Show progress bar (Toastr only)
    'showProgressBar' => true,

    // Show icons in messages
    'showIcons' => true,

    // Custom icons per message type (Font Awesome)
    'icons' => [
        'success' => 'fas fa-check-circle',
        'error' => 'fas fa-times-circle',
        'warning' => 'fas fa-exclamation-triangle',
        'info' => 'fas fa-info-circle',
    ],
];
