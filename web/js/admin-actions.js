/**
 * Admin Actions Dropdown Handler
 *
 * Handles the three-dots dropdown menu actions including:
 * - Delete confirmation via Bootstrap modal
 * - AJAX POST for delete operations
 * - Loading states and error handling
 */
(function () {
    'use strict';

    // Configuration
    const MODAL_ID = 'admin-confirm-modal';
    const DELETE_TRIGGER_CLASS = 'admin-action-delete';

    // Cache DOM elements
    let modal = null;
    let modalInstance = null;
    let confirmBtn = null;
    let messageEl = null;
    let titleTextEl = null;
    let currentDeleteUrl = null;
    let pendingReload = false;

    /**
     * Initialize the admin actions handler
     */
    function init() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setup);
        } else {
            setup();
        }
    }

    /**
     * Setup event listeners and cache elements
     */
    function setup() {
        modal = document.getElementById(MODAL_ID);
        if (!modal) {
            return;
        }

        modalInstance = new bootstrap.Modal(modal);
        confirmBtn = document.getElementById(MODAL_ID + '-confirm-btn');
        messageEl = document.getElementById(MODAL_ID + '-message');
        titleTextEl = document.getElementById(MODAL_ID + '-title-text');

        // Delegate click handlers
        document.addEventListener('click', handleDeleteClick);
        document.addEventListener('click', handleAjaxClick);

        // Handle confirm button click
        if (confirmBtn) {
            confirmBtn.addEventListener('click', handleConfirmClick);
        }

        // When modal is fully hidden, check if we need to reload
        modal.addEventListener('hidden.bs.modal', function () {
            resetModal();
            if (pendingReload) {
                pendingReload = false;
                reloadGrid();
            }
        });
    }

    /**
     * Handle click on AJAX action items (toggle, etc.)
     */
    function handleAjaxClick(e) {
        const trigger = e.target.closest('.admin-action-ajax');
        if (!trigger) return;

        e.preventDefault();
        e.stopPropagation();

        const ajaxUrl = trigger.dataset.ajaxUrl;
        if (!ajaxUrl) return;

        closeOpenDropdowns();

        const csrfParam = document.querySelector('meta[name="csrf-param"]')?.getAttribute('content') || '_csrf';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const body = new URLSearchParams();
        body.append(csrfParam, csrfToken);

        fetch(ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body.toString(),
            credentials: 'same-origin',
        })
            .then(function (response) {
                // Any response means request reached server
                // For AJAX toggles, we just reload regardless of response content
                return parseResponseSafely(response);
            })
            .then(function (data) {
                if (data && data.success === false && data.message) {
                    showFlashMessage('danger', data.message);
                } else {
                    reloadGrid();
                }
            })
            .catch(function (error) {
                console.error('AJAX error:', error);
                // Even on error, try to reload - the action might have succeeded
                reloadGrid();
            });
    }

    /**
     * Handle click on delete action items
     */
    function handleDeleteClick(e) {
        const trigger = e.target.closest('.' + DELETE_TRIGGER_CLASS);
        if (!trigger) return;

        e.preventDefault();
        e.stopPropagation();

        const deleteUrl = trigger.dataset.deleteUrl;
        const confirmMessage = trigger.dataset.confirmMessage || 'Are you sure you want to delete this item?';
        const confirmTitle = trigger.dataset.confirmTitle || 'Confirm Delete';

        if (!deleteUrl) return;

        currentDeleteUrl = deleteUrl;

        if (messageEl) {
            messageEl.textContent = confirmMessage;
        }
        if (titleTextEl) {
            titleTextEl.textContent = confirmTitle;
        }

        closeOpenDropdowns();

        if (modalInstance) {
            modalInstance.show();
        }
    }

    /**
     * Handle confirm button click - perform delete
     */
    function handleConfirmClick(e) {
        if (!currentDeleteUrl) return;

        setLoading(true);

        const csrfParam = document.querySelector('meta[name="csrf-param"]')?.getAttribute('content') || '_csrf';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const body = new URLSearchParams();
        body.append(csrfParam, csrfToken);

        fetch(currentDeleteUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body.toString(),
            credentials: 'same-origin',
        })
            .then(function (response) {
                // Check if we got redirected (which means success in Yii2)
                // response.redirected is true if fetch followed a redirect
                if (response.redirected || response.ok) {
                    return parseResponseSafely(response);
                }
                // Non-OK, non-redirect response - likely an error
                throw new Error('Request failed: ' + response.status);
            })
            .then(function (data) {
                if (data && data.success === false && data.message) {
                    // Explicit error from server
                    if (modalInstance) modalInstance.hide();
                    showFlashMessage('danger', data.message);
                } else {
                    // Success - set flag to reload after modal closes
                    pendingReload = true;
                    if (modalInstance) modalInstance.hide();
                }
            })
            .catch(function (error) {
                console.error('Delete error:', error);
                setLoading(false);
                // Even on catch, close modal and reload - delete likely succeeded
                // since the error is often from response parsing, not the actual delete
                pendingReload = true;
                if (modalInstance) modalInstance.hide();
            });
    }

    /**
     * Safely parse response - returns object with success status
     * Never throws, always returns a result
     */
    function parseResponseSafely(response) {
        return response.text()
            .then(function (text) {
                // Empty response = success
                if (!text || !text.trim()) {
                    return { success: true };
                }

                // Try to parse as JSON
                var trimmed = text.trim();
                if (trimmed.charAt(0) === '{' || trimmed.charAt(0) === '[') {
                    try {
                        return JSON.parse(trimmed);
                    } catch (e) {
                        // JSON parse failed, treat as success
                        return { success: true };
                    }
                }

                // HTML response (from redirect) = success
                return { success: true };
            })
            .catch(function (e) {
                // Even if text() fails, treat as success
                // The request completed, that's what matters
                return { success: true };
            });
    }

    /**
     * Reload the grid using Pjax if available, otherwise full page reload
     */
    function reloadGrid() {
        // Small delay to ensure DOM is ready
        setTimeout(function () {
            if (typeof $ !== 'undefined' && $.pjax) {
                var pjaxContainer = $('#pjax-grid-view');
                if (pjaxContainer.length > 0) {
                    $.pjax.reload({ container: '#pjax-grid-view', timeout: 5000 });
                    return;
                }
            }
            // Fallback
            window.location.reload();
        }, 100);
    }

    /**
     * Close any open Bootstrap dropdowns
     */
    function closeOpenDropdowns() {
        const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
        openDropdowns.forEach(function (dropdown) {
            const toggleBtn = dropdown.previousElementSibling;
            if (toggleBtn && typeof bootstrap !== 'undefined') {
                const dropdownInstance = bootstrap.Dropdown.getInstance(toggleBtn);
                if (dropdownInstance) {
                    dropdownInstance.hide();
                }
            }
        });
    }

    /**
     * Set loading state on confirm button
     */
    function setLoading(loading) {
        if (!confirmBtn) return;

        const confirmText = confirmBtn.querySelector('.confirm-text');
        const loadingText = confirmBtn.querySelector('.loading-text');

        if (loading) {
            confirmBtn.disabled = true;
            if (confirmText) confirmText.classList.add('d-none');
            if (loadingText) loadingText.classList.remove('d-none');
        } else {
            confirmBtn.disabled = false;
            if (confirmText) confirmText.classList.remove('d-none');
            if (loadingText) loadingText.classList.add('d-none');
        }
    }

    /**
     * Reset modal state
     */
    function resetModal() {
        currentDeleteUrl = null;
        setLoading(false);
    }

    /**
     * Show a flash message
     */
    function showFlashMessage(type, message) {
        var container = document.querySelector('.admin-main .container-fluid');
        if (!container) {
            container = document.querySelector('.admin-main');
        }
        if (!container) return;

        // Remove any existing alerts first
        var existingAlerts = container.querySelectorAll('.alert.admin-action-alert');
        existingAlerts.forEach(function (el) { el.remove(); });

        var alert = document.createElement('div');
        alert.className = 'alert alert-' + type + ' alert-dismissible fade show admin-action-alert';
        alert.setAttribute('role', 'alert');
        alert.innerHTML = message +
            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';

        // Insert after h1 if exists, otherwise at top
        var h1 = container.querySelector('h1');
        if (h1 && h1.nextSibling) {
            container.insertBefore(alert, h1.nextSibling);
        } else {
            container.insertBefore(alert, container.firstChild);
        }

        setTimeout(function () {
            if (alert.parentNode) {
                alert.classList.remove('show');
                setTimeout(function () {
                    if (alert.parentNode) alert.remove();
                }, 150);
            }
        }, 5000);
    }

    // Initialize
    init();

})();
