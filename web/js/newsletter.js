/**
 * Newsletter Widget JavaScript
 * Handles AJAX form submission for newsletter subscription
 */

(function() {
    'use strict';

    class NewsletterWidget {
        constructor() {
            this.forms = [];
            this.floatingWidgets = [];
            this.init();
        }

        init() {
            // Wait for DOM ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => this.setup());
            } else {
                this.setup();
            }
        }

        setup() {
            // Initialize all newsletter forms
            const forms = document.querySelectorAll('[data-newsletter-form]');
            forms.forEach(form => this.initializeForm(form));

            // Initialize floating widgets
            const floatingWidgets = document.querySelectorAll('[data-newsletter-floating]');
            floatingWidgets.forEach(widget => this.initializeFloating(widget));
        }

        initializeForm(form) {
            const widget = form.closest('[id^="newsletter-widget-"]');
            if (!widget) return;

            const subscribeUrl = widget.dataset.subscribeUrl;
            if (!subscribeUrl) {
                console.error('Newsletter: subscribeUrl not found');
                return;
            }

            // Get configuration for this widget instance
            const widgetId = widget.id;
            const config = (window.newsletterConfig && window.newsletterConfig[widgetId]) || {};

            // Store form reference with configuration
            this.forms.push({
                form: form,
                widget: widget,
                url: subscribeUrl,
                config: config
            });

            // Add submit event listener
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleSubmit(form, widget, subscribeUrl, config);
            });
        }

        initializeFloating(widget) {
            const delay = parseInt(widget.dataset.delay) || 3000;
            const closeBtn = widget.querySelector('[data-newsletter-close]');

            // Check if user has already closed this popup (localStorage)
            const storageKey = 'newsletter-floating-closed';
            if (localStorage.getItem(storageKey)) {
                return; // Don't show if previously closed
            }

            // Show after delay
            setTimeout(() => {
                widget.style.display = 'block';
            }, delay);

            // Handle close button
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    widget.style.display = 'none';
                    widget.classList.add('newsletter-hidden');
                    localStorage.setItem(storageKey, '1');
                });
            }

            this.floatingWidgets.push(widget);
        }

        handleSubmit(form, widget, url, config) {
            const emailInput = form.querySelector('input[name="email"]');
            const submitButton = form.querySelector('button[type="submit"]');
            const messageContainer = form.querySelector('[data-newsletter-message]');

            if (!emailInput || !submitButton || !messageContainer) {
                console.error('Newsletter: Required form elements not found');
                return;
            }

            const email = emailInput.value.trim();

            // Get messages from config with fallbacks
            const messages = config.messages || {};
            const clientValidation = messages.clientValidation || {};
            const requiredMsg = clientValidation.required || 'Please enter your email address.';
            const invalidMsg = clientValidation.invalid || 'Please enter a valid email address.';
            const loadingMsg = messages.loading || 'Subscribing...';

            // Basic validation
            if (!email) {
                this.showMessage(messageContainer, requiredMsg, 'error', config);
                return;
            }

            if (!this.isValidEmail(email)) {
                this.showMessage(messageContainer, invalidMsg, 'error', config);
                return;
            }

            // Show loading state
            form.classList.add('newsletter-loading');
            submitButton.classList.add('newsletter-loading');
            submitButton.disabled = true;
            const buttonText = submitButton.textContent;
            submitButton.textContent = loadingMsg;

            // Get CSRF token from meta tag
            const csrfParam = document.querySelector('meta[name="csrf-param"]')?.getAttribute('content') || '_csrf';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            // Send AJAX request
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'email=' + encodeURIComponent(email) + '&' + csrfParam + '=' + encodeURIComponent(csrfToken)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                // Hide loading state
                form.classList.remove('newsletter-loading');
                submitButton.classList.remove('newsletter-loading');
                submitButton.disabled = false;
                submitButton.textContent = buttonText;

                if (data.success) {
                    // Success
                    this.showMessage(messageContainer, data.message, 'success', config);

                    // Reset form after delay
                    const resetDelay = (config.behavior && config.behavior.formResetDelay) || 1000;
                    setTimeout(() => {
                        form.reset();
                    }, resetDelay);

                    // Hide floating widget after successful subscription
                    if (widget.hasAttribute('data-newsletter-floating')) {
                        const autoCloseDelay = (config.behavior && config.behavior.floatingAutoClose) || 3000;
                        setTimeout(() => {
                            widget.style.display = 'none';
                            widget.classList.add('newsletter-hidden');
                            localStorage.setItem('newsletter-floating-closed', '1');
                        }, autoCloseDelay);
                    }
                } else {
                    // Error
                    this.showMessage(messageContainer, data.message, 'error', config);
                }
            })
            .catch(error => {
                // Hide loading state
                form.classList.remove('newsletter-loading');
                submitButton.classList.remove('newsletter-loading');
                submitButton.disabled = false;
                submitButton.textContent = buttonText;

                // Show error
                console.error('Newsletter error:', error);
                const genericError = (messages && messages.genericError) || 'An error occurred. Please try again later.';
                this.showMessage(messageContainer, genericError, 'error', config);
            });
        }

        showMessage(container, message, type, config) {
            config = config || {};
            const styling = config.styling || {};
            const behavior = config.behavior || {};

            // Set message text
            container.textContent = message;

            // Apply CSS classes (configurable)
            const baseClass = 'newsletter-widget-message';
            const typeClass = type === 'success'
                ? (styling.successClass || 'alert alert-success')
                : (styling.errorClass || 'alert alert-danger');

            container.className = baseClass + ' ' + typeClass + ' ' + type;
            container.style.display = 'block';

            // Auto-hide after configurable duration
            const duration = behavior.autoHideDuration || 5000;
            setTimeout(() => {
                container.style.display = 'none';
            }, duration);
        }

        isValidEmail(email) {
            // Basic email validation regex
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
    }

    // Initialize newsletter widget
    window.newsletterWidget = new NewsletterWidget();

})();
