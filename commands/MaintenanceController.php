<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;
use app\helpers\MaintenanceHelper;
use app\helpers\ConfigHelper;

/**
 * Maintenance mode management commands
 *
 * Usage:
 *   ./yii maintenance/enable                           - Enable with default message
 *   ./yii maintenance/enable "Custom message"          - Enable with custom message
 *   ./yii maintenance/enable "Message" "2025-01-15"    - With end time
 *   ./yii maintenance/disable                          - Disable maintenance mode
 *   ./yii maintenance/status                           - Check current status
 *   ./yii maintenance/message "New message"            - Update message only
 *   ./yii maintenance/end-time "2025-01-15 10:00"      - Update end time only
 */
class MaintenanceController extends Controller
{
    /**
     * @var string Default maintenance message
     */
    public $defaultMessage = 'We are currently undergoing scheduled maintenance. We will be back shortly.';

    /**
     * Default action - show status
     *
     * @return int
     */
    public function actionIndex()
    {
        return $this->actionStatus();
    }

    /**
     * Enable maintenance mode
     *
     * @param string|null $message Custom maintenance message (optional)
     * @param string|null $endTime Estimated end time (optional, e.g., "2025-01-15 10:00")
     * @return int Exit code
     */
    public function actionEnable($message = null, $endTime = null)
    {
        // Check if feature is enabled
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        // Check if already enabled
        if (ConfigHelper::isMaintenanceMode()) {
            $this->stdout("Maintenance mode is already enabled.\n", Console::FG_YELLOW);
            $this->stdout("Current message: " . MaintenanceHelper::getMessage() . "\n");

            $currentEndTime = MaintenanceHelper::getEndTime();
            if ($currentEndTime) {
                $this->stdout("Current end time: {$currentEndTime}\n");
            }

            $this->stdout("\nUse ./yii maintenance/message to update the message.\n");
            $this->stdout("Use ./yii maintenance/end-time to update the end time.\n");
            return ExitCode::OK;
        }

        // Use default message if not provided
        if ($message === null) {
            $message = $this->defaultMessage;
        }

        $this->stdout("Enabling maintenance mode...\n\n");

        $success = MaintenanceHelper::enable($message, $endTime);

        if ($success) {
            $this->stdout("MAINTENANCE MODE ENABLED\n", Console::FG_GREEN . Console::BOLD);
            $this->stdout(str_repeat('=', 50) . "\n\n");

            $this->stdout("Message:\n", Console::BOLD);
            $this->stdout("  {$message}\n\n");

            if ($endTime) {
                $this->stdout("Estimated End Time:\n", Console::BOLD);
                $this->stdout("  {$endTime}\n\n");
            }

            $bypassRoles = MaintenanceHelper::getBypassRoles();
            $this->stdout("Bypass Roles:\n", Console::BOLD);
            $this->stdout("  " . implode(', ', $bypassRoles) . "\n\n", Console::FG_CYAN);

            $this->stdout("To disable: ./yii maintenance/disable\n");
            $this->stdout("To check status: ./yii maintenance/status\n");

            return ExitCode::OK;
        }

        $this->stderr("Failed to enable maintenance mode.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Disable maintenance mode
     *
     * @return int Exit code
     */
    public function actionDisable()
    {
        // Check if feature is enabled
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        // Check if already disabled
        if (!ConfigHelper::isMaintenanceMode()) {
            $this->stdout("Maintenance mode is already disabled.\n", Console::FG_YELLOW);
            $this->stdout("Site is operating normally.\n");
            return ExitCode::OK;
        }

        $this->stdout("Disabling maintenance mode...\n\n");

        $success = MaintenanceHelper::disable();

        if ($success) {
            $this->stdout("MAINTENANCE MODE DISABLED\n", Console::FG_GREEN . Console::BOLD);
            $this->stdout(str_repeat('=', 50) . "\n\n");
            $this->stdout("Site is now accessible to all users.\n");
            return ExitCode::OK;
        }

        $this->stderr("Failed to disable maintenance mode.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Check maintenance mode status
     *
     * @return int Exit code
     */
    public function actionStatus()
    {
        $this->stdout("\n");
        $this->stdout("MAINTENANCE MODE STATUS\n", Console::BOLD . Console::FG_CYAN);
        $this->stdout(str_repeat('=', 50) . "\n\n");

        // Feature status
        $featureEnabled = MaintenanceHelper::isEnabled();
        $this->stdout("Feature Enabled: ", Console::BOLD);
        if ($featureEnabled) {
            $this->stdout("YES\n", Console::FG_GREEN);
        } else {
            $this->stdout("NO\n", Console::FG_RED);
            $this->stdout("\nMaintenance feature is disabled in params.php\n");
            return ExitCode::OK;
        }

        // Mode status
        $isActive = ConfigHelper::isMaintenanceMode();
        $this->stdout("Mode Active:     ", Console::BOLD);
        if ($isActive) {
            $this->stdout("ENABLED\n", Console::FG_RED . Console::BOLD);
        } else {
            $this->stdout("DISABLED\n", Console::FG_GREEN . Console::BOLD);
        }

        $this->stdout("\n");

        if ($isActive) {
            // Message
            $message = MaintenanceHelper::getMessage();
            $this->stdout("Message:\n", Console::BOLD);
            $this->stdout("  {$message}\n\n");

            // End time
            $endTime = MaintenanceHelper::getEndTime();
            if ($endTime) {
                $this->stdout("Estimated End Time:\n", Console::BOLD);
                $this->stdout("  {$endTime}\n");

                if (MaintenanceHelper::hasEndTimePassed()) {
                    $this->stdout("  ", Console::FG_YELLOW);
                    $this->stdout("(End time has passed!)\n", Console::FG_YELLOW);
                }
                $this->stdout("\n");
            }
        }

        // Bypass roles
        $bypassRoles = MaintenanceHelper::getBypassRoles();
        $this->stdout("Bypass Roles:\n", Console::BOLD);
        $this->stdout("  " . implode(', ', $bypassRoles) . "\n\n", Console::FG_CYAN);

        // Allowed routes
        $allowedRoutes = MaintenanceHelper::getAllowedRoutes();
        if (!empty($allowedRoutes)) {
            $this->stdout("Allowed Routes:\n", Console::BOLD);
            foreach ($allowedRoutes as $route) {
                $this->stdout("  - {$route}\n");
            }
            $this->stdout("\n");
        }

        // Commands
        $this->stdout("Commands:\n", Console::BOLD);
        if ($isActive) {
            $this->stdout("  ./yii maintenance/disable              - Disable maintenance\n");
            $this->stdout("  ./yii maintenance/message \"text\"       - Update message\n");
            $this->stdout("  ./yii maintenance/end-time \"datetime\"  - Update end time\n");
        } else {
            $this->stdout("  ./yii maintenance/enable               - Enable with default message\n");
            $this->stdout("  ./yii maintenance/enable \"message\"     - Enable with custom message\n");
            $this->stdout("  ./yii maintenance/enable \"msg\" \"time\"  - Enable with message and end time\n");
        }
        $this->stdout("\n");

        return ExitCode::OK;
    }

    /**
     * Update maintenance message (without toggling mode)
     *
     * @param string $message New maintenance message
     * @return int Exit code
     */
    public function actionMessage($message)
    {
        // Check if feature is enabled
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $success = MaintenanceHelper::setMessage($message);

        if ($success) {
            $this->stdout("Maintenance message updated.\n", Console::FG_GREEN);
            $this->stdout("\nNew message:\n", Console::BOLD);
            $this->stdout("  {$message}\n");
            return ExitCode::OK;
        }

        $this->stderr("Failed to update message.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Set estimated end time (without toggling mode)
     *
     * @param string $endTime End time (e.g., "2025-01-15 10:00" or "30 minutes")
     * @return int Exit code
     */
    public function actionEndTime($endTime)
    {
        // Check if feature is enabled
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $success = MaintenanceHelper::setEndTime($endTime);

        if ($success) {
            $this->stdout("Maintenance end time updated.\n", Console::FG_GREEN);
            $this->stdout("\nNew end time:\n", Console::BOLD);
            $this->stdout("  {$endTime}\n");

            // Show formatted version if different
            $formatted = MaintenanceHelper::getFormattedEndTime();
            if ($formatted && $formatted !== $endTime) {
                $this->stdout("  ({$formatted})\n", Console::FG_CYAN);
            }

            return ExitCode::OK;
        }

        $this->stderr("Failed to update end time.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Clear end time
     *
     * @return int Exit code
     */
    public function actionClearEndTime()
    {
        // Check if feature is enabled
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $success = MaintenanceHelper::setEndTime('');

        if ($success) {
            $this->stdout("Maintenance end time cleared.\n", Console::FG_GREEN);
            return ExitCode::OK;
        }

        $this->stderr("Failed to clear end time.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    // ============================================================
    // Background Management Actions (Enhanced Maintenance)
    // ============================================================

    /**
     * Set background type and configuration
     *
     * Usage:
     *   ./yii maintenance/set-background animation
     *   ./yii maintenance/set-background animation '{"type":"particles","particleCount":1000}'
     *   ./yii maintenance/set-background image '{"src":"@web/images/bg.jpg","overlay":"rgba(0,0,0,0.5)"}'
     *   ./yii maintenance/set-background video '{"src":"@web/videos/bg.mp4","loop":true}'
     *   ./yii maintenance/set-background color '{"value":"linear-gradient(135deg, #667eea 0%, #764ba2 100%)"}'
     *
     * @param string $type Background type: animation, image, video, color
     * @param string|null $config JSON configuration for the background type (optional)
     * @return int Exit code
     */
    public function actionSetBackground($type, $config = null)
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $validTypes = ['animation', 'image', 'video', 'color'];
        if (!in_array($type, $validTypes)) {
            $this->stderr("Invalid background type. Must be one of: " . implode(', ', $validTypes) . "\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        // Set background type
        $success = ConfigHelper::set('maintenance_background_type', $type);

        if (!$success) {
            $this->stderr("Failed to set background type.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout("Background type set to: {$type}\n", Console::FG_GREEN);

        // Set configuration if provided
        if ($config !== null) {
            $configArray = json_decode($config, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->stderr("Invalid JSON configuration: " . json_last_error_msg() . "\n", Console::FG_RED);
                return ExitCode::DATAERR;
            }

            $success = ConfigHelper::set('maintenance_background_config', $configArray);

            if ($success) {
                $this->stdout("Background configuration updated.\n", Console::FG_GREEN);
            } else {
                $this->stderr("Failed to set background configuration.\n", Console::FG_RED);
                return ExitCode::UNSPECIFIED_ERROR;
            }
        }

        return ExitCode::OK;
    }

    // ============================================================
    // Countdown Timer Actions
    // ============================================================

    /**
     * Set countdown timer with end time
     *
     * Usage:
     *   ./yii maintenance/set-countdown "2026-01-15 14:00:00"
     *   ./yii maintenance/set-countdown "+2 hours"
     *
     * @param string $endTime End time (datetime string or relative time)
     * @return int Exit code
     */
    public function actionSetCountdown($endTime)
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $success = MaintenanceHelper::setCountdownEndTime($endTime);

        if ($success) {
            $this->stdout("Countdown timer enabled.\n", Console::FG_GREEN);
            $this->stdout("\nEnd time: {$endTime}\n", Console::BOLD);

            $formatted = MaintenanceHelper::getFormattedEndTime();
            if ($formatted && $formatted !== $endTime) {
                $this->stdout("Formatted: {$formatted}\n", Console::FG_CYAN);
            }

            $autoDisable = MaintenanceHelper::shouldAutoDisable();
            if ($autoDisable) {
                $this->stdout("\nAuto-disable: ENABLED\n", Console::FG_YELLOW);
                $this->stdout("Maintenance mode will automatically disable when countdown reaches zero.\n");
                $this->stdout("Run './yii maintenance/check-auto-disable' via cron every minute.\n");
            }

            return ExitCode::OK;
        }

        $this->stderr("Failed to set countdown timer.\n", Console::FG_RED);
        $this->stderr("Make sure the datetime format is valid (e.g., '2026-01-15 14:00:00' or '+2 hours').\n");
        return ExitCode::DATAERR;
    }

    /**
     * Clear/disable countdown timer
     *
     * Usage:
     *   ./yii maintenance/clear-countdown
     *
     * @return int Exit code
     */
    public function actionClearCountdown()
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $success = MaintenanceHelper::clearCountdown();

        if ($success) {
            $this->stdout("Countdown timer disabled.\n", Console::FG_GREEN);
            return ExitCode::OK;
        }

        $this->stderr("Failed to clear countdown timer.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Check if countdown has ended and auto-disable if configured
     * This action should be run via cron every minute
     *
     * Usage:
     *   ./yii maintenance/check-auto-disable
     *
     * Cron example:
     *   * * * * * cd /path/to/app && ./yii maintenance/check-auto-disable
     *
     * @return int Exit code
     */
    public function actionCheckAutoDisable()
    {
        if (!MaintenanceHelper::isEnabled()) {
            return ExitCode::OK; // Silently exit if feature is disabled
        }

        $disabled = MaintenanceHelper::checkAutoDisable();

        if ($disabled) {
            $this->stdout("Maintenance mode auto-disabled (countdown reached zero).\n", Console::FG_GREEN);
            return ExitCode::OK;
        }

        // Countdown not ended yet or auto-disable not configured
        return ExitCode::OK;
    }

    // ============================================================
    // Progress Bar Actions
    // ============================================================

    /**
     * Set progress bar percentage
     *
     * Usage:
     *   ./yii maintenance/set-progress 45
     *   ./yii maintenance/set-progress 100
     *
     * @param int $percentage Progress percentage (0-100)
     * @return int Exit code
     */
    public function actionSetProgress($percentage)
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        if (!is_numeric($percentage) || $percentage < 0 || $percentage > 100) {
            $this->stderr("Invalid percentage. Must be between 0 and 100.\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        $success = MaintenanceHelper::setProgressPercentage((int)$percentage);

        if ($success) {
            $this->stdout("Progress bar updated: {$percentage}%\n", Console::FG_GREEN);

            if ($percentage > 0) {
                $this->stdout("Progress bar is now enabled and visible on the maintenance page.\n");
            }

            return ExitCode::OK;
        }

        $this->stderr("Failed to set progress percentage.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Increment progress bar percentage
     *
     * Usage:
     *   ./yii maintenance/increment-progress 10
     *   ./yii maintenance/increment-progress -5
     *
     * @param int $amount Amount to increment (can be negative)
     * @return int Exit code
     */
    public function actionIncrementProgress($amount = 10)
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $current = MaintenanceHelper::getProgressPercentage();
        $new = $current + (int)$amount;
        $clamped = max(0, min(100, $new));

        $success = MaintenanceHelper::incrementProgressPercentage((int)$amount);

        if ($success) {
            $this->stdout("Progress bar incremented: {$current}% → {$clamped}%", Console::FG_GREEN);

            if ($new !== $clamped) {
                $this->stdout(" (clamped)", Console::FG_YELLOW);
            }

            $this->stdout("\n");

            return ExitCode::OK;
        }

        $this->stderr("Failed to increment progress percentage.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    // ============================================================
    // Social Links Actions
    // ============================================================

    /**
     * Set social links
     *
     * Usage:
     *   ./yii maintenance/set-social-links '[{"platform":"twitter","url":"https://twitter.com/x","icon":"fab fa-twitter"}]'
     *
     * @param string $json JSON array of social links
     * @return int Exit code
     */
    public function actionSetSocialLinks($json)
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $links = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->stderr("Invalid JSON: " . json_last_error_msg() . "\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        if (!is_array($links)) {
            $this->stderr("Social links must be an array.\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        $success = ConfigHelper::set('maintenance_social_links', $links);

        if ($success) {
            // Auto-enable social links if setting non-empty array
            if (!empty($links)) {
                ConfigHelper::set('maintenance_social_enabled', true);
            }

            $this->stdout("Social links updated (" . count($links) . " links).\n", Console::FG_GREEN);

            foreach ($links as $link) {
                $platform = $link['platform'] ?? 'Unknown';
                $url = $link['url'] ?? '';
                $this->stdout("  - {$platform}: {$url}\n", Console::FG_CYAN);
            }

            return ExitCode::OK;
        }

        $this->stderr("Failed to set social links.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Toggle social links on/off
     *
     * Usage:
     *   ./yii maintenance/toggle-social 1
     *   ./yii maintenance/toggle-social 0
     *
     * @param int $enabled 1 to enable, 0 to disable
     * @return int Exit code
     */
    public function actionToggleSocial($enabled = 1)
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $enabled = (bool)$enabled;
        $success = ConfigHelper::set('maintenance_social_enabled', $enabled);

        if ($success) {
            $status = $enabled ? 'enabled' : 'disabled';
            $this->stdout("Social links {$status}.\n", Console::FG_GREEN);
            return ExitCode::OK;
        }

        $this->stderr("Failed to toggle social links.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }

    // ============================================================
    // Subscribe Form Actions
    // ============================================================

    /**
     * Toggle subscribe form on/off
     *
     * Usage:
     *   ./yii maintenance/toggle-subscribe 1
     *   ./yii maintenance/toggle-subscribe 0
     *
     * @param int $enabled 1 to enable, 0 to disable
     * @return int Exit code
     */
    public function actionToggleSubscribe($enabled = 1)
    {
        if (!MaintenanceHelper::isEnabled()) {
            $this->stderr("Maintenance feature is disabled in params.php\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $enabled = (bool)$enabled;
        $success = ConfigHelper::set('maintenance_subscribe_enabled', $enabled);

        if ($success) {
            $status = $enabled ? 'enabled' : 'disabled';
            $this->stdout("Subscribe form {$status}.\n", Console::FG_GREEN);

            if ($enabled) {
                $this->stdout("\nUsers can now subscribe for notifications on the maintenance page.\n");
                $this->stdout("Subscribers will be stored in the 'subscriber' table.\n");
            }

            return ExitCode::OK;
        }

        $this->stderr("Failed to toggle subscribe form.\n", Console::FG_RED);
        return ExitCode::UNSPECIFIED_ERROR;
    }
}
