/**
 * Admin Panel JavaScript
 * Handles sidebar toggle, quick actions, and flash messages
 */
console.log('Admin.js file loaded');

(function($) {
    'use strict';
    console.log('Admin.js IIFE executing, jQuery:', typeof $);

    /**
     * Initialize sidebar search functionality
     */
    function initSidebarSearch() {
        var $input = $('#sidebar-search-input');
        var $clearBtn = $('#sidebar-search-clear');
        var $noResults = $('#sidebar-no-results');
        var $navItems = $('.admin-nav .nav-item');
        var $groupHeaders = $('.sidebar-group-header');
        var STORAGE_KEY = 'admin-sidebar-search';

        if (!$input.length) {
            return;
        }

        /**
         * Filter menu items based on search query
         */
        function filterMenu(query) {
            query = query.toLowerCase().trim();
            var hasResults = false;

            // Reset all items if query is empty
            if (!query) {
                $navItems.removeClass('search-hidden search-match');
                $groupHeaders.removeClass('search-hidden search-match');
                $noResults.removeClass('show');
                $input.removeClass('has-value');
                return;
            }

            $input.addClass('has-value');

            // Track which groups have visible items
            var groupVisibility = {};

            // Filter each nav item
            $navItems.each(function() {
                var $item = $(this);
                var $link = $item.find('.nav-link');

                // Get searchable text: label + keywords
                var label = ($link.data('label') || '').toLowerCase();
                var keywords = ($link.data('keywords') || '').toLowerCase();
                var searchText = label + ' ' + keywords;

                // Check if query matches
                var matches = searchText.indexOf(query) !== -1;

                // Track group visibility
                var group = $link.data('group');
                if (matches && group) {
                    groupVisibility[group] = true;
                }

                if (matches) {
                    $item.removeClass('search-hidden').addClass('search-match');
                    hasResults = true;
                } else {
                    $item.addClass('search-hidden').removeClass('search-match');
                }
            });

            // Update group header visibility
            $groupHeaders.each(function() {
                var $header = $(this);
                var group = $header.data('group');
                if (groupVisibility[group]) {
                    $header.removeClass('search-hidden').addClass('search-match');
                } else {
                    $header.addClass('search-hidden').removeClass('search-match');
                }
            });

            // Show/hide no results message
            if (hasResults) {
                $noResults.removeClass('show');
            } else {
                $noResults.addClass('show');
            }
        }

        /**
         * Save search query to sessionStorage
         */
        function saveSearchQuery(query) {
            try {
                if (query) {
                    sessionStorage.setItem(STORAGE_KEY, query);
                } else {
                    sessionStorage.removeItem(STORAGE_KEY);
                }
            } catch (e) {
                // sessionStorage not available
            }
        }

        /**
         * Restore search query from sessionStorage
         */
        function restoreSearchQuery() {
            try {
                var savedQuery = sessionStorage.getItem(STORAGE_KEY);
                if (savedQuery) {
                    $input.val(savedQuery);
                    filterMenu(savedQuery);
                }
            } catch (e) {
                // sessionStorage not available
            }
        }

        // Debounce function for performance
        var debounceTimer;
        function debounce(func, wait) {
            return function() {
                var context = this;
                var args = arguments;
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    func.apply(context, args);
                }, wait);
            };
        }

        // Handle input
        $input.on('input', debounce(function() {
            var query = $(this).val();
            filterMenu(query);
            saveSearchQuery(query);
        }, 150));

        // Handle clear button
        $clearBtn.on('click', function() {
            $input.val('').focus();
            filterMenu('');
            saveSearchQuery('');
        });

        // Handle Escape key to clear search
        $input.on('keydown', function(e) {
            if (e.key === 'Escape') {
                if ($(this).val()) {
                    $(this).val('');
                    filterMenu('');
                    saveSearchQuery('');
                    e.stopPropagation(); // Prevent closing mobile sidebar
                } else {
                    $(this).blur();
                }
            }
        });

        // Keyboard shortcut: Ctrl+K or / to focus search
        $(document).on('keydown', function(e) {
            // Ctrl+K or Cmd+K
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                $input.focus().select();
                return;
            }

            // / key (only if not already in an input)
            if (e.key === '/' && !$(e.target).is('input, textarea, select, [contenteditable]')) {
                e.preventDefault();
                $input.focus().select();
            }
        });

        // Restore saved search on page load
        restoreSearchQuery();
    }

    /**
     * Initialize sidebar toggle for mobile
     */
    function initSidebarToggle() {
        var $sidebar = $('#admin-sidebar');
        var $overlay = $('#sidebar-overlay');
        var $toggleBtn = $('#sidebar-toggle-mobile');

        // Toggle sidebar on button click
        $toggleBtn.on('click', function(e) {
            e.preventDefault();
            $sidebar.toggleClass('show');
            $overlay.toggleClass('show');
        });

        // Close sidebar when clicking overlay
        $overlay.on('click', function() {
            $sidebar.removeClass('show');
            $overlay.removeClass('show');
        });

        // Close sidebar on Escape key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $sidebar.hasClass('show')) {
                $sidebar.removeClass('show');
                $overlay.removeClass('show');
            }
        });

        // Close sidebar when clicking a nav link on mobile
        $('.admin-nav .nav-link').on('click', function() {
            if ($(window).width() < 768) {
                $sidebar.removeClass('show');
                $overlay.removeClass('show');
            }
        });
    }

    /**
     * Initialize quick action buttons
     */
    function initQuickActions() {
        // Clear Cache button
        $('#btn-clear-cache').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var actionUrl = $btn.data('action');

            if (!confirm('Are you sure you want to clear the cache?')) {
                return;
            }

            performQuickAction($btn, actionUrl);
        });

        // Maintenance Mode Toggle Switch
        var $maintenanceSwitch = $('#maintenance-switch');
        console.log('Maintenance switch found:', $maintenanceSwitch.length);
        if ($maintenanceSwitch.length) {
            console.log('Attaching click event to maintenance switch');
            $maintenanceSwitch.on('click', function(e) {
                console.log('Maintenance switch clicked!');
                var $switch = $(this);
                var actionUrl = $switch.data('action');
                // For click event, check the NEW state (after click)
                var isEnabling = $switch.is(':checked');
                var message = isEnabling
                    ? 'Are you sure you want to enable maintenance mode? Users will not be able to access the site.'
                    : 'Are you sure you want to disable maintenance mode?';

                if (!confirm(message)) {
                    // Revert the switch if user cancels
                    e.preventDefault();
                    return false;
                }

                performMaintenanceToggle($switch, actionUrl);
            });
        }
    }

    /**
     * Perform maintenance mode toggle via AJAX
     */
    function performMaintenanceToggle($switch, actionUrl) {
        $switch.prop('disabled', true);

        $.ajax({
            url: actionUrl,
            type: 'POST',
            dataType: 'json',
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    showFlashMessage('success', response.message);
                    // Reload to update UI state
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    showFlashMessage('danger', response.message || 'An error occurred.');
                    // Revert switch on error
                    $switch.prop('checked', !$switch.is(':checked'));
                }
            },
            error: function(xhr) {
                var message = 'An error occurred. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showFlashMessage('danger', message);
                // Revert switch on error
                $switch.prop('checked', !$switch.is(':checked'));
            },
            complete: function() {
                $switch.prop('disabled', false);
            }
        });
    }

    /**
     * Perform a quick action via AJAX
     */
    function performQuickAction($btn, actionUrl) {
        var originalHtml = $btn.html();

        // Set loading state
        $btn.addClass('btn-loading').prop('disabled', true);

        $.ajax({
            url: actionUrl,
            type: 'POST',
            dataType: 'json',
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    showFlashMessage('success', response.message);
                } else {
                    showFlashMessage('danger', response.message || 'An error occurred.');
                }
            },
            error: function(xhr, status, error) {
                var message = 'An error occurred. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showFlashMessage('danger', message);
            },
            complete: function() {
                // Remove loading state
                $btn.removeClass('btn-loading').prop('disabled', false).html(originalHtml);
            }
        });
    }

    /**
     * Show flash message
     */
    function showFlashMessage(type, message) {
        var alertClass = 'alert-' + type;
        var iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';

        var $alert = $('<div>')
            .addClass('alert ' + alertClass + ' alert-dismissible fade show')
            .attr('role', 'alert')
            .html(
                '<i class="fas ' + iconClass + ' me-2"></i>' +
                message +
                '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            );

        // Insert at the top of main content
        var $container = $('#admin-main .container-fluid');
        var $title = $container.find('h1').first();

        if ($title.length) {
            $title.after($alert);
        } else {
            $container.prepend($alert);
        }

        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $alert.fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * Get the parent admin section from a URL path
     * e.g., '/admin/variables/create' -> 'variables'
     *       '/admin/users' -> 'users'
     */
    function getAdminSection(path) {
        // Match pattern: /admin/{section} or /{lang}/admin/{section}
        var match = path.match(/\/admin\/([^\/\?]+)/);
        return match ? match[1] : null;
    }

    /**
     * Highlight the parent section menu item when on sub-pages
     * e.g., when on /admin/variables/create, highlight the "Variables" menu item
     */
    function highlightParentSection() {
        var $sidebar = $('#admin-sidebar');
        var currentPath = window.location.pathname;
        var currentSection = getAdminSection(currentPath);

        if (!currentSection) {
            return;
        }

        // Find the nav link that matches this section
        $sidebar.find('.nav-link').each(function() {
            var $link = $(this);
            var href = $link.attr('href');

            if (!href) return;

            var linkSection = getAdminSection(href);

            // If this link's section matches current section and it's not already active
            if (linkSection === currentSection && !$link.hasClass('active')) {
                $link.addClass('section-active');
            }
        });
    }

    /**
     * Scroll sidebar to show active menu item
     * Preserves scroll position when navigating within the same admin section
     * Positions the active item in the center when entering a new section
     */
    function scrollToActiveMenuItem() {
        var $sidebar = $('#admin-sidebar');
        var $activeLink = $sidebar.find('.nav-link.active, .nav-link.section-active');
        var STORAGE_KEY = 'admin-sidebar-scroll';
        var SECTION_KEY = 'admin-sidebar-section';

        // Get current section from URL
        var currentPath = window.location.pathname;
        var currentSection = getAdminSection(currentPath);

        // Try to restore scroll position if we're in the same section
        try {
            var savedSection = sessionStorage.getItem(SECTION_KEY);
            var savedScroll = sessionStorage.getItem(STORAGE_KEY);

            if (savedSection && savedScroll && savedSection === currentSection) {
                // Same section - restore saved scroll position
                $sidebar.scrollTop(parseInt(savedScroll, 10));
                return;
            }
        } catch (e) {
            // sessionStorage not available, continue with default behavior
        }

        // Different section or no saved data - scroll to active item
        if (!$activeLink.length) {
            return;
        }

        // Get the offset relative to the sidebar's scrollable content
        var sidebarTop = $sidebar.offset().top;
        var linkTop = $activeLink.offset().top;
        var sidebarHeight = $sidebar.height();
        var linkHeight = $activeLink.outerHeight();
        var currentScroll = $sidebar.scrollTop();

        // Calculate the link's position relative to sidebar viewport
        var linkRelativeTop = linkTop - sidebarTop;

        // Calculate scroll position to center the active item
        var targetScroll = currentScroll + linkRelativeTop - (sidebarHeight / 2) + (linkHeight / 2);

        // Ensure we don't scroll to negative values
        targetScroll = Math.max(0, targetScroll);

        // Scroll to the active item (no animation on page load for instant positioning)
        $sidebar.scrollTop(targetScroll);
    }

    /**
     * Save sidebar scroll position before navigation
     * Called on beforeunload and when clicking nav links
     */
    function saveSidebarScrollPosition() {
        var $sidebar = $('#admin-sidebar');
        var STORAGE_KEY = 'admin-sidebar-scroll';
        var SECTION_KEY = 'admin-sidebar-section';

        var currentPath = window.location.pathname;
        var currentSection = getAdminSection(currentPath);

        try {
            sessionStorage.setItem(STORAGE_KEY, $sidebar.scrollTop());
            if (currentSection) {
                sessionStorage.setItem(SECTION_KEY, currentSection);
            }
        } catch (e) {
            // sessionStorage not available, ignore
        }
    }

    /**
     * Initialize theme toggle
     */
    function initThemeToggle() {
        var $toggleBtn = $('#admin-theme-toggle');
        var STORAGE_KEY = 'theme-preference';

        if (!$toggleBtn.length) {
            return;
        }

        $toggleBtn.on('click', function() {
            var currentTheme = document.documentElement.getAttribute('data-theme');
            var newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            // Apply theme
            document.documentElement.setAttribute('data-theme', newTheme);
            document.documentElement.setAttribute('data-bs-theme', newTheme);

            // Save preference
            try {
                localStorage.setItem(STORAGE_KEY, newTheme);
            } catch (e) {
                // localStorage not available
            }
        });
    }

    /**
     * Handle window resize
     */
    function handleResize() {
        var $sidebar = $('#admin-sidebar');
        var $overlay = $('#sidebar-overlay');

        // Close mobile sidebar when resizing to desktop
        if ($(window).width() >= 768) {
            $sidebar.removeClass('show');
            $overlay.removeClass('show');
        }
    }

    /**
     * Initialize all admin functions
     */
    function init() {
        console.log('Admin JS init() called');
        initSidebarSearch();
        initSidebarToggle();
        initQuickActions();
        initThemeToggle();
        console.log('Admin JS init() completed');
        highlightParentSection();
        scrollToActiveMenuItem();

        // Save sidebar scroll position before leaving page
        $(window).on('beforeunload', saveSidebarScrollPosition);

        // Also save on link clicks (more reliable than beforeunload in some browsers)
        $(document).on('click', 'a[href]', function() {
            saveSidebarScrollPosition();
        });

        // Handle window resize
        $(window).on('resize', handleResize);

        // Remove preload class after page loads
        setTimeout(function() {
            $('body.preload').removeClass('preload');
        }, 100);
    }

    // Initialize when document is ready
    $(document).ready(init);

})(jQuery);
