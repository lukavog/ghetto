/**
 * Scroll Navigation Module
 * Provides scroll-to-top and section navigation functionality
 */
(function() {
    'use strict';

    // Prevent double initialization
    if (window.ScrollNavigation) {
        return;
    }

    /**
     * ScrollNavigation Module
     */
    var ScrollNavigation = {
        // Configuration
        scrollToTopConfig: null,
        sectionNavConfig: null,

        // State
        scrollToTopBtn: null,
        sectionNav: null,
        sections: [],
        currentSectionIndex: 0,
        ticking: false,
        scrollHandlerBound: false,
        isScrollingProgrammatically: false,

        /**
         * Initialize Scroll to Top functionality
         * @param {Object} config Configuration options
         */
        initScrollToTop: function(config) {
            this.scrollToTopConfig = config || {};
            this.scrollToTopBtn = document.getElementById('scroll-to-top-btn');

            if (!this.scrollToTopBtn) {
                return;
            }

            // Bind scroll handler
            this.bindScrollHandler();

            // Bind click handler
            this.scrollToTopBtn.addEventListener('click', this.scrollToTop.bind(this));

            // Initial visibility check
            this.updateScrollToTopVisibility();
        },

        /**
         * Initialize Section Navigation functionality
         * @param {Object} config Configuration options
         */
        initSectionNav: function(config) {
            this.sectionNavConfig = config || {};
            this.sectionNav = document.getElementById('section-nav');

            if (!this.sectionNav) {
                return;
            }

            // Find sections
            this.findSections();

            if (this.sections.length === 0) {
                // No sections found, keep navigation hidden
                return;
            }

            // Build dots
            if (this.sectionNavConfig.showDots) {
                this.buildDots();
            }

            // Bind arrow handlers
            this.bindArrowHandlers();

            // Bind scroll handler (shared with scroll-to-top)
            this.bindScrollHandler();

            // Initial state update - force update even if index is 0
            this.currentSectionIndex = -1; // Force update
            this.updateSectionNav();

            // Show navigation
            this.sectionNav.classList.add('visible');
        },

        /**
         * Find sections on the page
         */
        findSections: function() {
            var selector;

            if (this.sectionNavConfig.sectionClass) {
                selector = '.' + this.sectionNavConfig.sectionClass;
            } else {
                selector = this.sectionNavConfig.sectionSelector || '[data-section]';
            }

            this.sections = Array.prototype.slice.call(document.querySelectorAll(selector));
        },

        /**
         * Build dot indicators for sections
         */
        buildDots: function() {
            var dotsContainer = this.sectionNav.querySelector('.section-nav-dots');
            if (!dotsContainer) {
                return;
            }

            var self = this;
            var sectionAttr = this.sectionNavConfig.sectionAttribute || 'data-section';

            this.sections.forEach(function(section, index) {
                var dot = document.createElement('button');
                dot.className = 'section-nav-dot';
                dot.type = 'button';
                dot.setAttribute('aria-label', 'Go to section ' + (index + 1));

                // Get section label
                var label = section.getAttribute(sectionAttr) ||
                           section.getAttribute('data-section-label');

                // Try to get label from heading if not specified
                if (!label) {
                    var heading = section.querySelector('h1, h2, h3');
                    if (heading) {
                        label = heading.textContent.trim();
                    }
                }

                if (label) {
                    dot.setAttribute('data-label', label);
                    dot.setAttribute('aria-label', 'Go to ' + label);
                    dot.title = label;
                }

                // Click handler
                dot.addEventListener('click', function() {
                    self.scrollToSection(index);
                });

                dotsContainer.appendChild(dot);
            });
        },

        /**
         * Bind arrow button handlers
         */
        bindArrowHandlers: function() {
            var self = this;
            var upBtn = this.sectionNav.querySelector('.section-nav-up');
            var downBtn = this.sectionNav.querySelector('.section-nav-down');

            if (upBtn) {
                upBtn.addEventListener('click', function() {
                    self.navigateSection(-1);
                });
            }

            if (downBtn) {
                downBtn.addEventListener('click', function() {
                    self.navigateSection(1);
                });
            }
        },

        /**
         * Bind scroll handler with throttling
         */
        bindScrollHandler: function() {
            var self = this;

            // Use single scroll handler for both features
            if (this.scrollHandlerBound) {
                return;
            }

            this.scrollHandlerBound = true;

            window.addEventListener('scroll', function() {
                if (!self.ticking) {
                    window.requestAnimationFrame(function() {
                        self.handleScroll();
                        self.ticking = false;
                    });
                    self.ticking = true;
                }
            }, { passive: true });
        },

        /**
         * Handle scroll event
         */
        handleScroll: function() {
            if (this.scrollToTopBtn) {
                this.updateScrollToTopVisibility();
            }

            // Skip section nav update during programmatic scrolling
            if (this.sectionNav && this.sections.length > 0 && !this.isScrollingProgrammatically) {
                this.updateSectionNav();
            }
        },

        /**
         * Update scroll-to-top button visibility
         */
        updateScrollToTopVisibility: function() {
            var showAfter = this.scrollToTopConfig.showAfterPx || 300;
            var scrollY = window.pageYOffset || document.documentElement.scrollTop;

            if (scrollY > showAfter) {
                this.scrollToTopBtn.classList.add('visible');
            } else {
                this.scrollToTopBtn.classList.remove('visible');
            }
        },

        /**
         * Scroll to top of page
         */
        scrollToTop: function() {
            var offset = this.scrollToTopConfig.offset || 0;
            var duration = this.scrollToTopConfig.scrollDuration || 400;

            this.smoothScrollTo(offset, duration);
        },

        /**
         * Update section navigation state
         * Uses a simpler algorithm: which section's top is closest to being at the trigger line
         */
        updateSectionNav: function() {
            var scrollY = window.pageYOffset || document.documentElement.scrollTop;
            var offset = this.sectionNavConfig.offset || 80;
            var triggerLine = scrollY + offset + 100; // 100px below the offset line

            // Find active section - the last section whose top is above the trigger line
            var activeIndex = 0;

            for (var i = 0; i < this.sections.length; i++) {
                var section = this.sections[i];
                var rect = section.getBoundingClientRect();
                var sectionTop = scrollY + rect.top;

                if (sectionTop <= triggerLine) {
                    activeIndex = i;
                }
            }

            if (activeIndex !== this.currentSectionIndex) {
                this.currentSectionIndex = activeIndex;
                this.updateActiveDot();
                this.updateArrowStates();
            }
        },

        /**
         * Update active dot indicator
         */
        updateActiveDot: function() {
            var dots = this.sectionNav.querySelectorAll('.section-nav-dot');
            var self = this;

            dots.forEach(function(dot, index) {
                if (index === self.currentSectionIndex) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });
        },

        /**
         * Update arrow button states
         */
        updateArrowStates: function() {
            var upBtn = this.sectionNav.querySelector('.section-nav-up');
            var downBtn = this.sectionNav.querySelector('.section-nav-down');

            if (upBtn) {
                upBtn.disabled = this.currentSectionIndex === 0;
            }

            if (downBtn) {
                downBtn.disabled = this.currentSectionIndex === this.sections.length - 1;
            }
        },

        /**
         * Navigate to previous/next section
         * @param {number} direction -1 for previous, 1 for next
         */
        navigateSection: function(direction) {
            var newIndex = this.currentSectionIndex + direction;

            if (newIndex >= 0 && newIndex < this.sections.length) {
                this.scrollToSection(newIndex);
            }
        },

        /**
         * Scroll to a specific section
         * @param {number} index Section index
         */
        scrollToSection: function(index) {
            if (index < 0 || index >= this.sections.length) {
                return;
            }

            var self = this;

            // Block scroll handler from interfering
            this.isScrollingProgrammatically = true;

            // Update index and UI immediately
            this.currentSectionIndex = index;
            this.updateActiveDot();
            this.updateArrowStates();

            var section = this.sections[index];
            var offset = this.sectionNavConfig.offset || 80;
            var duration = this.sectionNavConfig.scrollDuration || 500;
            var targetY = section.getBoundingClientRect().top + window.pageYOffset - offset;

            this.smoothScrollTo(targetY, duration, function() {
                // Re-enable scroll handler after animation completes
                self.isScrollingProgrammatically = false;
            });
        },

        /**
         * Smooth scroll to a Y position
         * @param {number} targetY Target scroll position
         * @param {number} duration Animation duration in ms
         * @param {Function} callback Called when animation completes
         */
        smoothScrollTo: function(targetY, duration, callback) {
            var self = this;

            // Check for reduced motion preference
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                window.scrollTo(0, targetY);
                if (callback) callback();
                return;
            }

            var startY = window.pageYOffset;
            var difference = targetY - startY;
            var startTime = null;

            function step(currentTime) {
                if (!startTime) {
                    startTime = currentTime;
                }

                var progress = Math.min((currentTime - startTime) / duration, 1);
                var easeProgress = easeInOutCubic(progress);

                window.scrollTo(0, startY + (difference * easeProgress));

                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    // Animation complete
                    if (callback) callback();
                }
            }

            // Easing function
            function easeInOutCubic(t) {
                return t < 0.5
                    ? 4 * t * t * t
                    : 1 - Math.pow(-2 * t + 2, 3) / 2;
            }

            window.requestAnimationFrame(step);
        },

        /**
         * Refresh section navigation (for dynamic content)
         */
        refresh: function() {
            if (this.sectionNav) {
                // Clear existing dots
                var dotsContainer = this.sectionNav.querySelector('.section-nav-dots');
                if (dotsContainer) {
                    dotsContainer.innerHTML = '';
                }

                // Re-find sections
                this.findSections();

                // Rebuild dots
                if (this.sectionNavConfig.showDots && this.sections.length > 0) {
                    this.buildDots();
                }

                // Update state
                this.currentSectionIndex = -1; // Force update
                this.updateSectionNav();

                // Show/hide based on sections found
                if (this.sections.length > 0) {
                    this.sectionNav.classList.add('visible');
                } else {
                    this.sectionNav.classList.remove('visible');
                }
            }
        }
    };

    // Expose to global scope
    window.ScrollNavigation = ScrollNavigation;
})();
