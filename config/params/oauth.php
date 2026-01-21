<?php
/**
 * OAuth Configuration (Multi-provider Social Authentication)
 * Part of params.php - see main file for DB override legend
 *
 * This configures OAuth 2.0 social login with multiple providers (Google, GitHub, LinkedIn, Discord, Twitter).
 * Users can sign in using their existing social media accounts instead of creating new credentials.
 *
 * INTEGRATION POINTS:
 *   - Helper: OAuthHelper (provider management, button rendering)
 *   - Model: UserOauth (stores provider connections and tokens)
 *   - Database: user_oauth table (db/schema.sql lines 66-84)
 *   - Extension: yiisoft/yii2-authclient (OAuth library)
 *   - Controller: AuthController (OAuth callback handling)
 *   - Widget: OAuthWidget (renders provider buttons on login/signup pages)
 *
 * HOW OAUTH WORKS:
 *   1. User clicks "Continue with Google" button
 *   2. Redirects to Google OAuth consent screen
 *   3. User approves → Google redirects back to your callback URL
 *   4. App receives authorization code
 *   5. App exchanges code for access token
 *   6. App fetches user profile (email, name, etc.)
 *   7. App creates new user OR links to existing user
 *   8. User logged in with session
 *
 * ACCOUNT LINKING SCENARIOS:
 *   Scenario 1: User logged in + clicks OAuth button
 *     → Link OAuth provider to existing account (user_oauth.user_id = current user)
 *
 *   Scenario 2: User not logged in + OAuth email exists in database
 *     → Ask user: "Link to existing account?" or "Create new account?"
 *     → If oauth.enableAccountLinking = false, create new account
 *
 *   Scenario 3: User not logged in + OAuth email is new
 *     → Auto-create new user (if autoRegisterOnFirstLogin = true)
 *     → Assign defaultRole from RBAC config
 *
 * OBTAINING OAUTH CREDENTIALS:
 *   Google:
 *     1. Go to https://console.cloud.google.com/apis/credentials
 *     2. Create OAuth 2.0 Client ID
 *     3. Add authorized redirect URI: https://yourdomain.com/auth/google/callback
 *     4. Copy Client ID and Client Secret to .env
 *
 *   GitHub:
 *     1. Go to https://github.com/settings/developers
 *     2. New OAuth App
 *     3. Authorization callback URL: https://yourdomain.com/auth/github/callback
 *     4. Copy Client ID and Client Secret to .env
 *
 *   LinkedIn, Discord, Twitter: Similar process in respective developer portals
 *
 * IMPORTANT SECURITY WARNINGS:
 *   - NEVER commit credentials to git (use .env file with getenv())
 *   - HTTPS required for OAuth callbacks (http:// will be rejected by providers)
 *   - Validate redirect URIs in provider dashboards (must match exactly)
 *   - Access tokens encrypted in user_oauth table (UserOauth model handles this)
 *   - Use minimal scopes for user privacy (only request what you need)
 *   - Keep .env in .gitignore (credentials should never be in version control)
 *
 * CROSS-REFERENCES:
 *   - Email verification: See auth.emailVerification (OAuth emails are pre-verified)
 *   - User model: app\models\User
 *   - OAuth model: app\models\UserOauth
 *   - Database schema: db/schema.sql lines 66-84 (user_oauth table)
 *   - Extension docs: https://github.com/yiisoft/yii2-authclient
 */

return [
    // Global OAuth settings - Controls behavior across all OAuth providers
    // Used by: OAuthHelper, AuthController, UserOauth model
    // Feature toggle: Must also enable features.oauth = true
    'enabled' => true,                      // Enable OAuth authentication system
                                            // Requires yiisoft/yii2-authclient extension
    'autoRegisterOnFirstLogin' => true,     // Automatically create user account on first OAuth login
                                            // true = instant access (UX friendly)
                                            // false = admin must approve new users (more control)
                                            // User gets rbac.defaultRole when auto-created
    'enableAccountLinking' => true,         // Allow users to link multiple OAuth providers
                                            // true = one user can have Google + GitHub + LinkedIn
                                            // false = one provider per user only
                                            // Stored in user_oauth table (multiple rows per user_id)
    'requireEmailVerification' => false,    // Require additional email verification for OAuth users
                                            // Typically false because providers already verify emails
                                            // Set to true for extra security (sends verification email)
    'usernamePattern' => '{provider}_{id}', // Username pattern for auto-created users
                                            // {provider} = 'google', 'github', etc.
                                            // {id} = provider's user ID
                                            // Example: 'google_123456789'
                                            // User can customize later if allowUsernameCustomization = true
    'allowUsernameCustomization' => true,   // Allow user to change generated username after first login
                                            // Useful for user-friendly usernames

    // Providers configuration - Individual OAuth provider settings
    // Each provider needs: clientId, clientSecret (from provider's developer portal)
    // Store credentials in .env file, load with getenv()
    // Enable/disable providers individually with 'enabled' flag
    'providers' => [
        // Google OAuth - Most popular provider
        // Setup: https://console.cloud.google.com/apis/credentials
        // Callback URL: https://yourdomain.com/auth/google/callback
        'google' => [
            'enabled' => true,                  // Enable Google OAuth
            'clientId' => $_ENV['GOOGLE_CLIENT_ID'] ?? null,       // From Google Cloud Console
            'clientSecret' => $_ENV['GOOGLE_CLIENT_SECRET'] ?? null, // NEVER hardcode! Use .env
            'scopes' => ['email', 'profile'],   // Permissions: email address + basic profile
            'label' => 'Google',                // Display name
            'icon' => 'fab fa-google',          // Font Awesome icon class
            'buttonText' => 'Continue with Google', // Button label
            'buttonColor' => '#4285F4',         // Google brand color
        ],

        // GitHub OAuth - Popular among developers
        // Setup: https://github.com/settings/developers
        // Callback URL: https://yourdomain.com/auth/github/callback
        'github' => [
            'enabled' => true,                  // Enable GitHub OAuth
            'clientId' => $_ENV['GITHUB_CLIENT_ID'] ?? null,
            'clientSecret' => $_ENV['GITHUB_CLIENT_SECRET'] ?? null,
            'scopes' => ['user:email'],         // Permission: read email addresses
            'label' => 'GitHub',
            'icon' => 'fab fa-github',
            'buttonText' => 'Continue with GitHub',
            'buttonColor' => '#333',            // GitHub brand color (dark gray)
        ],

        // LinkedIn OAuth - Professional network
        // Setup: https://www.linkedin.com/developers/apps
        // Callback URL: https://yourdomain.com/auth/linkedin/callback
        'linkedin' => [
            'enabled' => false,                 // Disabled by default (enable if needed)
            'clientId' => $_ENV['LINKEDIN_CLIENT_ID'] ?? null,
            'clientSecret' => $_ENV['LINKEDIN_CLIENT_SECRET'] ?? null,
            'scopes' => ['r_liteprofile', 'r_emailaddress'], // Profile + email
            'label' => 'LinkedIn',
            'icon' => 'fab fa-linkedin',
            'buttonText' => 'Continue with LinkedIn',
            'buttonColor' => '#0077B5',         // LinkedIn brand color (blue)
        ],

        // Discord OAuth - Gaming/community platform
        // Setup: https://discord.com/developers/applications
        // Callback URL: https://yourdomain.com/auth/discord/callback
        'discord' => [
            'enabled' => false,                 // Disabled by default
            'clientId' => $_ENV['DISCORD_CLIENT_ID'] ?? null,
            'clientSecret' => $_ENV['DISCORD_CLIENT_SECRET'] ?? null,
            'scopes' => ['identify', 'email'],  // User identity + email
            'label' => 'Discord',
            'icon' => 'fab fa-discord',
            'buttonText' => 'Continue with Discord',
            'buttonColor' => '#5865F2',         // Discord brand color (blurple)
        ],

        // Twitter/X OAuth - Social media platform
        // Setup: https://developer.twitter.com/en/portal/dashboard
        // Callback URL: https://yourdomain.com/auth/twitter/callback
        'twitter' => [
            'enabled' => false,                 // Disabled by default
            'clientId' => $_ENV['TWITTER_CLIENT_ID'] ?? null,
            'clientSecret' => $_ENV['TWITTER_CLIENT_SECRET'] ?? null,
            'scopes' => ['users.read', 'tweet.read'], // User profile + tweet access
            'label' => 'Twitter/X',
            'icon' => 'fab fa-x-twitter',
            'buttonText' => 'Continue with Twitter',
            'buttonColor' => '#1DA1F2',         // Twitter brand color (blue)
        ],
    ],

    // OAuth UI widget settings - Visual appearance of OAuth buttons
    // Used by: OAuthWidget on login and registration pages
    // Controls layout, styling, and positioning of provider buttons
    'widget' => [
        'layout' => 'vertical',                 // Button layout: 'vertical' (stacked), 'horizontal' (row), 'grid' (2x2)
        'showOnLogin' => true,                  // Show OAuth buttons on login page
        'showOnRegister' => true,               // Show OAuth buttons on registration page
        'dividerText' => 'OR',                  // Text between OAuth buttons and traditional login form
                                                // Set to empty string to hide divider
        'buttonSize' => 'large',                // Button size: 'small', 'medium', 'large'
        'buttonStyle' => 'branded',             // Button style:
                                                //   'branded' = provider colors (recommended)
                                                //   'minimal' = grayscale
                                                //   'outline' = outlined buttons
    ],
];
