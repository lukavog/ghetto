/**
 * Admin Form Guard
 * Warns users before leaving a page with unsaved form changes.
 *
 * Usage: Automatically protects all forms in admin pages.
 * To exclude a form, add data-no-guard="true" attribute.
 */
(function() {
    'use strict';

    var isDirty = false;
    var isSubmitting = false;

    /**
     * Mark form as dirty (has unsaved changes)
     */
    function setDirty() {
        isDirty = true;
    }

    /**
     * Mark form as clean (no unsaved changes)
     */
    function setClean() {
        isDirty = false;
    }

    /**
     * Check if we should warn the user
     */
    function shouldWarn() {
        return isDirty && !isSubmitting;
    }

    /**
     * Handle beforeunload event
     */
    function handleBeforeUnload(e) {
        if (shouldWarn()) {
            // Standard way to trigger browser's native dialog
            e.preventDefault();
            // For older browsers
            e.returnValue = '';
            return '';
        }
    }

    /**
     * Initialize form guard on a form element
     */
    function initForm(form) {
        // Skip forms with data-no-guard attribute
        if (form.dataset.noGuard === 'true') {
            return;
        }

        // Track changes on all form inputs
        var inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(function(input) {
            // Skip hidden inputs and submit buttons
            if (input.type === 'hidden' || input.type === 'submit' || input.type === 'button') {
                return;
            }

            input.addEventListener('input', setDirty);
            input.addEventListener('change', setDirty);
        });

        // Handle form submission - bypass warning
        form.addEventListener('submit', function() {
            isSubmitting = true;
        });
    }

    /**
     * Initialize all forms on the page
     */
    function init() {
        // Find all forms
        var forms = document.querySelectorAll('form');
        forms.forEach(initForm);

        // Add beforeunload listener
        window.addEventListener('beforeunload', handleBeforeUnload);
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Expose API for manual control if needed
    window.AdminFormGuard = {
        setDirty: setDirty,
        setClean: setClean,
        isDirty: function() { return isDirty; }
    };
})();
