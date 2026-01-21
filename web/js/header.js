/**
 * Header Widget JavaScript
 *
 * Handles header UI effects:
 * - Shrink on scroll
 * - Mobile menu enhancements
 * - Glassmorphism adjustments
 * - Dynamic content offset for sticky headers
 * - Unified Dropdown Manager (exclusivity, hover behavior, mobile touch)
 */

(function() {
    'use strict';

    /**
     * Initialize header functionality when DOM is ready
     */
    document.addEventListener('DOMContentLoaded', function() {
        initShrinkOnScroll();
        initHideOnScroll();
        initTransparentTop();
        initElevatedOnScroll();
        initMobileMenu();
        initUnifiedDropdownManager();
        initDynamicOffset();
    });

    /**
     * Initialize shrink on scroll functionality
     */
    function initShrinkOnScroll() {
        const element = document.querySelector('[data-shrink-on-scroll]');

        if (!element) {
            return;
        }

        // The data attribute may be on the navbar itself or a parent element
        // Check if element is the navbar, otherwise find it as a child
        const navbarElement = element.classList.contains('navbar')
            ? element
            : element.querySelector('.navbar');

        if (!navbarElement) {
            return;
        }

        let lastScrollTop = 0;
        const shrinkThreshold = 50; // Pixels to scroll before shrinking

        function handleScroll() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

            if (scrollTop > shrinkThreshold) {
                navbarElement.classList.add('shrunk');
            } else {
                navbarElement.classList.remove('shrunk');
            }

            lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
        }

        // Throttle scroll event for better performance
        let ticking = false;
        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    handleScroll();
                    ticking = false;
                });
                ticking = true;
            }
        });

        // Initial check
        handleScroll();
    }

    /**
     * Initialize hide on scroll down / show on scroll up functionality
     */
    function initHideOnScroll() {
        const header = document.querySelector('.header-hide-on-scroll');
        if (!header) return;

        // Find navbar - may be header itself or a child
        const navbar = header.classList.contains('navbar')
            ? header
            : header.querySelector('.navbar');

        if (!navbar) return;

        let lastScrollTop = 0;
        const threshold = 100; // Scroll threshold before hiding
        let ticking = false;

        function handleScroll() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

            if (scrollTop > threshold) {
                if (scrollTop > lastScrollTop) {
                    // Scrolling down - hide
                    navbar.classList.add('hidden');
                } else {
                    // Scrolling up - show
                    navbar.classList.remove('hidden');
                }
            } else {
                // At top of page - always show
                navbar.classList.remove('hidden');
            }

            lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
        }

        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    handleScroll();
                    ticking = false;
                });
                ticking = true;
            }
        });

        // Initial check
        handleScroll();
    }

    /**
     * Initialize transparent at top functionality
     */
    function initTransparentTop() {
        const header = document.querySelector('.header-transparent-top');
        if (!header) return;

        // Find navbar - may be header itself or a child
        const navbar = header.classList.contains('navbar')
            ? header
            : header.querySelector('.navbar');

        if (!navbar) return;

        const transparentThreshold = 50; // Pixels from top to stay transparent
        let ticking = false;

        function checkScroll() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

            if (scrollTop < transparentThreshold) {
                navbar.classList.add('at-top');
            } else {
                navbar.classList.remove('at-top');
            }
        }

        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    checkScroll();
                    ticking = false;
                });
                ticking = true;
            }
        });

        // Initial check
        checkScroll();
    }

    /**
     * Initialize elevated effect on scroll
     */
    function initElevatedOnScroll() {
        const header = document.querySelector('.header-elevated');
        if (!header) return;

        // Find navbar - may be header itself or a child
        const navbar = header.classList.contains('navbar')
            ? header
            : header.querySelector('.navbar');

        if (!navbar) return;

        const elevateThreshold = 20; // Pixels to scroll before adding elevation
        let ticking = false;

        function checkScroll() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

            if (scrollTop > elevateThreshold) {
                navbar.classList.add('elevated');
            } else {
                navbar.classList.remove('elevated');
            }
        }

        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    checkScroll();
                    ticking = false;
                });
                ticking = true;
            }
        });

        // Initial check
        checkScroll();
    }

    /**
     * Initialize mobile menu enhancements
     */
    function initMobileMenu() {
        const navbarToggler = document.querySelector('.navbar-toggler');
        const navbarCollapse = document.querySelector('.navbar-collapse');

        if (!navbarToggler || !navbarCollapse) {
            return;
        }

        // Close mobile menu when clicking a regular link (not dropdown toggles)
        const navLinks = navbarCollapse.querySelectorAll('.nav-link:not(.dropdown-toggle):not(.megamenu-trigger)');
        navLinks.forEach(function(link) {
            link.addEventListener('click', function() {
                // Only close if mobile menu is open
                if (navbarCollapse.classList.contains('show')) {
                    navbarToggler.click();
                }
            });
        });

        // Close mobile menu when clicking a dropdown item (actual navigation)
        const dropdownItems = navbarCollapse.querySelectorAll('.dropdown-item');
        dropdownItems.forEach(function(item) {
            item.addEventListener('click', function() {
                if (navbarCollapse.classList.contains('show')) {
                    navbarToggler.click();
                }
            });
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const isClickInsideNav = navbarToggler.contains(event.target) ||
                                    navbarCollapse.contains(event.target);

            if (!isClickInsideNav && navbarCollapse.classList.contains('show')) {
                navbarToggler.click();
            }
        });
    }

    // =========================================================================
    // UNIFIED DROPDOWN MANAGER
    // =========================================================================
    // Manages ALL header dropdowns with a single controller:
    // - Regular Bootstrap dropdowns (nav-item.dropdown)
    // - Mega menus (.megamenu-item)
    // - Language dropdown
    // - Theme dropdown
    // - Notification dropdown
    // - User dropdown
    //
    // Features:
    // - EXCLUSIVITY: Only ONE dropdown can be open at a time
    // - CONFIGURABLE HOVER: Open on hover (desktop only) or click only
    // - CONFIGURABLE MOUSE OUT: Close immediately or with delay
    // - MOBILE TOUCH: Proper touch behavior on mobile devices

    /**
     * Unified Dropdown Manager
     */
    var DropdownManager = {
        // Configuration (loaded from data attribute)
        config: {
            openOnHover: true,
            onMouseOut: 'close',
            closeDelay: 0,
            hoverDelay: 150,
            mobileBreakpoint: 992
        },

        // Currently open dropdown element
        currentOpen: null,

        // Timeout references for delayed actions
        timeouts: new Map(),

        // All managed dropdown elements
        dropdowns: [],

        /**
         * Initialize the dropdown manager
         */
        init: function() {
            var self = this;

            // Load configuration from header data attribute
            var headerEl = document.querySelector('.header-widget, [data-dropdown-config]');
            if (headerEl && headerEl.dataset.dropdownConfig) {
                try {
                    var userConfig = JSON.parse(headerEl.dataset.dropdownConfig);
                    self.config = Object.assign({}, self.config, userConfig);
                } catch (e) {
                    console.warn('Dropdown Manager: Invalid config JSON');
                }
            }

            // Collect all dropdown elements
            self.collectDropdowns();

            // Setup event listeners for each dropdown
            self.dropdowns.forEach(function(dropdown) {
                self.setupDropdown(dropdown);
            });

            // Global click handler to close dropdowns when clicking outside
            document.addEventListener('click', function(e) {
                self.handleOutsideClick(e);
            });

            // Escape key to close all dropdowns
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    self.closeAll();
                }
            });
        },

        /**
         * Collect all dropdown elements in the header
         */
        collectDropdowns: function() {
            var self = this;

            // Regular Bootstrap dropdowns (excluding mega menus - they have their own class)
            var regularDropdowns = document.querySelectorAll('.navbar-nav .nav-item.dropdown:not(.megamenu-item)');
            regularDropdowns.forEach(function(el) {
                self.dropdowns.push({
                    element: el,
                    type: 'bootstrap',
                    toggle: el.querySelector('.dropdown-toggle'),
                    menu: el.querySelector('.dropdown-menu')
                });
            });

            // Mega menus
            var megaMenus = document.querySelectorAll('.megamenu-item');
            megaMenus.forEach(function(el) {
                self.dropdowns.push({
                    element: el,
                    type: 'megamenu',
                    toggle: el.querySelector('.megamenu-trigger'),
                    menu: el.querySelector('.megamenu-panel')
                });
            });
        },

        /**
         * Setup event listeners for a dropdown
         */
        setupDropdown: function(dropdown) {
            var self = this;
            var element = dropdown.element;
            var toggle = dropdown.toggle;

            if (!toggle) return;

            // Mouse enter - open with hover (desktop only)
            element.addEventListener('mouseenter', function() {
                if (self.isMobile()) return;
                if (!self.config.openOnHover) return;

                self.handleMouseEnter(dropdown);
            });

            // Mouse leave - close with optional delay (desktop only)
            element.addEventListener('mouseleave', function() {
                if (self.isMobile()) return;
                if (!self.config.openOnHover) return;

                self.handleMouseLeave(dropdown);
            });

            // Click toggle
            toggle.addEventListener('click', function(e) {
                self.handleClick(e, dropdown);
            });

            // Keyboard support on toggle
            toggle.addEventListener('keydown', function(e) {
                self.handleKeydown(e, dropdown);
            });
        },

        /**
         * Handle mouse enter on dropdown
         */
        handleMouseEnter: function(dropdown) {
            var self = this;

            // Clear any pending close timeout for this dropdown
            self.clearTimeout(dropdown);

            // Set pending open with hover delay
            var timeout = setTimeout(function() {
                self.open(dropdown);
                self.timeouts.delete(dropdown.element);
            }, self.config.hoverDelay);

            self.timeouts.set(dropdown.element, timeout);
        },

        /**
         * Handle mouse leave on dropdown
         */
        handleMouseLeave: function(dropdown) {
            var self = this;

            // Clear any pending open timeout
            self.clearTimeout(dropdown);

            // Determine close delay
            var delay = self.config.onMouseOut === 'close' ? 0 : self.config.closeDelay;

            // Set pending close
            var timeout = setTimeout(function() {
                self.close(dropdown);
                self.timeouts.delete(dropdown.element);
            }, delay);

            self.timeouts.set(dropdown.element, timeout);
        },

        /**
         * Handle click on dropdown toggle
         */
        handleClick: function(e, dropdown) {
            var self = this;

            e.preventDefault();
            e.stopPropagation();

            // Clear any pending timeouts
            self.clearTimeout(dropdown);

            // Toggle the dropdown
            if (self.isOpen(dropdown)) {
                self.close(dropdown);
            } else {
                self.open(dropdown);
            }
        },

        /**
         * Handle keyboard navigation
         */
        handleKeydown: function(e, dropdown) {
            var self = this;

            switch (e.key) {
                case 'Enter':
                case ' ':
                    e.preventDefault();
                    if (self.isOpen(dropdown)) {
                        self.close(dropdown);
                    } else {
                        self.open(dropdown);
                        // Focus first focusable element in menu
                        setTimeout(function() {
                            var firstFocusable = dropdown.menu.querySelector('a, button');
                            if (firstFocusable) firstFocusable.focus();
                        }, 50);
                    }
                    break;

                case 'ArrowDown':
                    e.preventDefault();
                    if (!self.isOpen(dropdown)) {
                        self.open(dropdown);
                    }
                    setTimeout(function() {
                        var firstFocusable = dropdown.menu.querySelector('a, button');
                        if (firstFocusable) firstFocusable.focus();
                    }, 50);
                    break;

                case 'Escape':
                    if (self.isOpen(dropdown)) {
                        self.close(dropdown);
                        dropdown.toggle.focus();
                    }
                    break;
            }
        },

        /**
         * Handle clicks outside dropdowns
         * Works on both desktop and mobile - tapping outside closes dropdown
         */
        handleOutsideClick: function(e) {
            var self = this;

            // Check if click is inside any dropdown
            var clickedInsideDropdown = self.dropdowns.some(function(dropdown) {
                return dropdown.element.contains(e.target);
            });

            if (!clickedInsideDropdown) {
                self.closeAll();
            }
        },

        /**
         * Open a dropdown (closes any other open dropdown first)
         */
        open: function(dropdown) {
            var self = this;

            // Close any currently open dropdown first (EXCLUSIVITY)
            if (self.currentOpen && self.currentOpen !== dropdown) {
                self.close(self.currentOpen);
            }

            // Open the dropdown based on its type
            if (dropdown.type === 'megamenu') {
                dropdown.element.classList.add('open');
                if (dropdown.toggle) {
                    dropdown.toggle.setAttribute('aria-expanded', 'true');
                }
            } else {
                // Bootstrap dropdown
                dropdown.element.classList.add('show');
                if (dropdown.toggle) {
                    dropdown.toggle.classList.add('show');
                    dropdown.toggle.setAttribute('aria-expanded', 'true');
                }
                if (dropdown.menu) {
                    dropdown.menu.classList.add('show');
                }
            }

            self.currentOpen = dropdown;
        },

        /**
         * Close a dropdown
         */
        close: function(dropdown) {
            var self = this;

            if (dropdown.type === 'megamenu') {
                dropdown.element.classList.remove('open');
                if (dropdown.toggle) {
                    dropdown.toggle.setAttribute('aria-expanded', 'false');
                }
            } else {
                // Bootstrap dropdown
                dropdown.element.classList.remove('show');
                if (dropdown.toggle) {
                    dropdown.toggle.classList.remove('show');
                    dropdown.toggle.setAttribute('aria-expanded', 'false');
                }
                if (dropdown.menu) {
                    dropdown.menu.classList.remove('show');
                }
            }

            if (self.currentOpen === dropdown) {
                self.currentOpen = null;
            }
        },

        /**
         * Close all dropdowns
         */
        closeAll: function() {
            var self = this;

            self.dropdowns.forEach(function(dropdown) {
                self.close(dropdown);
            });

            // Clear all timeouts
            self.timeouts.forEach(function(timeout) {
                clearTimeout(timeout);
            });
            self.timeouts.clear();

            self.currentOpen = null;
        },

        /**
         * Check if a dropdown is open
         */
        isOpen: function(dropdown) {
            if (dropdown.type === 'megamenu') {
                return dropdown.element.classList.contains('open');
            } else {
                return dropdown.element.classList.contains('show');
            }
        },

        /**
         * Clear timeout for a dropdown
         */
        clearTimeout: function(dropdown) {
            var self = this;
            var timeout = self.timeouts.get(dropdown.element);
            if (timeout) {
                clearTimeout(timeout);
                self.timeouts.delete(dropdown.element);
            }
        },

        /**
         * Check if we're on mobile viewport
         */
        isMobile: function() {
            return window.innerWidth < this.config.mobileBreakpoint;
        }
    };

    /**
     * Initialize unified dropdown manager
     */
    function initUnifiedDropdownManager() {
        DropdownManager.init();
    }

    /**
     * Initialize dynamic offset for sticky header
     * Uses ResizeObserver to detect ANY change in header size and adjust content
     */
    function initDynamicOffset() {
        // Only apply if body has sticky header class
        if (!document.body.classList.contains('has-sticky-header')) {
            return;
        }

        const header = document.querySelector('.header-widget');
        const main = document.querySelector('main');

        if (!header || !main) {
            return;
        }

        /**
         * Update main content padding based on header height
         */
        function updateOffset() {
            // Use requestAnimationFrame to ensure layout is complete before measuring
            requestAnimationFrame(function() {
                const headerHeight = header.offsetHeight;

                // Sanity check - header should have some height
                if (headerHeight < 10) {
                    return;
                }

                // Add some extra spacing (16px = 1rem)
                const offset = headerHeight + 16;

                // Set CSS custom property on document root - this is used by CSS rule
                document.documentElement.style.setProperty('--dynamic-header-offset', offset + 'px');
            });
        }

        // Use ResizeObserver to watch header size changes
        // This catches: image loading, font loading, window resize, CSS transitions, etc.
        if (typeof ResizeObserver !== 'undefined') {
            const resizeObserver = new ResizeObserver(function() {
                updateOffset();
            });
            resizeObserver.observe(header);
        }

        // Always listen for window resize and load as backup
        window.addEventListener('resize', updateOffset);
        window.addEventListener('load', function() {
            // Double-check after full page load
            updateOffset();
            // And again after a short delay for any late-loading resources
            setTimeout(updateOffset, 500);
        });

        // Initial update
        updateOffset();

        // Watch for navbar collapse changes (mobile menu toggle)
        const navbarCollapse = document.querySelector('.navbar-collapse');
        if (navbarCollapse) {
            const mutationObserver = new MutationObserver(function() {
                // Delay to let Bootstrap animation complete
                setTimeout(updateOffset, 350);
            });
            mutationObserver.observe(navbarCollapse, { attributes: true, attributeFilter: ['class'] });
        }

        // Expose update function for external use
        window.headerWidget = window.headerWidget || {};
        window.headerWidget.updateOffset = updateOffset;
    }

    /**
     * Expose functions globally if needed
     */
    window.headerWidget = {
        initShrinkOnScroll: initShrinkOnScroll,
        initHideOnScroll: initHideOnScroll,
        initTransparentTop: initTransparentTop,
        initElevatedOnScroll: initElevatedOnScroll,
        initMobileMenu: initMobileMenu,
        initUnifiedDropdownManager: initUnifiedDropdownManager,
        initDynamicOffset: initDynamicOffset,
        dropdownManager: DropdownManager
    };
})();
