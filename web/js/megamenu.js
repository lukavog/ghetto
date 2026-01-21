/**
 * Mega Menu JavaScript
 *
 * Handles:
 * - Hover/click open/close with configurable delays (when not using unified manager)
 * - Keyboard navigation (Arrow keys, Enter, Escape, Tab)
 * - Mobile accordion behavior
 * - ARIA attributes for accessibility
 * - Focus management
 *
 * Note: When the unified dropdown manager (header.js) is present, this script
 * defers hover/click handling to the unified manager and only provides:
 * - ARIA setup
 * - Keyboard navigation within panels
 * - Mobile responsive handling
 */
(function() {
    'use strict';

    // Default configuration
    const defaults = {
        hoverDelay: 150,
        closeDelay: 200,
        mobileBreakpoint: 992,
        closeOnOutsideClick: true
    };

    let config = { ...defaults };
    let openMenus = new Set();
    let hoverTimeouts = new Map();
    let initialized = false;
    let unifiedManagerActive = false;

    /**
     * Initialize mega menus
     */
    function init() {
        if (initialized) return;

        // Check if unified dropdown manager is active
        // If so, we only setup ARIA and keyboard nav, not hover/click
        unifiedManagerActive = !!(window.headerWidget && window.headerWidget.dropdownManager);

        // Load config from data attribute on header
        const headerEl = document.querySelector('.header-widget, [data-megamenu-config]');
        if (headerEl && headerEl.dataset.megamenuConfig) {
            try {
                const userConfig = JSON.parse(headerEl.dataset.megamenuConfig);
                config = { ...defaults, ...userConfig };
            } catch (e) {
                console.warn('Mega Menu: Invalid config JSON');
            }
        }

        const megaMenuItems = document.querySelectorAll('.megamenu-item');

        if (megaMenuItems.length === 0) {
            return; // No mega menus on page
        }

        megaMenuItems.forEach(item => {
            setupMenuItem(item);
        });

        // Only setup these if unified manager is NOT active
        if (!unifiedManagerActive) {
            // Close on outside click
            if (config.closeOnOutsideClick) {
                document.addEventListener('click', handleOutsideClick);
            }

            // Handle escape key globally
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeAllMenus();
                }
            });
        }

        // Handle window resize (always needed for mobile class)
        window.addEventListener('resize', debounce(handleResize, 250));

        // Initial responsive check
        handleResize();

        initialized = true;
    }

    /**
     * Setup event listeners for a mega menu item
     */
    function setupMenuItem(item) {
        const trigger = item.querySelector('.megamenu-trigger');
        const panel = item.querySelector('.megamenu-panel');

        if (!trigger || !panel) return;

        // Generate unique ID for ARIA (always needed)
        const panelId = 'megamenu-panel-' + generateId();
        const triggerId = trigger.id || ('megamenu-trigger-' + generateId());

        panel.id = panelId;
        trigger.id = triggerId;
        trigger.setAttribute('aria-controls', panelId);
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-haspopup', 'true');
        panel.setAttribute('role', 'region');
        panel.setAttribute('aria-labelledby', triggerId);

        // Only setup hover/click if unified manager is NOT active
        if (!unifiedManagerActive) {
            // Desktop: Hover behavior
            item.addEventListener('mouseenter', function() {
                if (!isMobile()) {
                    handleMouseEnter(item);
                }
            });

            item.addEventListener('mouseleave', function() {
                if (!isMobile()) {
                    handleMouseLeave(item);
                }
            });

            // Click behavior (works for both mobile and desktop)
            trigger.addEventListener('click', function(e) {
                handleClick(e, item);
            });

            // Keyboard navigation on trigger
            trigger.addEventListener('keydown', function(e) {
                handleTriggerKeydown(e, item);
            });
        }

        // Panel keyboard navigation (always needed for arrow key navigation within panel)
        panel.addEventListener('keydown', function(e) {
            handlePanelKeydown(e, item);
        });

        // Prevent panel clicks from closing menu (always needed)
        panel.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    /**
     * Handle mouse enter with delay
     */
    function handleMouseEnter(item) {
        // Clear any pending close
        const closeTimeout = hoverTimeouts.get(item);
        if (closeTimeout) {
            clearTimeout(closeTimeout);
            hoverTimeouts.delete(item);
        }

        // Set pending open
        const timeout = setTimeout(function() {
            openMenu(item);
            hoverTimeouts.delete(item);
        }, config.hoverDelay);

        hoverTimeouts.set(item, timeout);
    }

    /**
     * Handle mouse leave with delay
     */
    function handleMouseLeave(item) {
        // Clear any pending open
        const openTimeout = hoverTimeouts.get(item);
        if (openTimeout) {
            clearTimeout(openTimeout);
        }

        // Set pending close
        const timeout = setTimeout(function() {
            closeMenu(item);
            hoverTimeouts.delete(item);
        }, config.closeDelay);

        hoverTimeouts.set(item, timeout);
    }

    /**
     * Handle click on trigger
     */
    function handleClick(e, item) {
        e.preventDefault();
        e.stopPropagation();

        // Clear any pending hover timeouts
        const timeout = hoverTimeouts.get(item);
        if (timeout) {
            clearTimeout(timeout);
            hoverTimeouts.delete(item);
        }

        if (item.classList.contains('open')) {
            closeMenu(item);
        } else {
            // Close other menus first
            openMenus.forEach(function(openItem) {
                if (openItem !== item) {
                    closeMenu(openItem);
                }
            });
            openMenu(item);
        }
    }

    /**
     * Open a mega menu
     */
    function openMenu(item) {
        const trigger = item.querySelector('.megamenu-trigger');

        item.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');
        openMenus.add(item);
    }

    /**
     * Close a mega menu
     */
    function closeMenu(item) {
        const trigger = item.querySelector('.megamenu-trigger');

        item.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
        openMenus.delete(item);
    }

    /**
     * Close all open menus
     */
    function closeAllMenus() {
        openMenus.forEach(function(item) {
            closeMenu(item);
        });
    }

    /**
     * Handle clicks outside mega menus
     */
    function handleOutsideClick(e) {
        // Check if click is on a megamenu item or its children
        if (!e.target.closest('.megamenu-item')) {
            closeAllMenus();
        }
    }

    /**
     * Handle keyboard navigation on trigger
     */
    function handleTriggerKeydown(e, item) {
        const trigger = item.querySelector('.megamenu-trigger');
        const panel = item.querySelector('.megamenu-panel');

        switch (e.key) {
            case 'Enter':
            case ' ':
                e.preventDefault();
                if (item.classList.contains('open')) {
                    closeMenu(item);
                } else {
                    // Close others first
                    openMenus.forEach(function(openItem) {
                        if (openItem !== item) {
                            closeMenu(openItem);
                        }
                    });
                    openMenu(item);
                    // Focus first link
                    setTimeout(function() {
                        const firstLink = panel.querySelector('.megamenu-link');
                        if (firstLink) firstLink.focus();
                    }, 50);
                }
                break;

            case 'ArrowDown':
                e.preventDefault();
                if (!item.classList.contains('open')) {
                    openMenu(item);
                }
                setTimeout(function() {
                    const firstLink = panel.querySelector('.megamenu-link');
                    if (firstLink) firstLink.focus();
                }, 50);
                break;

            case 'Escape':
                if (item.classList.contains('open')) {
                    closeMenu(item);
                    trigger.focus();
                }
                break;
        }
    }

    /**
     * Handle keyboard navigation within panel
     */
    function handlePanelKeydown(e, item) {
        const panel = item.querySelector('.megamenu-panel');
        const trigger = item.querySelector('.megamenu-trigger');

        // Get all focusable links
        const links = Array.from(panel.querySelectorAll('.megamenu-link, .megamenu-footer__link, .megamenu-cta__button'));
        const currentIndex = links.indexOf(document.activeElement);

        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                if (currentIndex < links.length - 1) {
                    links[currentIndex + 1].focus();
                } else if (currentIndex === -1 && links.length > 0) {
                    links[0].focus();
                }
                break;

            case 'ArrowUp':
                e.preventDefault();
                if (currentIndex > 0) {
                    links[currentIndex - 1].focus();
                } else if (currentIndex === 0) {
                    // Go back to trigger
                    trigger.focus();
                }
                break;

            case 'ArrowRight':
                e.preventDefault();
                focusNextSection(panel, document.activeElement);
                break;

            case 'ArrowLeft':
                e.preventDefault();
                focusPrevSection(panel, document.activeElement);
                break;

            case 'Home':
                e.preventDefault();
                if (links.length > 0) links[0].focus();
                break;

            case 'End':
                e.preventDefault();
                if (links.length > 0) links[links.length - 1].focus();
                break;

            case 'Escape':
                e.preventDefault();
                closeMenu(item);
                trigger.focus();
                break;

            case 'Tab':
                // Let default tab behavior work, but close menu when tabbing out
                setTimeout(function() {
                    if (!item.contains(document.activeElement)) {
                        closeMenu(item);
                    }
                }, 10);
                break;
        }
    }

    /**
     * Focus first link in next section
     */
    function focusNextSection(panel, currentElement) {
        const sections = Array.from(panel.querySelectorAll('.megamenu-section'));
        const currentSection = currentElement.closest('.megamenu-section');

        if (!currentSection) return;

        const currentIndex = sections.indexOf(currentSection);

        if (currentIndex < sections.length - 1) {
            const nextSection = sections[currentIndex + 1];
            const firstLink = nextSection.querySelector('.megamenu-link');
            if (firstLink) firstLink.focus();
        }
    }

    /**
     * Focus first link in previous section
     */
    function focusPrevSection(panel, currentElement) {
        const sections = Array.from(panel.querySelectorAll('.megamenu-section'));
        const currentSection = currentElement.closest('.megamenu-section');

        if (!currentSection) return;

        const currentIndex = sections.indexOf(currentSection);

        if (currentIndex > 0) {
            const prevSection = sections[currentIndex - 1];
            const firstLink = prevSection.querySelector('.megamenu-link');
            if (firstLink) firstLink.focus();
        }
    }

    /**
     * Handle window resize
     */
    function handleResize() {
        const megaMenuItems = document.querySelectorAll('.megamenu-item');

        if (isMobile()) {
            // Switch to mobile mode
            megaMenuItems.forEach(function(item) {
                item.classList.add('megamenu-item--mobile');
            });
        } else {
            megaMenuItems.forEach(function(item) {
                item.classList.remove('megamenu-item--mobile');
            });
        }
    }

    /**
     * Check if viewport is mobile
     */
    function isMobile() {
        return window.innerWidth < config.mobileBreakpoint;
    }

    /**
     * Generate unique ID
     */
    function generateId() {
        return Math.random().toString(36).substr(2, 9);
    }

    /**
     * Debounce helper
     */
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this;
            const args = arguments;
            const later = function() {
                clearTimeout(timeout);
                func.apply(context, args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Expose API for external use
    window.megaMenu = {
        init: init,
        openMenu: openMenu,
        closeMenu: closeMenu,
        closeAllMenus: closeAllMenus,
        isMobile: isMobile
    };

})();
