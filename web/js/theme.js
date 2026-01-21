/**
 * Theme Switcher - Multi-Instance Support
 * Handles light/dark/system theme switching with localStorage persistence
 * Supports multiple widget instances on the same page
 */

(function() {
    'use strict';

    const STORAGE_KEY = 'theme-preference';
    const THEME_ATTR = 'data-theme';

    class ThemeSwitcher {
        constructor() {
            this.currentTheme = this.getStoredTheme() || this.getSystemTheme();
            this.widgets = [];
            this.headerWidgets = []; // Track header-style widgets
            this.init();
        }

        /**
         * Initialize theme system
         */
        init() {
            // Apply theme immediately to prevent flash
            this.applyTheme(this.currentTheme);

            // Wait for DOM to be ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => this.setup());
            } else {
                this.setup();
            }
        }

        /**
         * Setup after DOM is ready
         */
        setup() {
            // Remove preload class to enable transitions
            setTimeout(() => {
                document.body.classList.remove('preload');
            }, 100);

            // Listen for system theme changes
            this.watchSystemTheme();

            // Setup all theme switcher widgets
            this.setupWidgets();
        }

        /**
         * Setup all theme switcher widgets on the page
         */
        setupWidgets() {
            // Find all theme switcher widgets with wrapper
            const widgetElements = document.querySelectorAll('.theme-switcher');

            widgetElements.forEach(widget => {
                const widgetId = widget.id;
                if (!widgetId) return;

                // Register widget
                this.widgets.push(widgetId);

                // Determine widget type
                const isFloating = widget.classList.contains('theme-switcher-floating');
                const isDropdown = widget.classList.contains('theme-switcher-dropdown');
                const isToggle = widget.classList.contains('theme-switcher-toggle');
                const isSegmented = widget.classList.contains('theme-switcher-segmented');

                // Setup based on type
                if (isFloating) {
                    this.setupFloating(widget);
                } else if (isDropdown) {
                    this.setupDropdown(widget);
                } else if (isToggle) {
                    this.setupToggle(widget);
                } else if (isSegmented) {
                    this.setupSegmented(widget);
                }
            });

            // Setup header-style theme widgets (no .theme-switcher wrapper)
            // These are identified by [data-theme-menu-toggle] not inside .theme-switcher
            this.setupHeaderStyleWidgets();

            // Update all widgets
            this.updateAllWidgets();
        }

        /**
         * Setup header-style theme widgets (navbar dropdowns without .theme-switcher wrapper)
         */
        setupHeaderStyleWidgets() {
            // Find all theme menu toggles
            const toggles = document.querySelectorAll('[data-theme-menu-toggle]');

            toggles.forEach(toggle => {
                // Skip if already inside a .theme-switcher (already handled above)
                if (toggle.closest('.theme-switcher')) {
                    return;
                }

                // Find the associated menu (next sibling with data-theme-menu or .theme-switcher-menu)
                const menu = toggle.nextElementSibling;
                if (!menu || (!menu.hasAttribute('data-theme-menu') && !menu.classList.contains('theme-switcher-menu'))) {
                    return;
                }

                // Register this header-style widget for updates
                this.headerWidgets.push({ toggle, menu });

                // Setup theme options for this header-style widget
                const themeOptions = menu.querySelectorAll('[data-theme-option]');
                themeOptions.forEach(option => {
                    option.addEventListener('click', (e) => {
                        e.preventDefault();
                        const theme = option.getAttribute('data-theme-option');
                        this.setTheme(theme);
                    });
                });
            });
        }

        /**
         * Setup floating widget
         */
        setupFloating(widget) {
            const toggleBtn = widget.querySelector('[data-theme-menu-toggle]');
            const menu = widget.querySelector('[data-theme-menu]');

            if (toggleBtn && menu) {
                toggleBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    menu.classList.toggle('show');

                    // Close other floating menus
                    document.querySelectorAll('.theme-switcher-floating .theme-switcher-menu').forEach(m => {
                        if (m !== menu) m.classList.remove('show');
                    });
                });

                // Close menu when clicking outside
                document.addEventListener('click', () => {
                    menu.classList.remove('show');
                });

                menu.addEventListener('click', (e) => {
                    e.stopPropagation();
                });
            }

            // Theme options
            this.setupThemeOptions(widget);
        }

        /**
         * Setup dropdown widget
         */
        setupDropdown(widget) {
            // Theme options (Bootstrap handles dropdown toggle)
            this.setupThemeOptions(widget);
        }

        /**
         * Setup toggle widget
         */
        setupToggle(widget) {
            const toggleInput = widget.querySelector('[data-theme-toggle]');

            if (toggleInput) {
                // Set initial state
                const currentTheme = this.getStoredTheme() || this.getSystemTheme();
                toggleInput.checked = (currentTheme === 'dark');

                // Handle toggle
                toggleInput.addEventListener('change', (e) => {
                    const theme = e.target.checked ? 'dark' : 'light';
                    this.setTheme(theme);
                });
            }
        }

        /**
         * Setup segmented control widget
         */
        setupSegmented(widget) {
            const control = widget.querySelector('.theme-segmented-control');
            const buttons = widget.querySelectorAll('[data-theme-option]');
            const indicator = widget.querySelector('.theme-segment-indicator');

            if (!control || buttons.length === 0) return;

            // Setup buttons
            buttons.forEach(button => {
                button.addEventListener('click', () => {
                    const theme = button.getAttribute('data-theme-option');
                    this.setTheme(theme);
                });
            });

            // Position indicator
            this.updateSegmentedIndicator(widget);
        }

        /**
         * Setup theme options (common for floating and dropdown)
         */
        setupThemeOptions(widget) {
            const themeOptions = widget.querySelectorAll('[data-theme-option]');

            themeOptions.forEach(option => {
                option.addEventListener('click', (e) => {
                    e.preventDefault();
                    const theme = option.getAttribute('data-theme-option');
                    this.setTheme(theme);

                    // Close floating menu if applicable
                    const menu = widget.querySelector('[data-theme-menu]');
                    if (menu) {
                        menu.classList.remove('show');
                    }
                });
            });
        }

        /**
         * Get stored theme preference
         */
        getStoredTheme() {
            try {
                return localStorage.getItem(STORAGE_KEY);
            } catch (e) {
                console.warn('localStorage not available:', e);
                return null;
            }
        }

        /**
         * Store theme preference
         */
        storeTheme(theme) {
            try {
                if (theme === 'system') {
                    localStorage.removeItem(STORAGE_KEY);
                } else {
                    localStorage.setItem(STORAGE_KEY, theme);
                }
            } catch (e) {
                console.warn('localStorage not available:', e);
            }
        }

        /**
         * Get system theme preference
         */
        getSystemTheme() {
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                return 'dark';
            }
            return 'light';
        }

        /**
         * Watch for system theme changes
         */
        watchSystemTheme() {
            if (!window.matchMedia) return;

            const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');

            const handler = (e) => {
                if (!this.getStoredTheme() || this.getStoredTheme() === 'system') {
                    this.applyTheme(e.matches ? 'dark' : 'light');
                }
            };

            // Modern browsers
            if (darkModeQuery.addEventListener) {
                darkModeQuery.addEventListener('change', handler);
            }
            // Older browsers
            else if (darkModeQuery.addListener) {
                darkModeQuery.addListener(handler);
            }
        }

        /**
         * Apply theme to document
         */
        applyTheme(theme) {
            const effectiveTheme = theme === 'system' ? this.getSystemTheme() : theme;

            // Apply to document - set both attributes for our CSS and Bootstrap 5.3+
            document.documentElement.setAttribute(THEME_ATTR, effectiveTheme);
            document.documentElement.setAttribute('data-bs-theme', effectiveTheme);

            // Store current theme
            this.currentTheme = effectiveTheme;

            // Update all widgets
            this.updateAllWidgets();

            // Dispatch custom event
            window.dispatchEvent(new CustomEvent('themechange', {
                detail: { theme: effectiveTheme }
            }));
        }

        /**
         * Set theme and store preference
         */
        setTheme(theme) {
            this.storeTheme(theme);
            this.applyTheme(theme);
        }

        /**
         * Toggle between light and dark
         */
        toggleTheme() {
            const newTheme = this.currentTheme === 'dark' ? 'light' : 'dark';
            this.setTheme(newTheme);
        }

        /**
         * Update all widget instances
         */
        updateAllWidgets() {
            const storedPreference = this.getStoredTheme() || 'system';

            this.widgets.forEach(widgetId => {
                const widget = document.getElementById(widgetId);
                if (!widget) return;

                // Update based on widget type
                if (widget.classList.contains('theme-switcher-floating')) {
                    this.updateFloating(widget, storedPreference);
                } else if (widget.classList.contains('theme-switcher-dropdown')) {
                    this.updateDropdown(widget, storedPreference);
                } else if (widget.classList.contains('theme-switcher-toggle')) {
                    this.updateToggle(widget);
                } else if (widget.classList.contains('theme-switcher-segmented')) {
                    this.updateSegmented(widget, storedPreference);
                }
            });

            // Update header-style widgets
            this.headerWidgets.forEach(({ toggle, menu }) => {
                this.updateHeaderWidget(toggle, menu, storedPreference);
            });
        }

        /**
         * Update header-style widget
         */
        updateHeaderWidget(toggle, menu, storedPreference) {
            // Update active state on menu options
            const themeOptions = menu.querySelectorAll('[data-theme-option]');
            themeOptions.forEach(option => {
                const theme = option.getAttribute('data-theme-option');
                if (theme === storedPreference) {
                    option.classList.add('active');
                } else {
                    option.classList.remove('active');
                }
            });

            // Update toggle icon
            const iconEl = toggle.querySelector('.theme-switcher-icon');
            if (iconEl) {
                const iconMap = { 'light': '☀️', 'dark': '🌙', 'system': '💻' };
                iconEl.textContent = iconMap[storedPreference] || iconMap.system;
            }
        }

        /**
         * Update floating widget
         */
        updateFloating(widget, storedPreference) {
            // Update active state on theme options
            const themeOptions = widget.querySelectorAll('[data-theme-option]');
            themeOptions.forEach(option => {
                const theme = option.getAttribute('data-theme-option');
                if (theme === storedPreference) {
                    option.classList.add('active');
                } else {
                    option.classList.remove('active');
                }
            });

            // Update toggle button icon
            const toggleBtn = widget.querySelector('[data-theme-menu-toggle]');
            if (toggleBtn) {
                const iconMap = { 'light': '☀️', 'dark': '🌙', 'system': '💻' };
                const icon = iconMap[storedPreference] || iconMap.system;
                const iconSpan = toggleBtn.querySelector('.theme-switcher-icon');
                if (iconSpan) {
                    iconSpan.textContent = icon;
                }
            }
        }

        /**
         * Update dropdown widget
         */
        updateDropdown(widget, storedPreference) {
            // Update active state
            const themeOptions = widget.querySelectorAll('[data-theme-option]');
            themeOptions.forEach(option => {
                const theme = option.getAttribute('data-theme-option');
                if (theme === storedPreference) {
                    option.classList.add('active');
                } else {
                    option.classList.remove('active');
                }
            });

            // Update button icon
            const toggleBtn = widget.querySelector('[data-theme-menu-toggle]');
            if (toggleBtn) {
                const iconMap = { 'light': '☀️', 'dark': '🌙', 'system': '💻' };
                const icon = iconMap[storedPreference] || iconMap.system;
                const iconSpan = toggleBtn.querySelector('.theme-switcher-icon');
                if (iconSpan) {
                    iconSpan.textContent = icon;
                }
            }
        }

        /**
         * Update toggle widget
         */
        updateToggle(widget) {
            const toggleInput = widget.querySelector('[data-theme-toggle]');
            if (toggleInput) {
                toggleInput.checked = (this.currentTheme === 'dark');
            }
        }

        /**
         * Update segmented control widget
         */
        updateSegmented(widget, storedPreference) {
            const buttons = widget.querySelectorAll('[data-theme-option]');

            buttons.forEach(button => {
                const theme = button.getAttribute('data-theme-option');
                if (theme === storedPreference) {
                    button.classList.add('active');
                } else {
                    button.classList.remove('active');
                }
            });

            // Update indicator position
            this.updateSegmentedIndicator(widget);
        }

        /**
         * Update segmented control indicator position
         */
        updateSegmentedIndicator(widget) {
            const storedPreference = this.getStoredTheme() || 'system';
            const activeButton = widget.querySelector(`[data-theme-option="${storedPreference}"]`);
            const indicator = widget.querySelector('.theme-segment-indicator');

            if (activeButton && indicator) {
                const rect = activeButton.getBoundingClientRect();
                const controlRect = widget.querySelector('.theme-segmented-control').getBoundingClientRect();

                indicator.style.width = rect.width + 'px';
                indicator.style.height = rect.height + 'px';
                indicator.style.left = (rect.left - controlRect.left) + 'px';
                indicator.style.top = (rect.top - controlRect.top) + 'px';
            }
        }

        /**
         * Get current effective theme
         */
        getCurrentTheme() {
            return this.currentTheme;
        }
    }

    // Initialize theme switcher
    window.themeSwitcher = new ThemeSwitcher();

    // Expose API
    window.setTheme = (theme) => window.themeSwitcher.setTheme(theme);
    window.toggleTheme = () => window.themeSwitcher.toggleTheme();
    window.getCurrentTheme = () => window.themeSwitcher.getCurrentTheme();

})();
