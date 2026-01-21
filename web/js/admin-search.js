/**
 * Admin Global Search
 * Handles expandable search input, AJAX requests, keyboard navigation
 */

(function($) {
    'use strict';

    var AdminSearch = {
        // DOM elements
        $container: null,
        $toggle: null,
        $input: null,
        $close: null,
        $results: null,
        $resultsContent: null,

        // State
        isOpen: false,
        isLoading: false,
        debounceTimer: null,
        currentQuery: '',
        selectedIndex: -1,
        resultItems: [],

        // Configuration (can be overridden via data attributes)
        config: {
            debounceMs: 300,
            minQueryLength: 2,
            searchUrl: '/admin/search/query'
        },

        /**
         * Initialize search functionality
         */
        init: function() {
            this.$container = $('#admin-global-search');
            if (!this.$container.length) {
                return;
            }

            this.$toggle = $('#admin-search-toggle');
            this.$input = $('#admin-search-input');
            this.$close = $('#admin-search-close');
            this.$results = $('#admin-search-results');
            this.$resultsContent = this.$results.find('.admin-search-results-content');

            // Get config from data attributes
            if (this.$container.data('debounce')) {
                this.config.debounceMs = parseInt(this.$container.data('debounce'), 10);
            }
            if (this.$container.data('min-length')) {
                this.config.minQueryLength = parseInt(this.$container.data('min-length'), 10);
            }
            if (this.$container.data('url')) {
                this.config.searchUrl = this.$container.data('url');
            }

            this.bindEvents();
        },

        /**
         * Bind event listeners
         */
        bindEvents: function() {
            var self = this;

            // Toggle button click
            this.$toggle.on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.open();
            });

            // Close button click
            this.$close.on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.close();
            });

            // Input events
            this.$input.on('input', function() {
                self.onInput($(this).val());
            });

            this.$input.on('keydown', function(e) {
                self.onKeyDown(e);
            });

            // Prevent form submission
            this.$input.on('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                }
            });

            // Click outside to close
            $(document).on('click', function(e) {
                if (self.isOpen && !$(e.target).closest('.admin-global-search').length) {
                    self.close();
                }
            });

            // Global keyboard shortcut (Ctrl+/ or Cmd+/)
            $(document).on('keydown', function(e) {
                // Ctrl+/ or Cmd+/ to toggle
                if ((e.ctrlKey || e.metaKey) && e.key === '/') {
                    e.preventDefault();
                    if (self.isOpen) {
                        self.close();
                    } else {
                        self.open();
                    }
                    return;
                }

                // Also support just / when not in an input
                if (e.key === '/' && !self.isOpen) {
                    var tagName = (e.target.tagName || '').toLowerCase();
                    if (tagName !== 'input' && tagName !== 'textarea' && !$(e.target).is('[contenteditable]')) {
                        e.preventDefault();
                        self.open();
                    }
                }
            });
        },

        /**
         * Open search
         */
        open: function() {
            this.isOpen = true;
            this.$container.addClass('active');
            this.$input.focus();
        },

        /**
         * Close search
         */
        close: function() {
            this.isOpen = false;
            this.$container.removeClass('active has-results');
            this.$input.val('');
            this.$resultsContent.empty();
            this.currentQuery = '';
            this.selectedIndex = -1;
            this.resultItems = [];

            // Clear any pending debounce
            if (this.debounceTimer) {
                clearTimeout(this.debounceTimer);
                this.debounceTimer = null;
            }
        },

        /**
         * Handle input changes with debouncing
         */
        onInput: function(query) {
            var self = this;

            // Clear previous timer
            if (this.debounceTimer) {
                clearTimeout(this.debounceTimer);
            }

            query = query.trim();

            // Clear results if query too short
            if (query.length < this.config.minQueryLength) {
                this.$container.removeClass('has-results');
                this.$resultsContent.empty();
                this.currentQuery = '';
                this.resultItems = [];
                this.selectedIndex = -1;
                return;
            }

            // Debounce the search
            this.debounceTimer = setTimeout(function() {
                self.search(query);
            }, this.config.debounceMs);
        },

        /**
         * Perform AJAX search
         */
        search: function(query) {
            var self = this;

            // Skip if same query
            if (query === this.currentQuery && !this.isLoading) {
                return;
            }

            this.currentQuery = query;
            this.isLoading = true;
            this.showLoading();

            $.ajax({
                url: this.config.searchUrl,
                method: 'GET',
                data: { q: query },
                dataType: 'json',
                headers: {
                    'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    self.isLoading = false;

                    // Ignore stale responses
                    if (response.query !== self.currentQuery) {
                        return;
                    }

                    if (response.success && response.totalCount > 0) {
                        self.renderResults(response.results, query);
                    } else {
                        self.showEmpty(query);
                    }
                },
                error: function(xhr, status, error) {
                    self.isLoading = false;
                    console.error('Admin search error:', error);
                    self.showError();
                }
            });
        },

        /**
         * Show loading state
         */
        showLoading: function() {
            this.$container.addClass('has-results');
            this.$resultsContent.html(
                '<div class="admin-search-loading">' +
                    '<i class="fas fa-spinner"></i>' +
                    '<span>Searching...</span>' +
                '</div>'
            );
            this.resultItems = [];
            this.selectedIndex = -1;
        },

        /**
         * Show empty results
         */
        showEmpty: function(query) {
            this.$container.addClass('has-results');
            this.$resultsContent.html(
                '<div class="admin-search-empty">' +
                    '<i class="fas fa-search"></i>' +
                    '<span>No results found for "' + this.escapeHtml(query) + '"</span>' +
                '</div>'
            );
            this.resultItems = [];
            this.selectedIndex = -1;
        },

        /**
         * Show error state
         */
        showError: function() {
            this.$container.addClass('has-results');
            this.$resultsContent.html(
                '<div class="admin-search-empty">' +
                    '<i class="fas fa-exclamation-triangle"></i>' +
                    '<span>Search error. Please try again.</span>' +
                '</div>'
            );
            this.resultItems = [];
            this.selectedIndex = -1;
        },

        /**
         * Render search results
         */
        renderResults: function(results, query) {
            var self = this;
            var html = '';
            this.resultItems = [];

            $.each(results, function(key, category) {
                html += '<div class="admin-search-category">';
                html += '<div class="admin-search-category-header">';
                html += '<i class="' + self.escapeHtml(category.icon) + '"></i>';
                html += '<span>' + self.escapeHtml(category.label) + '</span>';
                html += '</div>';

                $.each(category.items, function(i, item) {
                    var itemIndex = self.resultItems.length;
                    self.resultItems.push(item);

                    html += '<a href="' + self.escapeHtml(item.url) + '" ';
                    html += 'class="admin-search-item" ';
                    html += 'data-index="' + itemIndex + '">';
                    html += '<div class="admin-search-item-title">';
                    html += self.highlightMatch(item.title, query);
                    html += '</div>';
                    if (item.description) {
                        html += '<div class="admin-search-item-description">';
                        html += self.highlightMatch(item.description, query);
                        html += '</div>';
                    }
                    html += '</a>';
                });

                html += '</div>';
            });

            this.$container.addClass('has-results');
            this.$resultsContent.html(html);
            this.selectedIndex = -1;

            // Bind hover events to result items
            this.$resultsContent.find('.admin-search-item').on('mouseenter', function() {
                self.selectedIndex = parseInt($(this).data('index'), 10);
                self.updateSelection();
            });
        },

        /**
         * Highlight matching text in result
         */
        highlightMatch: function(text, query) {
            if (!text) {
                return '';
            }

            // Escape HTML first
            text = this.escapeHtml(String(text));

            // Split query into words
            var words = query.toLowerCase().split(/\s+/);

            words.forEach(function(word) {
                if (word.length >= 2) {
                    // Escape regex special characters
                    var escapedWord = word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    var regex = new RegExp('(' + escapedWord + ')', 'gi');
                    text = text.replace(regex, '<span class="admin-search-highlight">$1</span>');
                }
            });

            return text;
        },

        /**
         * Handle keyboard navigation
         */
        onKeyDown: function(e) {
            var key = e.key;

            // Escape to close
            if (key === 'Escape') {
                e.preventDefault();
                this.close();
                return;
            }

            // Only handle navigation if we have results
            if (!this.resultItems.length) {
                return;
            }

            // Arrow down
            if (key === 'ArrowDown') {
                e.preventDefault();
                this.selectedIndex = Math.min(this.selectedIndex + 1, this.resultItems.length - 1);
                this.updateSelection();
                return;
            }

            // Arrow up
            if (key === 'ArrowUp') {
                e.preventDefault();
                this.selectedIndex = Math.max(this.selectedIndex - 1, -1);
                this.updateSelection();
                return;
            }

            // Enter to navigate
            if (key === 'Enter') {
                e.preventDefault();
                if (this.selectedIndex >= 0 && this.resultItems[this.selectedIndex]) {
                    window.location.href = this.resultItems[this.selectedIndex].url;
                }
                return;
            }

            // Tab to select next (with shift for previous)
            if (key === 'Tab') {
                e.preventDefault();
                if (e.shiftKey) {
                    this.selectedIndex = Math.max(this.selectedIndex - 1, 0);
                } else {
                    this.selectedIndex = Math.min(this.selectedIndex + 1, this.resultItems.length - 1);
                }
                this.updateSelection();
                return;
            }
        },

        /**
         * Update visual selection
         */
        updateSelection: function() {
            var self = this;

            // Remove active class from all items
            this.$resultsContent.find('.admin-search-item').removeClass('active');

            if (this.selectedIndex >= 0) {
                var $item = this.$resultsContent.find('.admin-search-item[data-index="' + this.selectedIndex + '"]');
                $item.addClass('active');

                // Scroll into view if needed
                var container = this.$results[0];
                var item = $item[0];

                if (item && container) {
                    var itemTop = item.offsetTop;
                    var itemBottom = itemTop + item.offsetHeight;
                    var containerTop = container.scrollTop;
                    var containerBottom = containerTop + container.offsetHeight;

                    if (itemTop < containerTop) {
                        container.scrollTop = itemTop - 8;
                    } else if (itemBottom > containerBottom) {
                        container.scrollTop = itemBottom - container.offsetHeight + 8;
                    }
                }
            }
        },

        /**
         * Escape HTML to prevent XSS
         */
        escapeHtml: function(text) {
            if (text === null || text === undefined) {
                return '';
            }
            var div = document.createElement('div');
            div.textContent = String(text);
            return div.innerHTML;
        }
    };

    // Initialize when document ready
    $(document).ready(function() {
        AdminSearch.init();
    });

    // Expose for external use if needed
    window.AdminSearch = AdminSearch;

})(jQuery);
