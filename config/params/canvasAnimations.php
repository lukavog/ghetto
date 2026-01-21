<?php
/**
 * Canvas Animations Configuration (Three.js + Static Backgrounds)
 * Part of params.php - see main file for DB override legend
 *
 * Background system supporting Three.js WebGL animations, static images,
 * and video backgrounds with per-page configuration.
 *
 * BACKGROUND TYPES:
 *   - animation : Three.js WebGL canvas animations (default)
 *   - image     : Fixed background image (supports JPG, PNG, GIF, WebP)
 *   - video     : Background video with poster fallback
 *
 * AVAILABLE ANIMATIONS (when type = 'animation'):
 *   - cubes     : Rotating transparent cubes (default)
 *   - particles : Floating particle field
 *   - waves     : Animated wireframe wave mesh
 *   - stars     : Starfield with depth movement (warp effect)
 *   - geometric : Rotating wireframe polyhedra (icosahedron, octahedron, etc.)
 *   - network   : Connected nodes with dynamic lines
 *
 * All backgrounds are:
 *   - Fixed position (stay in place when scrolling)
 *   - Responsive (handle window resize)
 *   - Subtle/minimal (designed as background decoration)
 *   - Configurable per-page with optional overlay
 */

return [
    'enabled' => true,

    // --------------------------------------------------------
    // Global/default settings (fallback if no page-specific config)
    // --------------------------------------------------------
    'default' => [
        'canvasId' => 'background-canvas',
        'customClass' => '',
        'enabled' => true,

        // Background type: 'animation', 'image', or 'video'
        'type' => 'animation',

        // ---- IMAGE background options ----
        // Used when type = 'image' (supports JPG, PNG, GIF, WebP)
        // THEME-AWARE: 'src' can be a string OR an array with 'light'/'dark' keys
        'image' => [
            // Single image (same for all themes):
            // 'src' => '@web/images/backgrounds/bird.jpg',

            // Theme-specific images:
            'src' => [
                'light' => '@web/images/backgrounds/bird.jpg',
                'dark' => '@web/images/backgrounds/bird.jpg',
            ],

            'position' => 'center center',  // CSS background-position
            'size' => 'cover',              // cover, contain, auto
            'repeat' => 'no-repeat',        // repeat, no-repeat, repeat-x, repeat-y
            'fixed' => true,                // Fixed on scroll (parallax effect)
            'overlay' => '',                // Optional overlay color (e.g., 'rgba(0,0,0,0.3)')
        ],

        // ---- VIDEO background options ----
        // Used when type = 'video'
        // THEME-AWARE: 'src' and 'poster' can be strings OR arrays with 'light'/'dark' keys
        'video' => [
            // Single video (same for all themes):
            // 'src' => '@web/videos/spaceship.mp4',
            // 'poster' => '@web/images/backgrounds/bird.jpg',

            // Theme-specific videos:
            'src' => [
                'light' => '@web/videos/spaceship.mp4',
                'dark' => '@web/videos/spaceship.mp4',
            ],
            'poster' => [
                'light' => '@web/images/backgrounds/bird.jpg',
                'dark' => '@web/images/backgrounds/bird.jpg',
            ],

            'loop' => true,                 // Loop video playback
            'muted' => true,                // Mute audio (required for autoplay)
            'autoplay' => true,             // Start playing automatically
            'playsinline' => true,          // Play inline on mobile
            'overlay' => '',                // Optional overlay color
            'mobileDisabled' => false,      // Show poster image on mobile instead of video
        ],

        // ---- ANIMATION settings (Three.js) ----
        // Used when type = 'animation'
        'threeJS' => [
            'animation' => 'particles',  // Default animation type

            // Camera settings (applies to all animations)
            'camera' => [
                'fov' => 75,
                'position' => ['z' => 5]
            ],

            // ---- CUBES animation options ----
            'cubeCount' => 3,        // Number of cubes (1-10)
            'cubeSize' => 1,         // Size of each cube
            'opacity' => 0.4,        // Transparency (0.1-1.0, lower = more subtle)
            'speed' => 0.003,        // Rotation speed (0.001-0.01)

            // ---- PARTICLES animation options ----
            'particleCount' => 800,  // Number of particles (100-2000)
            'particleSize' => 0.015, // Particle size (0.005-0.05)
            'spread' => 15,          // Spread area (5-30)
            // 'speed' => 0.0003,    // Movement speed (shared key)

            // ---- WAVES animation options ----
            'segments' => 50,        // Grid segments (20-100, higher = smoother)
            'waveHeight' => 0.3,     // Wave amplitude (0.1-1.0)
            'waveSpeed' => 0.02,     // Wave speed (0.01-0.05)

            // ---- STARS animation options ----
            'starCount' => 1000,     // Number of stars (100-3000)
            'depth' => 50,           // Field depth (20-100)
            // 'speed' => 0.05,      // Star movement speed (shared key)

            // ---- GEOMETRIC animation options ----
            'shapeCount' => 5,       // Number of shapes (3-8)
            // 'opacity' => 0.25,    // Wireframe opacity (shared key)
            // 'speed' => 0.002,     // Rotation speed (shared key)

            // ---- NETWORK animation options ----
            'nodeCount' => 30,       // Number of nodes (10-50)
            'connectionDistance' => 3, // Max distance for connections (2-5)
            // 'spread' => 8,        // Node spread area (shared key)
            // 'speed' => 0.002,     // Node movement speed (shared key)
        ],
    ],

    // --------------------------------------------------------
    // Page-specific configurations (by route)
    // --------------------------------------------------------
    // Each page can have its own animation type and settings.
    // Settings are merged with defaults (page settings override).
    //
    'pages' => [
        // Home page - Fixed background image (theme-aware)
        'site/index' => [
            'enabled' => true,
            'type' => 'animation',
            'image' => [
                // Theme-specific images:
                'src' => [
                    'light' => '@web/images/backgrounds/bird.jpg',
                    'dark' => '@web/images/backgrounds/bird.jpg',
                ],
                'position' => 'center center',
                'size' => 'cover',
                'fixed' => true,
                'overlay' => 'rgba(0,0,0,0.3)',
            ],
        ],

        // About page - Background video (theme-aware)
        'site/about' => [
            'enabled' => true,
            'type' => 'animation',
            'video' => [
                // Theme-specific videos:
                'src' => [
                    'light' => '@web/videos/spaceship.mp4',
                    'dark' => '@web/videos/spaceship.mp4',
                ],
                'poster' => [
                    'light' => '@web/images/backgrounds/bird.jpg',
                    'dark' => '@web/images/backgrounds/bird.jpg',
                ],
                'loop' => true,
                'muted' => true,
                'autoplay' => true,
                'overlay' => 'rgba(0,0,0,0.4)',
                'mobileDisabled' => false,
            ],
        ],

        // Contact page - Network connections (tech feel)
        'site/contact' => [
            'enabled' => true,
            'type' => 'animation',
            'image' => [
                'src' => [
                    'light' => '@web/images/backgrounds/bird.jpg',
                    'dark' => '@web/images/backgrounds/bird.jpg',
                ],
                'position' => 'center center',
                'size' => 'cover',
                'fixed' => true,
                'overlay' => 'rgba(0,0,0,0.3)',
            ],
            // 'type' => 'animation',
            // 'threeJS' => [
            //     'animation' => 'network',
            //     'nodeCount' => 25,
            //     'connectionDistance' => 2.5,
            // ],
        ],

        // Login page - Stars (space theme)
        'site/login' => [
            'enabled' => true,
            'threeJS' => [
                'animation' => 'stars',
                'starCount' => 800,
                'depth' => 40,
                'speed' => 0.03,
            ],
        ],

        // Signup page - Geometric shapes
        'site/signup' => [
            'enabled' => true,
            'threeJS' => [
                'animation' => 'geometric',
                'shapeCount' => 4,
                'opacity' => 0.2,
                'speed' => 0.0015,
            ],
        ],

        // Background Image Demo page
        'site/bg-image' => [
            'enabled' => true,
            'type' => 'image',
            'image' => [
                'src' => [
                    'light' => '@web/images/backgrounds/background-1.jpg',
                    'dark' => '@web/images/backgrounds/background-2.jpg',
                ],
                'position' => 'center center',
                'size' => 'cover',
                'fixed' => true,
                'overlay' => 'rgba(0,0,0,0.3)',
            ],
        ],

        // Background Video Demo page
        'site/bg-video' => [
            'enabled' => true,
            'type' => 'video',
            'video' => [
                'src' => '@web/videos/spaceship.mp4',
                'poster' => '@web/images/backgrounds/background-1.jpg',
                'loop' => true,
                'muted' => true,
                'autoplay' => true,
                'overlay' => 'rgba(0,0,0,0.4)',
                'mobileDisabled' => false,
            ],
        ],

        // --------------------------------------------------------
        // Example: Static image background (single or theme-aware)
        // --------------------------------------------------------
        // 'site/landing' => [
        //     'enabled' => true,
        //     'type' => 'image',
        //     'image' => [
        //         // Single image:
        //         // 'src' => '@web/images/backgrounds/hero.jpg',
        //
        //         // Theme-aware:
        //         // 'src' => [
        //         //     'light' => '@web/images/backgrounds/hero-light.jpg',
        //         //     'dark' => '@web/images/backgrounds/hero-dark.jpg',
        //         // ],
        //         'position' => 'center center',
        //         'size' => 'cover',
        //         'fixed' => true,
        //         'overlay' => 'rgba(0,0,0,0.3)',  // Dark overlay for readability
        //     ],
        // ],

        // --------------------------------------------------------
        // Example: Video background (single or theme-aware)
        // --------------------------------------------------------
        // 'site/promo' => [
        //     'enabled' => true,
        //     'type' => 'video',
        //     'video' => [
        //         // Single video:
        //         // 'src' => '@web/videos/background.mp4',
        //         // 'poster' => '@web/images/video-poster.jpg',
        //
        //         // Theme-aware:
        //         // 'src' => [
        //         //     'light' => '@web/videos/background-light.mp4',
        //         //     'dark' => '@web/videos/background-dark.mp4',
        //         // ],
        //         // 'poster' => [
        //         //     'light' => '@web/images/poster-light.jpg',
        //         //     'dark' => '@web/images/poster-dark.jpg',
        //         // ],
        //         'loop' => true,
        //         'muted' => true,
        //         'overlay' => 'rgba(0,0,0,0.4)',
        //         'mobileDisabled' => true,  // Show poster on mobile
        //     ],
        // ],

        // --------------------------------------------------------
        // Example: Animated GIF background
        // --------------------------------------------------------
        // 'site/fun' => [
        //     'enabled' => true,
        //     'type' => 'image',
        //     'image' => [
        //         'src' => '@web/images/backgrounds/animated.gif',
        //         'size' => 'cover',
        //         'fixed' => true,
        //     ],
        // ],
    ],

    // --------------------------------------------------------
    // Route patterns (wildcard matching)
    // --------------------------------------------------------
    // Use * for wildcard matching. Patterns are checked after
    // exact page matches. First matching pattern wins.
    //
    'patterns' => [
        // Disable on all admin pages
        'admin/*' => [
            'enabled' => false,
        ],

        // Disable on user profile/settings
        // 'user/*' => [
        //     'enabled' => false,
        // ],

        // Blog posts - stars animation
        // 'blog/*' => [
        //     'enabled' => true,
        //     'threeJS' => [
        //         'animation' => 'stars',
        //         'starCount' => 500,
        //         'speed' => 0.02,
        //     ],
        // ],
    ],
];
