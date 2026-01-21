/**
 * Footer Widget JavaScript
 *
 * Handles footer functionality:
 * - Newsletter form submission
 * - Social link interactions
 * - Dynamic content loading
 */

(function() {
    'use strict';

    /**
     * Initialize footer functionality when DOM is ready
     */
    document.addEventListener('DOMContentLoaded', function() {
        initNewsletterForm();
        initSocialLinks();
        initStickyFooter();
    });

    /**
     * Initialize newsletter form (if present)
     */
    function initNewsletterForm() {
        const newsletterForm = document.querySelector('.footer-newsletter form');

        if (!newsletterForm) {
            return;
        }

        newsletterForm.addEventListener('submit', function(event) {
            // Allow default form submission
            // Can be extended for AJAX submission if needed
        });
    }

    /**
     * Initialize social links enhancements
     */
    function initSocialLinks() {
        const socialLinks = document.querySelectorAll('.footer-social-link');

        socialLinks.forEach(function(link) {
            // Add hover effect tracking (for analytics if needed)
            link.addEventListener('mouseenter', function() {
                // Can be extended for analytics tracking
            });
        });
    }

    /**
     * Initialize sticky footer - calculates footer height for proper content spacing
     */
    function initStickyFooter() {
        const footer = document.querySelector('.footer-sticky');
        if (!footer) {
            return;
        }

        // Set CSS variable for footer height
        function updateFooterHeight() {
            const height = footer.offsetHeight;
            document.documentElement.style.setProperty('--footer-height', height + 'px');
        }

        // Initial calculation
        updateFooterHeight();

        // Recalculate on window resize
        window.addEventListener('resize', updateFooterHeight);
    }

    /**
     * Expose functions globally if needed
     */
    window.footerWidget = {
        initNewsletterForm: initNewsletterForm,
        initSocialLinks: initSocialLinks,
        initStickyFooter: initStickyFooter
    };
})();
