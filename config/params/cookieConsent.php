<?php
/**
 * Cookie Consent Configuration (GDPR Compliance)
 * Part of params.php - see main file for DB override legend
 *
 * GDPR-compliant cookie consent banner for EU visitors.
 * Displays a customizable banner allowing users to accept, decline, or customize cookie preferences.
 *
 * INTEGRATION POINTS:
 *   - Helper: CookieConsentHelper (check consent, set preferences)
 *   - Widget: CookieConsentWidget (renders banner in layout)
 *   - Usage: Add <?php echo \app\widgets\CookieConsentWidget::widget() to layout
 *
 * CONSENT CATEGORIES:
 *   - necessary: Required cookies (session, CSRF) - always enabled
 *   - analytics: Google Analytics, tracking pixels
 *   - marketing: Advertising, retargeting cookies
 *   - preferences: User preferences, language settings
 *
 * CHECKING CONSENT IN CODE:
 *   if (CookieConsentHelper::hasConsent('analytics')) {
 *       // Include Google Analytics script
 *   }
 */

return [
    'enabled' => true,

    // Banner appearance
    'position' => 'bottom',             // 'bottom', 'top', 'floating'
    'layout' => 'bar',                  // 'bar', 'box', 'modal'

    // Cookie settings
    'cookieName' => 'cookie_consent',   // Name of consent cookie
    'cookieExpiry' => 365,              // Days until consent expires

    // Banner text
    'message' => 'We use cookies to enhance your experience. By continuing to visit this site you agree to our use of cookies.',
    'acceptButtonText' => 'Accept All',
    'declineButtonText' => 'Necessary Only',
    'customizeButtonText' => 'Customize',

    // UI options
    'showPolicyLink' => true,           // Show "Learn more" link
    'policyUrl' => '/privacy-policy',   // Privacy policy URL
    'showDeclineButton' => true,        // Show "Necessary Only" button
    'showCustomizeButton' => true,      // Show "Customize" button

    // Cookie categories
    'categories' => [
        'necessary' => [
            'label' => 'Necessary',
            'description' => 'Essential cookies required for the website to function properly.',
            'required' => true,
            'default' => true,
        ],
        'analytics' => [
            'label' => 'Analytics',
            'description' => 'Cookies that help us understand how visitors interact with our website.',
            'required' => false,
            'default' => false,
        ],
        'marketing' => [
            'label' => 'Marketing',
            'description' => 'Cookies used to deliver personalized advertisements.',
            'required' => false,
            'default' => false,
        ],
        'preferences' => [
            'label' => 'Preferences',
            'description' => 'Cookies that remember your preferences and settings.',
            'required' => false,
            'default' => false,
        ],
    ],
];
