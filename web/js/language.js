/**
 * Language Switcher JavaScript
 * Handles language switching behavior
 */

(function() {
    'use strict';

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLanguageSwitcher);
    } else {
        initLanguageSwitcher();
    }

    function initLanguageSwitcher() {
        // Handle language switch clicks
        const languageLinks = document.querySelectorAll('[data-lang]');

        languageLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                // Get the href from the link
                const href = this.getAttribute('href');

                // Skip if no valid href or if it's just '#'
                if (!href || href === '#') {
                    return;
                }

                // Prevent default to handle navigation ourselves
                // This ensures Bootstrap dropdown doesn't interfere
                e.preventDefault();
                e.stopPropagation();

                // Add visual feedback
                const switcher = this.closest('.language-switcher');
                if (switcher) {
                    switcher.classList.add('switching');
                }

                // Log for debugging
                const langCode = this.getAttribute('data-lang');
                console.log('Switching to language:', langCode, 'URL:', href);

                // Navigate to the language URL
                window.location.href = href;
            });
        });

        // Smooth appearance for floating widget
        const floatingWidget = document.querySelector('.language-switcher-floating');
        if (floatingWidget) {
            setTimeout(() => {
                floatingWidget.style.opacity = '1';
                floatingWidget.style.transform = 'translateY(0)';
            }, 100);
        }
    }

    // Keyboard navigation support
    document.addEventListener('keydown', function(e) {
        // Alt+L to focus language switcher
        if (e.altKey && e.key === 'l') {
            e.preventDefault();
            const languageSwitcher = document.querySelector('.language-switcher');
            if (languageSwitcher) {
                const button = languageSwitcher.querySelector('button, a');
                if (button) {
                    button.focus();
                }
            }
        }
    });
})();
