<?php

namespace app\helpers;

use Yii;
use yii\web\View;

/**
 * AnimationHelper - Unified interface for CSS animation libraries
 *
 * Supports: animate.css, hover.css, magic.css, AOS, CSShake
 *
 * Usage Examples:
 * ```php
 * // Animate.css - entrance animation
 * Html::tag('div', 'Welcome!', [
 *     'class' => 'hero ' . AnimationHelper::animate('fadeInUp', ['delay' => '1s']),
 * ]);
 *
 * // Hover.css - button effect
 * Html::a('Button', $url, [
 *     'class' => 'btn ' . AnimationHelper::hover('grow'),
 * ]);
 *
 * // Magic.css - special effect
 * Html::tag('div', 'Magic!', ['class' => AnimationHelper::magic('puffIn')]);
 *
 * // AOS - scroll animation (returns data attributes)
 * Html::tag('section', $content, array_merge(
 *     ['class' => 'card'],
 *     AnimationHelper::aos('fade-up', ['delay' => 200])
 * ));
 *
 * // CSShake - shake effect
 * Html::tag('div', 'Error!', [
 *     'class' => 'alert ' . AnimationHelper::shake('horizontal'),
 * ]);
 *
 * // Random animation
 * Html::tag('div', $content, [
 *     'class' => AnimationHelper::random('animate', 'entrances'),
 * ]);
 * ```
 */
class AnimationHelper
{
    // =========================================================================
    // ANIMATION REGISTRIES
    // =========================================================================

    /**
     * Animate.css animations organized by category
     */
    const ANIMATE_CSS = [
        'attention' => [
            'bounce', 'flash', 'pulse', 'rubberBand', 'shakeX', 'shakeY',
            'headShake', 'swing', 'tada', 'wobble', 'jello', 'heartBeat',
        ],
        'entrances' => [
            'backInDown', 'backInLeft', 'backInRight', 'backInUp',
            'bounceIn', 'bounceInDown', 'bounceInLeft', 'bounceInRight', 'bounceInUp',
            'fadeIn', 'fadeInDown', 'fadeInDownBig', 'fadeInLeft', 'fadeInLeftBig',
            'fadeInRight', 'fadeInRightBig', 'fadeInUp', 'fadeInUpBig',
            'fadeInTopLeft', 'fadeInTopRight', 'fadeInBottomLeft', 'fadeInBottomRight',
            'flipInX', 'flipInY',
            'lightSpeedInRight', 'lightSpeedInLeft',
            'rotateIn', 'rotateInDownLeft', 'rotateInDownRight', 'rotateInUpLeft', 'rotateInUpRight',
            'jackInTheBox', 'rollIn',
            'zoomIn', 'zoomInDown', 'zoomInLeft', 'zoomInRight', 'zoomInUp',
            'slideInDown', 'slideInLeft', 'slideInRight', 'slideInUp',
        ],
        'exits' => [
            'backOutDown', 'backOutLeft', 'backOutRight', 'backOutUp',
            'bounceOut', 'bounceOutDown', 'bounceOutLeft', 'bounceOutRight', 'bounceOutUp',
            'fadeOut', 'fadeOutDown', 'fadeOutDownBig', 'fadeOutLeft', 'fadeOutLeftBig',
            'fadeOutRight', 'fadeOutRightBig', 'fadeOutUp', 'fadeOutUpBig',
            'fadeOutTopLeft', 'fadeOutTopRight', 'fadeOutBottomRight', 'fadeOutBottomLeft',
            'flipOutX', 'flipOutY',
            'lightSpeedOutRight', 'lightSpeedOutLeft',
            'rotateOut', 'rotateOutDownLeft', 'rotateOutDownRight', 'rotateOutUpLeft', 'rotateOutUpRight',
            'hinge', 'rollOut',
            'zoomOut', 'zoomOutDown', 'zoomOutLeft', 'zoomOutRight', 'zoomOutUp',
            'slideOutDown', 'slideOutLeft', 'slideOutRight', 'slideOutUp',
        ],
    ];

    /**
     * Magic.css animations organized by category
     */
    const MAGIC_CSS = [
        'magic' => ['magic', 'twisterInDown', 'twisterInUp', 'swap'],
        'bling' => ['puffIn', 'puffOut', 'vanishIn', 'vanishOut'],
        'static' => [
            'openDownLeft', 'openDownRight', 'openUpLeft', 'openUpRight',
            'openDownLeftReturn', 'openDownRightReturn', 'openUpLeftReturn', 'openUpRightReturn',
        ],
        'staticOut' => [
            'openDownLeftOut', 'openDownRightOut', 'openUpLeftOut', 'openUpRightOut',
        ],
        'perspective' => [
            'perspectiveDown', 'perspectiveUp', 'perspectiveLeft', 'perspectiveRight',
            'perspectiveDownReturn', 'perspectiveUpReturn', 'perspectiveLeftReturn', 'perspectiveRightReturn',
        ],
        'rotate' => ['rotateDown', 'rotateUp', 'rotateLeft', 'rotateRight'],
        'slide' => [
            'slideDown', 'slideUp', 'slideLeft', 'slideRight',
            'slideDownReturn', 'slideUpReturn', 'slideLeftReturn', 'slideRightReturn',
        ],
        'math' => ['swashOut', 'swashIn', 'foolishOut', 'foolishIn', 'holeOut'],
        'tin' => [
            'tinRightOut', 'tinLeftOut', 'tinUpOut', 'tinDownOut',
            'tinRightIn', 'tinLeftIn', 'tinUpIn', 'tinDownIn',
        ],
        'bomb' => ['bombRightOut', 'bombLeftOut'],
        'boing' => ['boingInUp', 'boingOutDown'],
        'space' => [
            'spaceOutUp', 'spaceOutRight', 'spaceOutDown', 'spaceOutLeft',
            'spaceInUp', 'spaceInRight', 'spaceInDown', 'spaceInLeft',
        ],
    ];

    /**
     * Hover.css effects organized by category
     */
    const HOVER_CSS = [
        '2d' => [
            'grow', 'shrink', 'pulse', 'pulse-grow', 'pulse-shrink', 'push', 'pop',
            'bounce-in', 'bounce-out', 'rotate', 'grow-rotate', 'float', 'sink',
            'bob', 'hang', 'skew', 'skew-forward', 'skew-backward',
            'wobble-horizontal', 'wobble-vertical', 'wobble-to-bottom-right',
            'wobble-to-top-right', 'wobble-top', 'wobble-bottom', 'wobble-skew',
            'buzz', 'buzz-out', 'forward', 'backward',
        ],
        'background' => [
            'fade', 'back-pulse', 'sweep-to-right', 'sweep-to-left',
            'sweep-to-bottom', 'sweep-to-top', 'bounce-to-right', 'bounce-to-left',
            'bounce-to-bottom', 'bounce-to-top', 'radial-out', 'radial-in',
            'rectangle-in', 'rectangle-out', 'shutter-in-horizontal',
            'shutter-out-horizontal', 'shutter-in-vertical', 'shutter-out-vertical',
        ],
        'border' => [
            'border-fade', 'hollow', 'trim', 'ripple-out', 'ripple-in',
            'outline-out', 'outline-in', 'round-corners', 'underline-from-left',
            'underline-from-center', 'underline-from-right', 'overline-from-left',
            'overline-from-center', 'overline-from-right', 'reveal',
            'underline-reveal', 'overline-reveal',
        ],
        'shadow' => [
            'shadow', 'grow-shadow', 'float-shadow', 'glow', 'shadow-radial',
            'box-shadow-outset', 'box-shadow-inset',
        ],
        'speech' => ['bubble-top', 'bubble-right', 'bubble-bottom', 'bubble-left', 'bubble-float-top', 'bubble-float-right', 'bubble-float-bottom', 'bubble-float-left'],
        'icon' => [
            'icon-back', 'icon-forward', 'icon-down', 'icon-up', 'icon-spin',
            'icon-drop', 'icon-fade', 'icon-float-away', 'icon-sink-away',
            'icon-grow', 'icon-shrink', 'icon-pulse', 'icon-pulse-grow',
            'icon-pulse-shrink', 'icon-push', 'icon-pop', 'icon-bounce',
            'icon-rotate', 'icon-grow-rotate', 'icon-float', 'icon-sink',
            'icon-bob', 'icon-hang', 'icon-wobble-horizontal', 'icon-wobble-vertical',
            'icon-buzz', 'icon-buzz-out',
        ],
        'curls' => ['curl-top-left', 'curl-top-right', 'curl-bottom-right', 'curl-bottom-left'],
    ];

    /**
     * AOS (Animate on Scroll) animations organized by category
     */
    const AOS = [
        'fade' => [
            'fade', 'fade-up', 'fade-down', 'fade-left', 'fade-right',
            'fade-up-right', 'fade-up-left', 'fade-down-right', 'fade-down-left',
        ],
        'flip' => ['flip-up', 'flip-down', 'flip-left', 'flip-right'],
        'slide' => ['slide-up', 'slide-down', 'slide-left', 'slide-right'],
        'zoom' => [
            'zoom-in', 'zoom-in-up', 'zoom-in-down', 'zoom-in-left', 'zoom-in-right',
            'zoom-out', 'zoom-out-up', 'zoom-out-down', 'zoom-out-left', 'zoom-out-right',
        ],
    ];

    /**
     * CSShake animations organized by category
     */
    const CSSHAKE = [
        'basic' => ['shake', 'shake-hard', 'shake-slow', 'shake-little', 'shake-chunk'],
        'directional' => ['shake-horizontal', 'shake-vertical', 'shake-rotate'],
        'special' => ['shake-opacity', 'shake-crazy'],
    ];

    /**
     * Local asset file paths relative to @web
     */
    const ASSET_FILES = [
        'animate' => [
            'css' => 'css/animations/animate.min.css',
        ],
        'hover' => [
            'css' => 'css/animations/hover.min.css',
        ],
        'magic' => [
            'css' => 'css/animations/magic.min.css',
        ],
        'aos' => [
            'css' => 'css/animations/aos.css',
            'js' => 'css/animations/aos.js',
        ],
        'shake' => [
            'css' => 'css/animations/csshake.min.css',
        ],
    ];

    // =========================================================================
    // LIBRARY-SPECIFIC METHODS
    // =========================================================================

    /**
     * Generate animate.css class string
     *
     * @param string $animation Animation name (e.g., 'fadeIn', 'bounceOut')
     * @param array $options Optional settings:
     *   - delay: '1s', '2s', '3s', '4s', '5s'
     *   - duration: 'slow' (2s), 'slower' (3s), 'fast' (800ms), 'faster' (500ms)
     *   - repeat: 1, 2, 3, or 'infinite'
     * @return string CSS class string
     *
     * Example:
     * ```php
     * AnimationHelper::animate('fadeIn', ['delay' => '1s', 'duration' => 'slow'])
     * // Returns: 'animate__animated animate__fadeIn animate__delay-1s animate__slow'
     * ```
     */
    public static function animate($animation, $options = [])
    {
        $classes = ['animate__animated', 'animate__' . $animation];

        if (isset($options['delay'])) {
            $classes[] = 'animate__delay-' . $options['delay'];
        }

        if (isset($options['duration'])) {
            $duration = $options['duration'];
            if (in_array($duration, ['slow', 'slower', 'fast', 'faster'])) {
                $classes[] = 'animate__' . $duration;
            }
        }

        if (isset($options['repeat'])) {
            $repeat = $options['repeat'];
            if ($repeat === 'infinite') {
                $classes[] = 'animate__infinite';
            } elseif (in_array($repeat, [1, 2, 3])) {
                $classes[] = 'animate__repeat-' . $repeat;
            }
        }

        return implode(' ', $classes);
    }

    /**
     * Generate hover.css class string
     *
     * @param string $effect Effect name (e.g., 'grow', 'pulse', 'float')
     * @param array $options Optional settings:
     *   - icon: Icon animation to pair (e.g., 'forward', 'spin', 'bounce')
     * @return string CSS class string
     *
     * Example:
     * ```php
     * AnimationHelper::hover('grow', ['icon' => 'forward'])
     * // Returns: 'hvr-grow hvr-icon-forward'
     * ```
     */
    public static function hover($effect, $options = [])
    {
        $classes = ['hvr-' . $effect];

        if (isset($options['icon'])) {
            $classes[] = 'hvr-icon-' . $options['icon'];
        }

        return implode(' ', $classes);
    }

    /**
     * Generate magic.css class string
     *
     * @param string $animation Animation name (e.g., 'puffIn', 'magic', 'twisterInDown')
     * @return string CSS class string
     *
     * Example:
     * ```php
     * AnimationHelper::magic('puffIn')
     * // Returns: 'magictime puffIn'
     * ```
     */
    public static function magic($animation)
    {
        return 'magictime ' . $animation;
    }

    /**
     * Generate AOS data attributes for scroll animations
     *
     * @param string $animation Animation name (e.g., 'fade-up', 'zoom-in')
     * @param array $options Optional settings:
     *   - offset: Trigger offset in px (default: 120)
     *   - delay: Delay in ms (0-3000)
     *   - duration: Duration in ms (50-3000)
     *   - easing: CSS easing function
     *   - once: Animate only once (true/false)
     *   - anchor: Custom trigger element selector
     *   - placement: Trigger position (e.g., 'top-center', 'center-bottom')
     * @return array Data attributes to merge with Html options
     *
     * Example:
     * ```php
     * Html::tag('div', $content, array_merge(
     *     ['class' => 'card'],
     *     AnimationHelper::aos('fade-up', ['delay' => 200, 'once' => true])
     * ));
     * // Adds: data-aos="fade-up" data-aos-delay="200" data-aos-once="true"
     * ```
     */
    public static function aos($animation, $options = [])
    {
        $attrs = ['data-aos' => $animation];

        $mappings = [
            'offset' => 'data-aos-offset',
            'delay' => 'data-aos-delay',
            'duration' => 'data-aos-duration',
            'easing' => 'data-aos-easing',
            'once' => 'data-aos-once',
            'anchor' => 'data-aos-anchor',
            'placement' => 'data-aos-anchor-placement',
        ];

        foreach ($mappings as $key => $attr) {
            if (isset($options[$key])) {
                $value = $options[$key];
                // Convert boolean to string
                if (is_bool($value)) {
                    $value = $value ? 'true' : 'false';
                }
                $attrs[$attr] = (string) $value;
            }
        }

        return $attrs;
    }

    /**
     * Generate CSShake class string
     *
     * @param string $effect Effect name (e.g., 'horizontal', 'slow', 'crazy')
     *   - If just 'shake', use the base shake
     *   - Otherwise adds 'shake-' prefix automatically
     * @param array $options Optional settings:
     *   - constant: true for continuous animation (not just on hover)
     *   - freeze: true to freeze animation on hover
     * @return string CSS class string
     *
     * Example:
     * ```php
     * AnimationHelper::shake('horizontal', ['constant' => true])
     * // Returns: 'shake shake-horizontal shake-constant'
     * ```
     */
    public static function shake($effect, $options = [])
    {
        $classes = ['shake'];

        // Add effect class if not just 'shake'
        if ($effect !== 'shake' && $effect !== '') {
            // Handle already prefixed names
            if (strpos($effect, 'shake-') === 0) {
                $classes[] = $effect;
            } else {
                $classes[] = 'shake-' . $effect;
            }
        }

        if (!empty($options['constant'])) {
            $classes[] = 'shake-constant';
        }

        if (!empty($options['freeze'])) {
            $classes[] = 'shake-freeze';
        }

        return implode(' ', $classes);
    }

    // =========================================================================
    // UTILITY METHODS
    // =========================================================================

    /**
     * Get a random animation from a library (optionally from specific category)
     *
     * @param string $library Library name: 'animate', 'hover', 'magic', 'aos', 'shake'
     * @param string|null $category Category within library (e.g., 'entrances', 'fade')
     * @return string Formatted class string or data attributes
     *
     * Example:
     * ```php
     * AnimationHelper::random('animate', 'entrances')
     * // Returns random entrance animation like: 'animate__animated animate__fadeIn'
     *
     * AnimationHelper::random('hover')
     * // Returns random hover effect like: 'hvr-grow'
     * ```
     */
    public static function random($library, $category = null)
    {
        $animations = self::getAnimations($library, $category);

        if (empty($animations)) {
            return '';
        }

        $animation = $animations[array_rand($animations)];

        // Return formatted based on library
        switch ($library) {
            case 'animate':
                return self::animate($animation);
            case 'hover':
                return self::hover($animation);
            case 'magic':
                return self::magic($animation);
            case 'aos':
                return $animation; // AOS returns just the name for data-aos
            case 'shake':
                return self::shake($animation);
            default:
                return $animation;
        }
    }

    /**
     * Generic class generator for any library
     *
     * @param string $library Library name
     * @param string $animation Animation name
     * @param array $options Options to pass to specific method
     * @return string|array Formatted output
     */
    public static function classes($library, $animation, $options = [])
    {
        switch ($library) {
            case 'animate':
                return self::animate($animation, $options);
            case 'hover':
                return self::hover($animation, $options);
            case 'magic':
                return self::magic($animation);
            case 'aos':
                return self::aos($animation, $options);
            case 'shake':
                return self::shake($animation, $options);
            default:
                return $animation;
        }
    }

    /**
     * Get list of animations for a library
     *
     * @param string $library Library name: 'animate', 'hover', 'magic', 'aos', 'shake'
     * @param string|null $category Specific category to get
     * @return array List of animation names
     */
    public static function getAnimations($library, $category = null)
    {
        $registry = self::getRegistry($library);

        if ($category !== null) {
            return $registry[$category] ?? [];
        }

        // Flatten all categories
        $all = [];
        foreach ($registry as $cat => $animations) {
            $all = array_merge($all, $animations);
        }

        return $all;
    }

    /**
     * Get list of categories for a library
     *
     * @param string $library Library name
     * @return array List of category names
     */
    public static function getCategories($library)
    {
        return array_keys(self::getRegistry($library));
    }

    /**
     * Get the animation registry for a library
     *
     * @param string $library Library name
     * @return array Animation registry
     */
    protected static function getRegistry($library)
    {
        switch ($library) {
            case 'animate':
                return self::ANIMATE_CSS;
            case 'hover':
                return self::HOVER_CSS;
            case 'magic':
                return self::MAGIC_CSS;
            case 'aos':
                return self::AOS;
            case 'shake':
                return self::CSSHAKE;
            default:
                return [];
        }
    }

    // =========================================================================
    // ASSET REGISTRATION
    // =========================================================================

    /**
     * Register animation library assets (CSS/JS)
     *
     * @param array $libraries Libraries to register: ['animate', 'hover', 'magic', 'aos', 'shake']
     * @param View|null $view View to register assets to (defaults to current view)
     *
     * Example:
     * ```php
     * // In view file
     * AnimationHelper::registerAssets(['animate', 'aos']);
     * ```
     */
    public static function registerAssets($libraries, $view = null)
    {
        foreach ($libraries as $library) {
            self::registerAsset($library, $view);
        }
    }

    /**
     * Register a single animation library
     *
     * @param string $library Library name
     * @param View|null $view View to register to
     */
    public static function registerAsset($library, $view = null)
    {
        if ($view === null) {
            $view = Yii::$app->view;
        }

        if (!isset(self::ASSET_FILES[$library])) {
            return;
        }

        $files = self::ASSET_FILES[$library];

        if (isset($files['css'])) {
            $cssUrl = Yii::getAlias('@web/' . $files['css']);
            $view->registerCssFile($cssUrl);
        }

        if (isset($files['js'])) {
            $jsUrl = Yii::getAlias('@web/' . $files['js']);
            $view->registerJsFile($jsUrl, ['position' => View::POS_END]);

            // AOS requires initialization
            if ($library === 'aos') {
                $view->registerJs('AOS.init();', View::POS_READY);
            }
        }
    }

    /**
     * Check if animation library assets exist locally
     *
     * @param string $library Library name
     * @return bool True if assets exist
     */
    public static function assetsExist($library)
    {
        if (!isset(self::ASSET_FILES[$library])) {
            return false;
        }

        $files = self::ASSET_FILES[$library];
        $webPath = Yii::getAlias('@webroot');

        if (isset($files['css']) && !file_exists($webPath . '/' . $files['css'])) {
            return false;
        }

        if (isset($files['js']) && !file_exists($webPath . '/' . $files['js'])) {
            return false;
        }

        return true;
    }

    /**
     * Get installation instructions for missing libraries
     *
     * @return array List of missing libraries with install commands
     */
    public static function getMissingAssets()
    {
        $missing = [];
        $npmPackages = [
            'animate' => 'animate.css',
            'hover' => 'hover.css',
            'magic' => 'magic.css',
            'aos' => 'aos',
            'shake' => 'csshake',
        ];

        foreach (array_keys(self::ASSET_FILES) as $library) {
            if (!self::assetsExist($library)) {
                $missing[$library] = [
                    'npm' => 'npm install ' . $npmPackages[$library],
                    'files' => self::ASSET_FILES[$library],
                ];
            }
        }

        return $missing;
    }
}
