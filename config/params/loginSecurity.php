<?php
/**
 * Login Security Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Controls account lockout after failed login attempts.
 * Uses activity_log table to track failed attempts by username.
 *
 * INTEGRATION POINTS:
 *   - Helper: LoginSecurityHelper (app\helpers\LoginSecurityHelper)
 *   - Model: LoginForm (checks lockout before password validation)
 *   - Controller: SiteController::actionLogin() (displays lockout warnings)
 *   - Database: activity_log table (action='login.failed')
 *   - Config: ConfigHelper::getMaxLoginAttempts(), getLoginLockoutMinutes()
 *
 * HOW IT WORKS:
 *   1. User submits login form
 *   2. LoginSecurityHelper::isLockedOut() checks activity_log for recent failures
 *   3. If attempts >= maxAttempts within lockoutMinutes, login blocked
 *   4. User sees countdown until lockout expires
 *   5. After lockout expires, attempts counter resets (based on time window)
 *
 * SECURITY CONSIDERATIONS:
 *   - Prevents brute-force password attacks
 *   - Lockout by username (not IP) to prevent blocking shared IPs
 *   - Admin can manually clear lockout from admin panel
 */

return [
    'enabled' => true,                      // Enable login attempt limiting
    'maxAttempts' => 5,                     // ⚙️ DB: max_login_attempts | Failed attempts before lockout
    'lockoutMinutes' => 15,                 // ⚙️ DB: login_lockout_minutes | Lockout duration
    'showWarningAt' => 3,                   // Show warning when N attempts remain
    'logLockouts' => true,                  // Log lockout events to activity_log
    'notifyOnLockout' => true,              // Send in-app notification when locked out
];
