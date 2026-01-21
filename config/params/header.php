<?php
/**
 * Header Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Menu Items System (Unified)
 * ---------------------------
 * All items (regular links, dropdowns, mega menus, and widgets) are configured
 * in a single menuItems array with consistent structure.
 *
 * Item Types:
 *   - Regular link: { label, url, zone, order, icon, visible, roles }
 *   - Dropdown: { label, url, zone, order, items: [...] }
 *   - Mega Menu: { label, url, zone, order, type: 'megamenu', megamenu: {...} }
 *   - Widget: { type: 'language'|'theme'|'notification'|'user', zone, order, config: {...} }
 *
 * Zone System:
 *   - 'left': Main navigation (default for regular items)
 *   - 'center': Centered items (optional)
 *   - 'right': Secondary/widget items (default for widget types)
 *
 * Order: Numeric value for sorting within a zone (lower = first)
 */

return [
    'enabled' => true,

    // Branding
    'branding' => [
        'logo' => '@web/images/logos/eventure.png',
        'logoAlt' => 'Eventure',
        'siteName' => 'Eventue',
        'tagline' => 'Conscioussnes evens',
        'showSiteName' => true,
        'homeUrl' => ['/site/index']
    ],

    // UI Effects
    'ui' => [
        'sticky' => true,
        'shrinkOnScroll' => false,
        'shadow' => true,
        'borderBottom' => false,
        'glassmorphism' => [
            'enabled' => true,
            'opacity' => 20,
            'blur' => 10,
            'borderOpacity' => 100,
        ],
        'hideOnScrollDown' => false,
        'transparentOnTop' => false ,
        'elevated' => false,
        'compact' => false,
        'background' => 'default',  //default, dark, light, gradient

        'expandBreakpoint' => 'lg',

        // Gradient Configuration (only used when background = 'gradient')
        // Supports single gradient or array of layered gradients
        'gradient' => [
            // Gradient layers (rendered bottom to top, last is on top)
            // Each layer can be linear, radial, or conic gradient
            'layers' => [
                [
                    'type' => 'linear',  // linear, radial, conic
                    'direction' => 'to right',  // to right, to left, to top, to bottom, to top right, etc.
                    'angle' => null,  // Custom angle in degrees (overrides direction if set), e.g., 45, 135, 270
                    'colors' => [
                        // Each color stop: color (CSS var or hex/rgb) and optional position
                        ['color' => 'var(--color-primary-600)', 'position' => '0%'],
                        ['color' => 'var(--color-secondary-600)', 'position' => '100%'],
                    ],
                    // Radial-specific options (only for type: 'radial')
                    'radialShape' => 'ellipse',  // circle, ellipse
                    'radialSize' => 'farthest-corner',  // closest-side, closest-corner, farthest-side, farthest-corner
                    'radialPosition' => 'center',  // center, top, bottom left, 20% 30%, etc.
                ],
                // Additional layers example (uncomment to use):
                // [
                //     'type' => 'radial',
                //     'radialShape' => 'circle',
                //     'radialSize' => 'farthest-corner',
                //     'radialPosition' => 'top right',
                //     'colors' => [
                //         ['color' => 'rgba(255,255,255,0.3)', 'position' => '0%'],
                //         ['color' => 'transparent', 'position' => '50%'],
                //     ],
                // ],
            ],

            // Overlay effect (semi-transparent layer on top of gradient)
            'overlay' => [
                'enabled' => false,
                'color' => 'rgba(0, 0, 0, 0.1)',  // Any CSS color
            ],

            // Animated gradient effect
            'animation' => [
                'enabled' => false,
                'type' => 'shift',  // shift (moves gradient), pulse (opacity), hue (color rotation)
                'duration' => '8s',  // Animation duration
                'direction' => 'alternate',  // normal, reverse, alternate, alternate-reverse
                'timing' => 'ease-in-out',  // ease, linear, ease-in, ease-out, ease-in-out
            ],

            // Text color override (auto-detected if not set)
            // 'auto' will use white for dark gradients, dark for light gradients
            'textColor' => 'auto',  // auto, light, dark, or custom CSS color
        ],
    ],

    // =========================================================================
    // MOBILE MENU - Configuration for mobile navigation
    // =========================================================================
    'mobileMenu' => [
        // Menu panel slide-in direction
        // Options: 'left', 'right', 'bottom'
        'menuPosition' => 'right',

        // Button screen corner position
        // Options: 'top-left', 'top-right', 'bottom-left', 'bottom-right'
        'buttonPosition' => 'top-left',

        // Button styling
        'button' => [
            // Icon style: 'hamburger', 'dots', 'circle', 'text'
            'style' => 'dots',

            // Appearance: 'ghost', 'solid', 'glass', 'outlined'
            'appearance' => 'ghost',

            // Effect: 'none', 'scale', 'glow'
            'effect' => 'scale',

            // Size: 'sm', 'md', 'lg'
            'size' => 'md',
        ],
    ],

    // Dropdown Behavior Configuration (applies to ALL dropdowns)
    // Controls how all header dropdowns behave (mega menu, language, notification, theme, user)
    'dropdowns' => [
        // When true, dropdowns open on mouse hover (desktop only)
        // When false, dropdowns require click to open
        'openOnHover' => true,

        // What happens when mouse leaves a dropdown:
        // - 'close' = Close immediately when mouse leaves
        // - integer (e.g., 300, 500, 1000) = Close after delay in milliseconds
        // Only applies when openOnHover is true
        'onMouseOut' => 500,

        // Delay in ms before opening dropdown on hover (prevents accidental opens)
        'hoverDelay' => 150,

        // Mobile breakpoint in pixels (below this, hover is disabled)
        'mobileBreakpoint' => 992,
    ],

    // Mega Menu Configuration
    'megamenu' => [
        'enabled' => true,
        'hoverDelay' => 150,
        'closeDelay' => 200,
        'animation' => 'fade',
        'animationDuration' => 200,
        'mobileBreakpoint' => 'lg',
        'mobileStyle' => 'accordion',
        'defaults' => [
            'layout' => 'columns',
            'width' => 'container',
            'columns' => 4,
            'showDescriptions' => true,
            'showIcons' => true,
            'showCategoryIcons' => true,
        ]
    ],

    // =========================================================================
    // MENU ITEMS - Unified configuration for all header items
    // =========================================================================
    'menuItems' => [
        // -----------------------------------------------------------------
        // LEFT ZONE - Main navigation
        // -----------------------------------------------------------------
        [
            'label' => 'Home',
            'url' => ['/site/index'],
            'zone' => 'left',
            'order' => 1,
            'visible' => true,
            'roles' => [],
            'showInFooter' => true,
            'icon' => '',
        ],
        [
            'label' => 'Content',
            'url' => '#',
            'zone' => 'left',
            'order' => 2,
            'visible' => true,
            'roles' => [],
            'showInFooter' => true,
            'icon' => 'fas fa-newspaper',
            'items' => [
                ['label' => 'Blog', 'url' => ['/blog'], 'icon' => 'fas fa-blog'],
                ['label' => 'News', 'url' => ['/news'], 'icon' => 'fas fa-newspaper'],
                ['label' => 'Events', 'url' => ['/events'], 'icon' => 'fas fa-calendar-alt'],
                ['label' => 'FAQ', 'url' => ['/faq'], 'icon' => 'fas fa-question-circle'],
            ]
        ],
        [
            'label' => 'Widgets',
            'url' => '#',
            'zone' => 'left',
            'order' => 2.5,
            'visible' => true,
            'roles' => [],
            'showInFooter' => false,
            'icon' => 'fas fa-puzzle-piece',
            'items' => [
                // UI Components
                ['label' => 'Theme Switcher', 'url' => ['/widget/theme'], 'icon' => 'fas fa-palette'],
                ['label' => 'Language Switcher', 'url' => ['/widget/language'], 'icon' => 'fas fa-globe'],
                ['label' => 'Scroll To Top', 'url' => ['/widget/scroll-to-top'], 'icon' => 'fas fa-arrow-up'],
                '-',
                // Marketing
                ['label' => 'Pricing Tables', 'url' => ['/widget/pricing'], 'icon' => 'fas fa-tags'],
                ['label' => 'Testimonials', 'url' => ['/widget/testimonials'], 'icon' => 'fas fa-quote-left'],
                ['label' => 'Newsletter', 'url' => ['/widget/newsletter'], 'icon' => 'fas fa-envelope'],
                ['label' => 'Share Buttons', 'url' => ['/widget/share-buttons'], 'icon' => 'fas fa-share-alt'],
                ['label' => 'Marketing Pixels', 'url' => ['/widget/pixel'], 'icon' => 'fas fa-chart-line'],
                '-',
                // Content Display
                ['label' => 'Content Widget', 'url' => ['/widget/content'], 'icon' => 'fas fa-newspaper'],
                ['label' => 'Event Widget', 'url' => ['/widget/events'], 'icon' => 'fas fa-calendar-alt'],
                ['label' => 'Attachments', 'url' => ['/widget/attachments'], 'icon' => 'fas fa-paperclip'],
                ['label' => 'Gallery', 'url' => ['/widget/gallery'], 'icon' => 'fas fa-images'],
                '-',
                // Layout
                ['label' => 'Hero Section', 'url' => ['/widget/hero-section'], 'icon' => 'fas fa-star'],
                ['label' => 'Accordion', 'url' => ['/widget/accordion'], 'icon' => 'fas fa-list-ul'],
                ['label' => 'Tabs', 'url' => ['/widget/tabs'], 'icon' => 'fas fa-folder'],
                '-',
                // Interactive & Other
                ['label' => 'Countdown Timer', 'url' => ['/widget/countdown'], 'icon' => 'fas fa-clock'],
                ['label' => 'Section Navigation', 'url' => ['/widget/section-navigation'], 'icon' => 'fas fa-ellipsis-v'],
                ['label' => 'Notifications', 'url' => ['/widget/notifications'], 'icon' => 'fas fa-bell'],
                ['label' => 'Cookie Consent', 'url' => ['/widget/cookie-consent'], 'icon' => 'fas fa-cookie-bite'],
                ['label' => 'Canvas Animations', 'url' => ['/widget/canvas-animations'], 'icon' => 'fas fa-magic'],
                ['label' => 'Seat Map', 'url' => ['/widget/seat-map'], 'icon' => 'fas fa-chair'],
            ]
        ],
        [
            'label' => 'Features',
            'url' => '#',
            'zone' => 'left',
            'order' => 3,
            'visible' => true,
            'roles' => [],
            'showInFooter' => true,
            'icon' => 'fas fa-rocket',
            'type' => 'megamenu',
            'megamenu' => [
                'layout' => 'columns',
                'width' => 'container',
                'sections' => [
                    [
                        'label' => 'Security & Auth',
                        'icon' => 'fas fa-shield-alt',
                        'items' => [
                            [
                                'label' => 'Authentication & RBAC',
                                'url' => ['/site/feature', 'id' => 'auth'],
                                'icon' => 'fas fa-shield-alt',
                                'description' => 'Database-backed roles and permissions'
                            ],
                            [
                                'label' => 'Login Security',
                                'url' => ['/site/feature', 'id' => 'login-security'],
                                'icon' => 'fas fa-lock',
                                'description' => 'Brute-force protection and lockout'
                            ],
                            [
                                'label' => 'OAuth Social Login',
                                'url' => ['/site/feature', 'id' => 'oauth'],
                                'icon' => 'fab fa-google',
                                'description' => 'Google, GitHub, Facebook login'
                            ],
                        ]
                    ],
                    [
                        'label' => 'UI/UX',
                        'icon' => 'fas fa-palette',
                        'items' => [
                            [
                                'label' => 'Theme System',
                                'url' => ['/site/feature', 'id' => 'theme'],
                                'icon' => 'fas fa-palette',
                                'description' => 'Light/Dark/System theme switching'
                            ],
                            [
                                'label' => 'Multi-Language',
                                'url' => ['/site/feature', 'id' => 'translations'],
                                'icon' => 'fas fa-language',
                                'description' => 'Database translations with AI support'
                            ],
                            [
                                'label' => 'Canvas Animations',
                                'url' => ['/site/feature', 'id' => 'animations'],
                                'icon' => 'fas fa-magic',
                                'description' => 'Background visual effects'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Content',
                        'icon' => 'fas fa-file-alt',
                        'items' => [
                            [
                                'label' => 'Content Management',
                                'url' => ['/site/feature', 'id' => 'content'],
                                'icon' => 'fas fa-file-alt',
                                'description' => 'Blog, pages, articles, FAQ'
                            ],
                            [
                                'label' => 'Event Management',
                                'url' => ['/site/feature', 'id' => 'events'],
                                'icon' => 'fas fa-calendar-alt',
                                'description' => 'Events with tickets and registration'
                            ],
                            [
                                'label' => 'Gallery System',
                                'url' => ['/site/feature', 'id' => 'gallery'],
                                'icon' => 'fas fa-images',
                                'description' => 'Image & video galleries with lightbox'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Widgets',
                        'icon' => 'fas fa-th-large',
                        'items' => [
                            [
                                'label' => 'Testimonials',
                                'url' => ['/site/feature', 'id' => 'testimonials'],
                                'icon' => 'fas fa-quote-left',
                                'description' => 'Customer reviews and ratings'
                            ],
                            [
                                'label' => 'Pricing Tables',
                                'url' => ['/site/feature', 'id' => 'pricing'],
                                'icon' => 'fas fa-tags',
                                'description' => 'Service pricing with features'
                            ],
                            [
                                'label' => 'Cookie Consent',
                                'url' => ['/site/feature', 'id' => 'cookie-consent'],
                                'icon' => 'fas fa-cookie-bite',
                                'description' => 'GDPR-compliant consent banner'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Marketing',
                        'icon' => 'fas fa-bullhorn',
                        'items' => [
                            [
                                'label' => 'Marketing Pixels',
                                'url' => ['/site/feature', 'id' => 'pixels'],
                                'icon' => 'fas fa-chart-line',
                                'description' => 'Tracking pixels with GDPR compliance'
                            ],
                            [
                                'label' => 'Email Tracking',
                                'url' => ['/site/feature', 'id' => 'email-tracking'],
                                'icon' => 'fas fa-envelope-open',
                                'description' => 'Track email opens and clicks'
                            ],
                            [
                                'label' => 'Email Campaigns',
                                'url' => ['/site/feature', 'id' => 'campaigns'],
                                'icon' => 'fas fa-paper-plane',
                                'description' => 'Bulk email with templates & analytics'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Business',
                        'icon' => 'fas fa-briefcase',
                        'items' => [
                            [
                                'label' => 'Organizations (SaaS)',
                                'url' => ['/site/feature', 'id' => 'organizations'],
                                'icon' => 'fas fa-building',
                                'description' => 'Multi-tenant architecture'
                            ],
                            [
                                'label' => 'Payment Processing',
                                'url' => ['/site/feature', 'id' => 'payments'],
                                'icon' => 'fas fa-credit-card',
                                'description' => 'Stripe and PayPal integration'
                            ],
                            [
                                'label' => 'E-Commerce Shop',
                                'url' => ['/site/feature', 'id' => 'shop'],
                                'icon' => 'fas fa-shopping-cart',
                                'description' => 'Products, orders, coupons',
                                'badge' => 'New',
                                'badgeClass' => 'bg-success'
                            ],
                            [
                                'label' => 'Invoicing & Billing',
                                'url' => ['/site/feature', 'id' => 'invoicing'],
                                'icon' => 'fas fa-file-invoice-dollar',
                                'description' => 'Invoices and subscriptions'
                            ],
                            [
                                'label' => 'Booking/Appointments',
                                'url' => ['/site/feature', 'id' => 'booking'],
                                'icon' => 'fas fa-calendar-check',
                                'description' => 'Service booking with availability'
                            ],
                            [
                                'label' => 'CRM',
                                'url' => ['/site/feature', 'id' => 'crm'],
                                'icon' => 'fas fa-users',
                                'description' => 'Contacts, leads, deals pipeline'
                            ],
                            [
                                'label' => 'Community System',
                                'url' => ['/site/feature', 'id' => 'community'],
                                'icon' => 'fas fa-comments',
                                'description' => 'Discussion forums and messaging'
                            ],
                            [
                                'label' => 'Affiliate/Referral',
                                'url' => ['/site/feature', 'id' => 'affiliates'],
                                'icon' => 'fas fa-link',
                                'description' => 'Referral tracking and commissions'
                            ],
                        ]
                    ],
                    [
                        'label' => 'System',
                        'icon' => 'fas fa-cog',
                        'items' => [
                            [
                                'label' => 'AI ChatBot',
                                'url' => ['/site/feature', 'id' => 'chatbot'],
                                'icon' => 'fas fa-robot',
                                'description' => 'OpenAI & Anthropic with streaming',
                                'badge' => 'AI',
                                'badgeClass' => 'badge-primary-brand'
                            ],
                            [
                                'label' => 'Custom Fields (Variables)',
                                'url' => ['/site/feature', 'id' => 'variables'],
                                'icon' => 'fas fa-sliders-h',
                                'description' => 'Extensible metadata for any entity'
                            ],
                            [
                                'label' => 'Notifications',
                                'url' => ['/site/feature', 'id' => 'notifications'],
                                'icon' => 'fas fa-bell',
                                'description' => 'In-app user notifications'
                            ],
                            [
                                'label' => 'File Manager',
                                'url' => ['/site/feature', 'id' => 'files'],
                                'icon' => 'fas fa-folder-open',
                                'description' => 'File uploads and management'
                            ],
                            [
                                'label' => 'Activity Logs',
                                'url' => ['/site/feature', 'id' => 'activity-log'],
                                'icon' => 'fas fa-history',
                                'description' => 'Audit trail and user actions'
                            ],
                            [
                                'label' => 'System Settings',
                                'url' => ['/site/feature', 'id' => 'settings'],
                                'icon' => 'fas fa-cog',
                                'description' => 'Database-backed configuration'
                            ],
                            [
                                'label' => 'Maintenance Mode',
                                'url' => ['/site/feature', 'id' => 'maintenance'],
                                'icon' => 'fas fa-tools',
                                'description' => 'Scheduled downtime handling'
                            ],
                            [
                                'label' => 'Flash Messages',
                                'url' => ['/site/feature', 'id' => 'flash-messages'],
                                'icon' => 'fas fa-comment-alt',
                                'description' => 'User feedback notifications'
                            ],
                        ]
                    ],
                ],
                'featured' => [
                    'enabled' => true,
                    'position' => 'right',
                    'title' => 'Highlighted',
                    'items' => [
                        [
                            'label' => 'E-Commerce Shop',
                            'url' => ['/site/feature', 'id' => 'shop'],
                            'icon' => 'fas fa-shopping-cart',
                            'description' => 'Complete shop with products, variants, orders, and coupons',
                            'badge' => 'Popular',
                            'badgeClass' => 'bg-warning text-dark'
                        ],
                        [
                            'label' => 'AI ChatBot',
                            'url' => ['/site/feature', 'id' => 'chatbot'],
                            'icon' => 'fas fa-robot',
                            'description' => 'Multi-provider AI with streaming responses',
                            'badge' => 'AI',
                            'badgeClass' => 'badge-primary-brand'
                        ],
                    ],
                    'cta' => [
                        'enabled' => true,
                        'title' => 'Ready to Build?',
                        'description' => 'Get your project up and running in minutes.',
                        'buttonLabel' => 'Get Started',
                        'buttonUrl' => ['/site/contact'],
                        'buttonClass' => 'btn-brand-primary'
                    ]
                ],
                'footer' => [
                    'enabled' => true,
                    'links' => [
                        ['label' => 'View All Features', 'url' => ['/site/features'], 'icon' => 'fas fa-th-large'],
                        ['label' => 'Documentation', 'url' => ['/site/about'], 'icon' => 'fas fa-book'],
                    ]
                ]
            ],
            'items' => [
                // Security & Auth
                ['label' => 'Authentication & RBAC', 'url' => ['/site/feature', 'id' => 'auth'], 'icon' => 'fas fa-shield-alt'],
                ['label' => 'Login Security', 'url' => ['/site/feature', 'id' => 'login-security'], 'icon' => 'fas fa-lock'],
                ['label' => 'OAuth Social Login', 'url' => ['/site/feature', 'id' => 'oauth'], 'icon' => 'fab fa-google'],
                // UI/UX
                ['label' => 'Theme System', 'url' => ['/site/feature', 'id' => 'theme'], 'icon' => 'fas fa-palette'],
                ['label' => 'Multi-Language', 'url' => ['/site/feature', 'id' => 'translations'], 'icon' => 'fas fa-language'],
                ['label' => 'Canvas Animations', 'url' => ['/site/feature', 'id' => 'animations'], 'icon' => 'fas fa-magic'],
                // Content
                ['label' => 'Content Management', 'url' => ['/site/feature', 'id' => 'content'], 'icon' => 'fas fa-file-alt'],
                ['label' => 'Event Management', 'url' => ['/site/feature', 'id' => 'events'], 'icon' => 'fas fa-calendar-alt'],
                ['label' => 'Gallery System', 'url' => ['/site/feature', 'id' => 'gallery'], 'icon' => 'fas fa-images'],
                // Widgets
                ['label' => 'Testimonials', 'url' => ['/site/feature', 'id' => 'testimonials'], 'icon' => 'fas fa-quote-left'],
                ['label' => 'Pricing Tables', 'url' => ['/site/feature', 'id' => 'pricing'], 'icon' => 'fas fa-tags'],
                ['label' => 'Cookie Consent', 'url' => ['/site/feature', 'id' => 'cookie-consent'], 'icon' => 'fas fa-cookie-bite'],
                // Marketing
                ['label' => 'Marketing Pixels', 'url' => ['/site/feature', 'id' => 'pixels'], 'icon' => 'fas fa-chart-line'],
                ['label' => 'Email Tracking', 'url' => ['/site/feature', 'id' => 'email-tracking'], 'icon' => 'fas fa-envelope-open'],
                ['label' => 'Email Campaigns', 'url' => ['/site/feature', 'id' => 'campaigns'], 'icon' => 'fas fa-paper-plane'],
                // Business
                ['label' => 'Organizations (SaaS)', 'url' => ['/site/feature', 'id' => 'organizations'], 'icon' => 'fas fa-building'],
                ['label' => 'Payment Processing', 'url' => ['/site/feature', 'id' => 'payments'], 'icon' => 'fas fa-credit-card'],
                ['label' => 'E-Commerce Shop', 'url' => ['/site/feature', 'id' => 'shop'], 'icon' => 'fas fa-shopping-cart'],
                ['label' => 'Invoicing & Billing', 'url' => ['/site/feature', 'id' => 'invoicing'], 'icon' => 'fas fa-file-invoice-dollar'],
                ['label' => 'Booking/Appointments', 'url' => ['/site/feature', 'id' => 'booking'], 'icon' => 'fas fa-calendar-check'],
                ['label' => 'CRM', 'url' => ['/site/feature', 'id' => 'crm'], 'icon' => 'fas fa-users'],
                ['label' => 'Community System', 'url' => ['/site/feature', 'id' => 'community'], 'icon' => 'fas fa-comments'],
                ['label' => 'Affiliate/Referral', 'url' => ['/site/feature', 'id' => 'affiliates'], 'icon' => 'fas fa-link'],
                // System
                ['label' => 'AI ChatBot', 'url' => ['/site/feature', 'id' => 'chatbot'], 'icon' => 'fas fa-robot'],
                ['label' => 'Custom Fields (Variables)', 'url' => ['/site/feature', 'id' => 'variables'], 'icon' => 'fas fa-sliders-h'],
                ['label' => 'Notifications', 'url' => ['/site/feature', 'id' => 'notifications'], 'icon' => 'fas fa-bell'],
                ['label' => 'File Manager', 'url' => ['/site/feature', 'id' => 'files'], 'icon' => 'fas fa-folder-open'],
                ['label' => 'Activity Logs', 'url' => ['/site/feature', 'id' => 'activity-log'], 'icon' => 'fas fa-history'],
                ['label' => 'System Settings', 'url' => ['/site/feature', 'id' => 'settings'], 'icon' => 'fas fa-cog'],
                ['label' => 'Maintenance Mode', 'url' => ['/site/feature', 'id' => 'maintenance'], 'icon' => 'fas fa-tools'],
                ['label' => 'Flash Messages', 'url' => ['/site/feature', 'id' => 'flash-messages'], 'icon' => 'fas fa-comment-alt'],
            ]
        ],
        [
            'label' => 'Graphics',
            'url' => '#',
            'zone' => 'left',
            'order' => 4,
            'visible' => true,
            'roles' => [],
            'showInFooter' => false,
            'icon' => 'fas fa-palette',
            'items' => [
                ['label' => 'CSS Animations', 'url' => ['/site/animations'], 'icon' => 'fas fa-magic'],
                ['label' => 'Background Image', 'url' => ['/site/bg-image'], 'icon' => 'fas fa-image'],
                ['label' => 'Background Video', 'url' => ['/site/bg-video'], 'icon' => 'fas fa-video'],
            ]
        ],
        [
            'label' => 'Docs',
            'url' => ['/site/about'],
            'zone' => 'left',
            'order' => 5,
            'visible' => false, // Hidden from header, shown in footer only
            'roles' => [],
            'showInFooter' => true,
            'icon' => 'fas fa-book',
        ],
        [
            'label' => 'Get Started',
            'url' => ['/site/contact'],
            'zone' => 'left',
            'order' => 6,
            'visible' => false, // Hidden from header, shown in footer only
            'roles' => [],
            'showInFooter' => true,
            'icon' => 'fas fa-play',
        ],

        // -----------------------------------------------------------------
        // RIGHT ZONE - Widgets and secondary items
        // -----------------------------------------------------------------

        // Language Switcher Widget
        // Displays when translations feature is enabled
        [
            'type' => 'language',
            'zone' => 'right',
            'order' => 1,
            'enabled' => true,
            'config' => [
                // Layout options: flag, name, code, flag+name, flag+code, name+code, flag+name+code
                'layout' => 'name',
            ],
        ],

        // Theme Switcher Widget
        // Displays when themeSwitching feature is enabled
        [
            'type' => 'theme',
            'zone' => 'right',
            'order' => 4,
            'enabled' => true,
            'config' => [
                'showLabels' => false,
            ],
        ],

        // Notification Bell Widget
        // Displays for authenticated users when notifications feature is enabled
        [
            'type' => 'notification',
            'zone' => 'right',
            'order' => 2,
            'visible' => true,
        ],

        // User Menu Widget
        // Shows login for guests, user dropdown for authenticated users
        [
            'type' => 'user',
            'zone' => 'right',
            'order' => 3,
        ],
    ],

    // // =========================================================================
    // // LEGACY WIDGETS SECTION (Deprecated)
    // // =========================================================================
    // // This section is kept for backward compatibility.
    // // New implementations should use widget items in menuItems array above.
    // // If widgets are defined here but not in menuItems, they will be auto-merged.
    // 'widgets' => [
    //     'language' => [
    //         'enabled' => true,
    //         'feature' => 'translations',
    //         'position' => 'right'
    //     ],
    //     'theme' => [
    //         'enabled' => true,
    //         'feature' => 'themeSwitching',
    //         'position' => 'right'
    //     ],
    //     'notifications' => [
    //         'enabled' => true,
    //         'feature' => 'notifications',
    //         'position' => 'right'
    //     ],
    //     'user' => [
    //         'enabled' => true,
    //         'feature' => null,
    //         'position' => 'right',
    //     ]
    // ]
];
