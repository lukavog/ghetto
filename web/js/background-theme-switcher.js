/**
 * Background Theme Switcher
 * Handles automatic switching of background images and videos when theme changes
 */

(function() {
    'use strict';

    /**
     * Get current theme from document
     */
    function getCurrentTheme() {
        return document.documentElement.getAttribute('data-theme') ||
               document.documentElement.getAttribute('data-bs-theme') ||
               'light';
    }

    /**
     * Update background image for current theme
     */
    function updateBackgroundImage(element, theme) {
        const lightSrc = element.getAttribute('data-src-light');
        const darkSrc = element.getAttribute('data-src-dark');

        if (!lightSrc && !darkSrc) return;

        const src = theme === 'dark' ? (darkSrc || lightSrc) : (lightSrc || darkSrc);

        if (src) {
            element.style.backgroundImage = 'url(' + src + ')';
        }
    }

    /**
     * Update background video for current theme
     */
    function updateBackgroundVideo(videoElement, theme) {
        const isSrcThemeAware = videoElement.getAttribute('data-src-theme-aware') === 'true';
        const isPosterThemeAware = videoElement.getAttribute('data-poster-theme-aware') === 'true';

        // Update video source
        if (isSrcThemeAware) {
            const lightSrc = videoElement.getAttribute('data-src-light');
            const darkSrc = videoElement.getAttribute('data-src-dark');

            if (lightSrc || darkSrc) {
                const src = theme === 'dark' ? (darkSrc || lightSrc) : (lightSrc || darkSrc);

                // Find source element
                const sourceElement = videoElement.querySelector('source');
                if (sourceElement && src) {
                    const currentSrc = sourceElement.getAttribute('src');

                    // Only update if source changed
                    if (currentSrc !== src) {
                        sourceElement.setAttribute('src', src);

                        // Reload video with new source
                        videoElement.load();

                        // Resume playback if autoplay is enabled
                        if (videoElement.hasAttribute('autoplay')) {
                            videoElement.play().catch(function(error) {
                                console.log('Video autoplay prevented:', error);
                            });
                        }
                    }
                }
            }
        }

        // Update poster
        if (isPosterThemeAware) {
            const lightPoster = videoElement.getAttribute('data-poster-light');
            const darkPoster = videoElement.getAttribute('data-poster-dark');

            if (lightPoster || darkPoster) {
                const poster = theme === 'dark' ? (darkPoster || lightPoster) : (lightPoster || darkPoster);

                if (poster) {
                    videoElement.setAttribute('poster', poster);
                }
            }
        }
    }

    /**
     * Update all theme-aware backgrounds
     */
    function updateAllBackgrounds(theme) {
        // Update background images
        const imageElements = document.querySelectorAll('[data-theme-aware="true"]');
        imageElements.forEach(function(element) {
            updateBackgroundImage(element, theme);
        });

        // Update background videos
        const videoElements = document.querySelectorAll('video.background-video[data-src-theme-aware="true"], video.background-video[data-poster-theme-aware="true"]');
        videoElements.forEach(function(element) {
            updateBackgroundVideo(element, theme);
        });
    }

    /**
     * Initialize theme-aware backgrounds
     */
    function init() {
        // Set initial theme
        const currentTheme = getCurrentTheme();
        updateAllBackgrounds(currentTheme);

        // Listen for theme changes
        window.addEventListener('themechange', function(e) {
            if (e.detail && e.detail.theme) {
                updateAllBackgrounds(e.detail.theme);
            }
        });
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
