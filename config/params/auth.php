<?php
/**
 * Authentication Configuration
 * Part of params.php - see main file for DB override legend
 *
 * This configures the entire user authentication system including passwords, sessions,
 * tokens, security measures, email verification, password reset, and user profiles.
 *
 * INTEGRATION POINTS:
 *   - Models: User, SignupForm, LoginForm, PasswordResetRequestForm, ResetPasswordForm
 *   - Controllers: SiteController (login, signup, request-password-reset, reset-password actions)
 *   - Database: user table (db/schema.sql lines 39-58)
 *   - Features: Check features.userLogin, features.userRegistration, features.emailVerification, features.passwordReset
 *
 * HOW IT WORKS:
 *   1. Password Requirements: Define complexity rules and hashing security
 *   2. Session Management: Control login duration and remember-me functionality
 *   3. Token Expiry: Set validity periods for verification and reset tokens
 *   4. Account Security: Rate limiting, lockouts, IP tracking, and audit logs
 *   5. Email Verification: Require email confirmation before full account access
 *   6. Password Reset: Secure password recovery workflow
 *   7. Profile Modifications: Control what users can change about their accounts
 *
 * IMPORTANT SECURITY WARNINGS:
 *   - NEVER use hashCost < 13 in production (vulnerable to rainbow table attacks)
 *   - Disabling rate limiting makes your app vulnerable to brute-force attacks
 *   - Short password reset token expiry (1 hour) is CRITICAL for security
 *   - Email verification prevents spam user signups and verifies email ownership
 *   - GDPR compliance requires allowAccountDeletion = true in EU
 *   - IP tracking may require privacy policy updates and consent
 *
 * PRODUCTION vs DEVELOPMENT:
 *   Development:
 *     - hashCost: 10-11 (faster during testing)
 *     - enableRateLimit: false (easier testing)
 *     - emailVerification.required: false (skip verification during dev)
 *
 *   Production:
 *     - hashCost: 13+ (secure password hashing)
 *     - enableRateLimit: true (prevent brute-force attacks)
 *     - emailVerification.required: true (verify email ownership)
 *     - enableAuditLog: true (track security events)
 *
 * CROSS-REFERENCES:
 *   - OAuth email verification: See oauth.requireEmailVerification
 *   - RBAC for admin panel: See rbac section
 *   - User model: app\models\User
 *   - Database schema: db/schema.sql lines 39-58 (user table)
 */

return [
    // Password requirements - Defines password complexity rules
    // Used by: User::validatePassword(), SignupForm, password change forms
    // Security: Stronger requirements = more secure but less user-friendly
    'password' => [
        'minLength' => 8,                   // ⚙️ DB: auth_password_min_length | OWASP recommends 8+
        'requireUppercase' => false,        // Require at least one uppercase letter (A-Z)
        'requireLowercase' => false,        // Require at least one lowercase letter (a-z)
        'requireNumbers' => false,          // Require at least one number (0-9)
        'requireSpecialChars' => false,     // Require special chars (!@#$%^&*)
        'hashCost' => 13,                   // ⚙️ DB: auth_password_hash_cost | 10-14 recommended, NEVER < 13 in prod!
    ],

    // Session settings - Controls login duration and remember-me functionality
    // Used by: User::login(), session component in config/web.php
    // Security: Shorter timeouts = more secure, longer = more convenient
    'session' => [
        'timeout' => 3600,                  // ⚙️ DB: auth_session_timeout | Session idle timeout (1 hour)
        'rememberMeDuration' => 2592000,    // ⚙️ DB: auth_remember_me_duration | "Remember me" (30 days), 0 = disable
        'absoluteTimeout' => 43200,         // Max session lifetime (12 hours), forces re-login
    ],

    // Token expiry - Validity periods for email verification and password reset tokens
    // Used by: User::generateEmailVerificationToken(), User::generatePasswordResetToken()
    // Security: Shorter expiry = more secure, longer = more user-friendly
    // Stored in: user.email_verification_token, user.password_reset_token
    'tokens' => [
        'emailVerification' => 86400,       // ⚙️ DB: auth_email_verification_expiry | 24 hours for email check
        'passwordReset' => 3600,            // ⚙️ DB: auth_password_reset_expiry | 1 hour, SHORT = secure!
        'accessToken' => 3600,              // API access token lifetime (if using API)
    ],

    // Account security - Brute-force protection and audit logging
    // Used by: LoginForm, SiteController::actionLogin()
    // Security: Critical for preventing automated attacks
    'security' => [
        'enableRateLimit' => true,          // Enable rate limiting | FALSE = VULNERABLE TO BRUTE FORCE!
        'maxLoginAttempts' => 5,            // 🔗 DB: max_login_attempts | also see loginSecurity section
        'lockoutDuration' => 900,           // 🔗 DB: login_lockout_minutes (in min) | also see loginSecurity section
        'enableIpTracking' => true,         // ⚙️ DB: auth_enable_ip_tracking | Stored in user.last_login_ip
        'enableAuditLog' => true,           // Log auth events to activity_log table
    ],

    // Email verification - Require email confirmation before full account access
    // Used by: SignupForm, SiteController::actionVerifyEmail()
    // Security: Prevents spam signups and verifies email ownership
    // Database: user.email_verification_token, user.status
    'emailVerification' => [
        'required' => false,                // ⚙️ DB: auth_email_verification_required | TRUE in prod to prevent spam!
        'sendWelcomeEmail' => true,         // ⚙️ DB: auth_send_welcome_email | Send welcome email after verification
        'resendDelay' => 60,                // ⚙️ DB: auth_email_resend_delay | Prevents email flooding
    ],

    // Password reset - Secure password recovery workflow
    // Used by: PasswordResetRequestForm, ResetPasswordForm, SiteController
    // Security: Balance between security and user experience
    // Database: user.password_reset_token (expires after tokens.passwordReset seconds)
    'passwordReset' => [
        'enableSecurityQuestions' => false, // NOT recommended (easily guessable)
        'requireEmailVerification' => true, // Only reset if email verified
        'maxRequestsPerDay' => 3,           // ⚙️ DB: auth_max_password_reset_requests | Prevents email flooding
    ],

    // User profile modifications - Control what users can change about their accounts
    // Used by: Profile forms, user settings pages
    // Security/UX: Balance between flexibility and data integrity
    // GDPR: Account deletion required for EU users
    'profile' => [
        'allowUsernameChange' => false,     // Allow users to change their username
                                            // FALSE recommended (usernames often referenced)
        'allowEmailChange' => true,         // Allow users to change their email address
        'emailChangeRequiresVerification' => true, // Send verification to new email before change
                                            // HIGHLY recommended for security
        'allowAccountDeletion' => true,     // Allow users to delete their own account
                                            // REQUIRED for GDPR compliance (EU)
                                            // Consider soft delete (set deleted_at)
        'deletionRequiresPassword' => true, // Require password confirmation before deletion
                                            // Prevents accidental deletion
    ],
];
