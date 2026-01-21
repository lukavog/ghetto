<?php
/**
 * Footer Configuration
 * Part of params.php - see main file for DB override legend
 */

return [
    'enabled' => true,

    // UI Effects - Mirrors header options (CSS-only, no JavaScript)
    // All effects can be enabled/disabled and combined as needed
    'ui' => [
        // Basic effects
        'borderTop' => true,                // Border line at top (default: enabled)
        'shadow' => false,                  // Drop shadow above footer
        'elevated' => false,                // Subtle elevation effect
        'sticky' => false,                  // Stick footer to bottom of viewport

        // Padding variant
        'padding' => 'medium',              // small, medium, large

        // Background variant
        'background' => 'default',          // default, dark, light, gradient, transparent

        // Glassmorphism effect - Fully configurable (mirrors header)
        // Can be boolean (legacy) or array for full control
        'glassmorphism' => [
            'enabled' => true,             // Master toggle
            'opacity' => 80,                // Background opacity (0-100, default: 80%)
            'blur' => 10,                   // Blur intensity in pixels (default: 10px)
            'borderOpacity' => 20,          // Border opacity (0-100, default: 20%)
        ],
    ],

    // Layout Structure
    'layout' => [
        'columns' => 3,                     // Number of columns (1-4)
        'columnWidths' => [4, 4, 4],           // Bootstrap grid (must sum to 12)
        'containerFluid' => false           // Use container-fluid vs container
    ],

    // Column Content Blocks
    // Each column can be one of these types:
    //   - 'copyright': Displays copyright text (configured in footer.copyright section below)
    //   - 'newsletter': Renders NewsletterWidget (configured in newsletter.widget.footer section)
    //   - 'language': Renders LanguageWidget (configured in translations.widget.footer section)
    //   - 'html': Raw HTML content
    //   - 'links': Grouped navigation links
    //   - 'sitemap': Auto-generated sitemap from header menu items
    //   - 'social': Social media links
    //
    // IMPORTANT: The 'title' field here is a COLUMN HEADER displayed above the column content.
    //            For newsletter/language columns, set title to '' (empty) to avoid duplicate titles,
    //            as these widgets have their own internal titles configured in their respective sections.
    //
    // Examples:
    //   Newsletter column with no column header (widget shows its own title):
    //     ['type' => 'newsletter', 'title' => '', 'customClass' => '']
    //
    //   Newsletter column with custom column header (widget title disabled in newsletter.widget.footer.showTitle):
    //     ['type' => 'newsletter', 'title' => 'Stay Connected', 'customClass' => '']
    //
    //   HTML column with custom content:
    //     ['type' => 'html', 'title' => 'About Us', 'content' => '<p>Company description</p>', 'customClass' => '']
    //
    //   Links column with grouped navigation:
    //     ['type' => 'links', 'title' => 'Quick Links', 'sections' => [
    //         ['heading' => 'Company', 'links' => [
    //             ['label' => 'About', 'url' => ['/site/about']],
    //             ['label' => 'Contact', 'url' => ['/site/contact']]
    //         ]]
    //     ], 'customClass' => '']
    //
    //   Sitemap from header menu (only items with showInFooter=true):
    //     ['type' => 'sitemap', 'title' => 'Sitemap', 'source' => 'header', 'showOnlyFooterItems' => true, 'customClass' => '']
    //
    'columns' => [
        // Column 1: Copyright
        [
            'type' => 'sitemap',          // Displays copyright text
            'title' => 'Sitemap',                  // No column header (copyright is self-explanatory)
            'customClass' => 'p-1 text-center text-md-left'
        ],

        // Column 2: Newsletter
        [
            'type' => 'newsletter',         // Renders NewsletterWidget with type='footer'
            'title' => 'Newsletter',                  // No column header - widget has its own title (see newsletter.widget.footer.title)
            'customClass' => 'p-1 text-center'             // Widget appearance controlled by newsletter.widget.footer config
        ],

        // Column 3: Language Switcher
        [
            'type' => 'language',           // Renders LanguageWidget for footer
            'title' => 'Language',                  // No column header - language selector is self-explanatory
            'customClass' => 'p-1 text-md-end'  // Right-align on medium+ screens
        ]
    ],

    // Social Media Links stripe
    'social' => [
        'enabled' => true,
        'position' => 'bottom',  // top, bottom, column-1, column-2, etc.
        'title' => 'Connect With Us',
        'customClass' => '',
        'alignment' => 'center', // TODO: implement this as is done for social media links
        'links' => [
            ['platform' => 'github', 'url' => 'https://github.com/lukavog/yii2-basic-template', 'icon' => 'fab fa-github', 'visible' => true],
        ]
    ],
            
    // Copyright Section stripe
    'copyright' => [
        'enabled' => true,
        'alignment' => 'center', 
        'text' => '© {year} Stellar Engine. Engineered for the stars.',  // {year} = dynamic | ⚙️ DB: footer_copyright_text
        'position' => 'bottom',             // top, bottom
        'customClass' => ''
    ]
];
