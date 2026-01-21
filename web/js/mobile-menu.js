/**
 * Mobile Menu JavaScript
 *
 * Handles mobile menu interactions:
 * - Open/close menu via hamburger button
 * - Backdrop click to close
 * - Escape key to close
 * - Accordion navigation for dropdowns
 * - Theme cycling
 * - Language panel (redirect)
 * - Notifications (redirect)
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        initMobileMenu();
        initMobileAccordions();
        initMobileUtilities();
        initThemeIconSync();
    });

    /**
     * Initialize mobile menu open/close behavior
     */
    function initMobileMenu() {
        var container = document.getElementById('mobileMenuContainer');
        var backdrop = document.getElementById('mobileMenuBackdrop');
        var closeBtn = document.getElementById('mobileMenuClose');

        // Find custom menu buttons (header and/or floating)
        var menuBtnHeader = document.getElementById('mobileMenuBtn');
        var menuBtnFloating = document.getElementById('mobileMenuBtnFloating');
        var menuButtons = [menuBtnHeader, menuBtnFloating].filter(Boolean);

        // Also find and hide Bootstrap's default toggler
        var navbarToggler = document.querySelector('.navbar-toggler');
        var navbarCollapse = document.getElementById('main-navbar-collapse');

        if (!container) {
            return;
        }

        // Hide Bootstrap's default toggler if we have custom buttons
        if (navbarToggler && menuButtons.length > 0) {
            navbarToggler.style.display = 'none';
        }

        // Disable Bootstrap's collapse behavior on the toggler (fallback)
        if (navbarToggler) {
            navbarToggler.removeAttribute('data-bs-toggle');
            navbarToggler.removeAttribute('data-bs-target');
        }

        // Hide the old Bootstrap collapse menu permanently on mobile
        if (navbarCollapse) {
            navbarCollapse.classList.remove('show');
        }

        // Setup click handlers for custom menu buttons
        menuButtons.forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleMobileMenu();
            });
        });

        // Fallback: if no custom buttons, use navbar toggler
        if (menuButtons.length === 0 && navbarToggler) {
            navbarToggler.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleMobileMenu();
            });
        }

        // Close button
        if (closeBtn) {
            closeBtn.addEventListener('click', closeMobileMenu);
        }

        // Backdrop click
        if (backdrop) {
            backdrop.addEventListener('click', closeMobileMenu);
        }

        // Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && container.classList.contains('open')) {
                closeMobileMenu();
            }
        });

        // Close on navigation (regular links, not accordion triggers)
        container.querySelectorAll('a:not([data-toggle])').forEach(function(link) {
            link.addEventListener('click', function() {
                // Small delay to allow navigation to start
                setTimeout(closeMobileMenu, 100);
            });
        });

        function toggleMobileMenu() {
            if (container.classList.contains('open')) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        }

        function openMobileMenu() {
            container.classList.add('open');
            if (backdrop) {
                backdrop.classList.add('visible');
            }
            document.body.style.overflow = 'hidden';

            // Add active class to menu buttons for animation
            menuButtons.forEach(function(btn) {
                btn.classList.add('active');
                btn.setAttribute('aria-expanded', 'true');
            });

            // Hide floating chatbot
            var chatbot = document.querySelector('.chatbot-floating');
            if (chatbot) {
                chatbot.classList.add('mobile-menu-hidden');
            }

            // Focus first focusable element
            var firstFocusable = container.querySelector('button, a');
            if (firstFocusable) {
                firstFocusable.focus();
            }
        }

        function closeMobileMenu() {
            container.classList.remove('open');
            if (backdrop) {
                backdrop.classList.remove('visible');
            }
            document.body.style.overflow = '';

            // Remove active class from menu buttons
            menuButtons.forEach(function(btn) {
                btn.classList.remove('active');
                btn.setAttribute('aria-expanded', 'false');
            });

            // Show floating chatbot
            var chatbot = document.querySelector('.chatbot-floating');
            if (chatbot) {
                chatbot.classList.remove('mobile-menu-hidden');
            }

            // Return focus to first available button
            var focusTarget = menuButtons[0] || navbarToggler;
            if (focusTarget) {
                focusTarget.focus();
            }
        }

        // Expose globally for external use
        window.mobileMenu = {
            open: openMobileMenu,
            close: closeMobileMenu,
            isOpen: function() {
                return container.classList.contains('open');
            }
        };
    }

    /**
     * Initialize accordion navigation for dropdowns
     */
    function initMobileAccordions() {
        var toggles = document.querySelectorAll('[data-toggle="mobile-accordion"]');

        toggles.forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                var targetId = this.getAttribute('data-target');
                var target = document.getElementById(targetId);

                if (!target) {
                    return;
                }

                var isOpen = target.classList.contains('open');

                // Close all other accordions (exclusive opening)
                document.querySelectorAll('.mobile-nav-subitems.open').forEach(function(el) {
                    if (el !== target) {
                        el.classList.remove('open');
                        // Remove expanded class from sibling triggers
                        var siblingTrigger = el.previousElementSibling;
                        if (siblingTrigger) {
                            siblingTrigger.classList.remove('expanded');
                        }
                    }
                });

                // Toggle current accordion
                target.classList.toggle('open', !isOpen);
                this.classList.toggle('expanded', !isOpen);
            });
        });
    }

    /**
     * Initialize utility button behaviors
     */
    function initMobileUtilities() {
        // Language utility - toggle expandable language list
        var langToggle = document.getElementById('mobileUtilityLanguage');
        var langSelector = document.getElementById('mobileLanguageSelector');
        if (langToggle && langSelector) {
            langToggle.addEventListener('click', function() {
                var isExpanded = langSelector.classList.contains('expanded');
                langSelector.classList.toggle('expanded', !isExpanded);
                langToggle.setAttribute('aria-expanded', !isExpanded);
            });
        }

        // Theme utility - cycle through themes
        var themeUtil = document.getElementById('mobileUtilityTheme');
        if (themeUtil) {
            themeUtil.addEventListener('click', function() {
                cycleTheme();
            });
        }
    }

    /**
     * Cycle through theme modes: light -> dark -> system -> light
     */
    function cycleTheme() {
        var current = localStorage.getItem('theme-preference') || 'system';
        var themes = ['light', 'dark', 'system'];
        var nextIndex = (themes.indexOf(current) + 1) % themes.length;
        var next = themes[nextIndex];

        // Try to use existing theme switcher if available (from theme.js)
        if (window.themeSwitcher && typeof window.themeSwitcher.setTheme === 'function') {
            window.themeSwitcher.setTheme(next);
        } else if (window.setTheme && typeof window.setTheme === 'function') {
            // Alternative global API
            window.setTheme(next);
        } else {
            // Fallback: set manually
            localStorage.setItem('theme-preference', next);

            // Apply theme
            var effectiveTheme = next;
            if (next === 'system') {
                effectiveTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', effectiveTheme);
            document.documentElement.setAttribute('data-bs-theme', effectiveTheme);

            // Dispatch event for other components
            window.dispatchEvent(new CustomEvent('themechange', {
                detail: { theme: effectiveTheme }
            }));
        }

        updateThemeIcon(next);
    }

    /**
     * Sync theme icon with current theme preference
     */
    function initThemeIconSync() {
        var stored = localStorage.getItem('theme-preference') || 'system';
        updateThemeIcon(stored);

        // Listen for theme changes from theme.js (dispatches on window)
        window.addEventListener('themechange', function(e) {
            // Re-read from localStorage to get preference (not effective theme)
            var pref = localStorage.getItem('theme-preference') || 'system';
            updateThemeIcon(pref);
        });

        // Also listen for changes in localStorage (cross-tab sync)
        window.addEventListener('storage', function(e) {
            if (e.key === 'theme-preference') {
                updateThemeIcon(e.newValue || 'system');
            }
        });
    }

    /**
     * Update the theme icon display
     */
    function updateThemeIcon(theme) {
        var icons = {
            light: '☀️',
            dark: '🌙',
            system: '💻'
        };

        var iconEl = document.querySelector('.mobile-theme-icon');
        if (iconEl) {
            iconEl.textContent = icons[theme] || icons.system;
        }
    }

    // Expose updateThemeIcon globally
    window.updateMobileThemeIcon = updateThemeIcon;

})();
