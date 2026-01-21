/**
 * Attachment Manager
 *
 * Handles multi-file attachments with Dropzone.js and SortableJS
 */
var AttachmentManager = (function() {
    'use strict';

    var instances = {};
    var csrfParam = null;
    var csrfToken = null;

    /**
     * Initialize the attachment manager for a container
     *
     * @param {Object} config Configuration options
     * @param {string} config.containerId - Container element ID
     * @param {string} config.entityType - Entity type (Content, ContentEvent, etc.)
     * @param {int} config.entityId - Entity ID
     * @param {string} config.uploadUrl - Upload endpoint URL
     * @param {string} config.updateUrl - Update endpoint URL
     * @param {string} config.reorderUrl - Reorder endpoint URL
     * @param {string} config.deleteUrl - Delete endpoint URL
     * @param {int} config.maxFiles - Maximum number of files
     * @param {int} config.maxFileSize - Maximum file size in MB
     * @param {string} config.allowedExtensions - Comma-separated extensions
     * @param {Array} config.existingFiles - Existing attachments data
     */
    function init(config) {
        console.log('AttachmentManager.init called', config);

        // Check dependencies
        if (typeof Dropzone === 'undefined') {
            console.error('AttachmentManager: Dropzone library not loaded');
            return;
        }
        if (typeof Sortable === 'undefined') {
            console.error('AttachmentManager: Sortable library not loaded');
            return;
        }

        var containerId = config.containerId;
        var container = document.getElementById(containerId);

        if (!container) {
            console.error('AttachmentManager: Container not found:', containerId);
            return;
        }

        console.log('AttachmentManager: Container found', container);

        // Get CSRF token
        csrfParam = document.querySelector('meta[name="csrf-param"]');
        csrfToken = document.querySelector('meta[name="csrf-token"]');
        csrfParam = csrfParam ? csrfParam.getAttribute('content') : '_csrf';
        csrfToken = csrfToken ? csrfToken.getAttribute('content') : '';

        // Store instance
        instances[containerId] = {
            config: config,
            container: container,
            dropzone: null,
            sortable: null
        };

        initDropzone(containerId);
        initSortable(containerId);
        renderExistingFiles(containerId);
        updateCounter(containerId);

        console.log('AttachmentManager: Initialization complete for', containerId);
    }

    /**
     * Initialize Dropzone for file uploads
     */
    function initDropzone(containerId) {
        console.log('AttachmentManager: initDropzone called for', containerId);

        var instance = instances[containerId];
        var config = instance.config;
        var dropzoneEl = instance.container.querySelector('.attachment-dropzone');

        if (!dropzoneEl) {
            console.error('AttachmentManager: Dropzone element not found');
            return;
        }

        console.log('AttachmentManager: Dropzone element found', dropzoneEl);

        // Disable auto-discover
        Dropzone.autoDiscover = false;

        // Build accepted files string
        var acceptedFiles = config.allowedExtensions.split(',').map(function(ext) {
            return '.' + ext.trim();
        }).join(',');

        console.log('AttachmentManager: Creating Dropzone with config', {
            url: config.uploadUrl,
            maxFilesize: config.maxFileSize,
            maxFiles: config.maxFiles,
            acceptedFiles: acceptedFiles
        });

        try {
        instance.dropzone = new Dropzone(dropzoneEl, {
            url: config.uploadUrl,
            paramName: 'file',
            maxFilesize: config.maxFileSize,
            maxFiles: config.maxFiles,
            acceptedFiles: acceptedFiles,
            addRemoveLinks: false,
            createImageThumbnails: true,
            thumbnailWidth: 100,
            thumbnailHeight: 100,
            parallelUploads: 1,
            uploadMultiple: false,
            dictDefaultMessage: '<i class="fas fa-cloud-upload-alt fa-2x mb-2"></i><br>Drop files here or click to upload',
            dictFallbackMessage: 'Your browser does not support drag and drop file uploads.',
            dictFileTooBig: 'File is too big ({{filesize}}MB). Max size: {{maxFilesize}}MB.',
            dictInvalidFileType: 'File type not allowed.',
            dictMaxFilesExceeded: 'Maximum number of files reached.',

            // Add entity params to each upload
            init: function() {
                this.on('sending', function(file, xhr, formData) {
                    formData.append('entityType', config.entityType);
                    formData.append('entityId', config.entityId);
                    formData.append(csrfParam, csrfToken);
                });

                this.on('success', function(file, response) {
                    if (response.success) {
                        // Add to list
                        addAttachmentToList(containerId, response.attachment);
                        updateCounter(containerId);
                    } else {
                        showError(response.error || 'Upload failed');
                    }
                    // Remove from dropzone preview
                    this.removeFile(file);
                });

                this.on('error', function(file, errorMessage) {
                    var message = typeof errorMessage === 'string' ? errorMessage : 'Upload failed';
                    showError(message);
                    this.removeFile(file);
                });

                this.on('maxfilesexceeded', function(file) {
                    this.removeFile(file);
                    showError('Maximum number of files (' + config.maxFiles + ') reached');
                });
            },

            // Update max files count based on current attachments
            accept: function(file, done) {
                var currentCount = getAttachmentCount(containerId);
                if (currentCount >= config.maxFiles) {
                    done('Maximum number of files reached');
                } else {
                    done();
                }
            }
        });
        console.log('AttachmentManager: Dropzone created successfully');
        } catch (e) {
            console.error('AttachmentManager: Failed to create Dropzone', e);
        }
    }

    /**
     * Initialize SortableJS for reordering
     */
    function initSortable(containerId) {
        var instance = instances[containerId];
        var listEl = instance.container.querySelector('.attachment-list');

        if (!listEl) {
            return;
        }

        instance.sortable = new Sortable(listEl, {
            handle: '.attachment-drag-handle',
            animation: 150,
            ghostClass: 'attachment-ghost',
            chosenClass: 'attachment-chosen',
            onEnd: function(evt) {
                saveOrder(containerId);
            }
        });
    }

    /**
     * Render existing files
     */
    function renderExistingFiles(containerId) {
        var instance = instances[containerId];
        var config = instance.config;

        if (config.existingFiles && config.existingFiles.length > 0) {
            config.existingFiles.forEach(function(attachment) {
                addAttachmentToList(containerId, attachment, false);
            });
        }
    }

    /**
     * Add attachment to the list
     */
    function addAttachmentToList(containerId, attachment, animate) {
        var instance = instances[containerId];
        var listEl = instance.container.querySelector('.attachment-list');

        if (!listEl) {
            return;
        }

        var item = createAttachmentElement(containerId, attachment);

        if (animate !== false) {
            item.style.opacity = '0';
            listEl.appendChild(item);
            setTimeout(function() {
                item.style.transition = 'opacity 0.3s';
                item.style.opacity = '1';
            }, 10);
        } else {
            listEl.appendChild(item);
        }
    }

    /**
     * Create attachment list item element
     */
    function createAttachmentElement(containerId, attachment) {
        var instance = instances[containerId];
        var config = instance.config;

        var item = document.createElement('div');
        item.className = 'attachment-item';
        item.setAttribute('data-id', attachment.id);

        // Build HTML
        var html = '<div class="attachment-drag-handle"><i class="fas fa-grip-vertical"></i></div>';

        // Thumbnail or icon
        html += '<div class="attachment-preview">';
        if (attachment.isImage && attachment.thumbnailUrl) {
            html += '<img src="' + escapeHtml(attachment.thumbnailUrl) + '" alt="" class="attachment-thumb">';
        } else {
            html += '<i class="' + escapeHtml(attachment.iconClass) + ' fa-2x text-muted"></i>';
        }
        html += '</div>';

        // Info
        html += '<div class="attachment-info">';
        html += '<div class="attachment-name">';
        html += '<span class="attachment-caption" data-field="caption">' + escapeHtml(attachment.caption || attachment.originalName) + '</span>';
        html += '<button type="button" class="btn btn-link btn-sm p-0 ms-1 attachment-edit-btn" title="Edit caption">';
        html += '<i class="fas fa-pencil-alt"></i></button>';
        html += '</div>';
        html += '<div class="attachment-meta text-muted small">';
        html += escapeHtml(attachment.sizeFormatted);
        html += ' | <span class="attachment-extension">' + escapeHtml(attachment.extension.toUpperCase()) + '</span>';
        if (attachment.downloadCount > 0) {
            html += ' | <i class="fas fa-download"></i> ' + attachment.downloadCount;
        }
        html += '</div>';
        html += '</div>';

        // Actions
        html += '<div class="attachment-actions">';

        // Visibility toggle
        var visIcon = attachment.isPublic ? 'fa-eye' : 'fa-eye-slash';
        var visClass = attachment.isPublic ? 'text-success' : 'text-warning';
        var visTitle = attachment.isPublic ? 'Public (click to make private)' : 'Private (click to make public)';
        html += '<button type="button" class="btn btn-link btn-sm attachment-visibility-btn ' + visClass + '" title="' + visTitle + '">';
        html += '<i class="fas ' + visIcon + '"></i></button>';

        // Delete button
        html += '<button type="button" class="btn btn-link btn-sm text-danger attachment-delete-btn" title="Delete">';
        html += '<i class="fas fa-times"></i></button>';
        html += '</div>';

        item.innerHTML = html;

        // Bind events
        bindItemEvents(containerId, item, attachment);

        return item;
    }

    /**
     * Bind events to attachment item
     */
    function bindItemEvents(containerId, item, attachment) {
        var instance = instances[containerId];
        var config = instance.config;

        // Edit caption
        var editBtn = item.querySelector('.attachment-edit-btn');
        var captionEl = item.querySelector('.attachment-caption');

        if (editBtn && captionEl) {
            editBtn.addEventListener('click', function(e) {
                e.preventDefault();
                startInlineEdit(containerId, item, attachment);
            });
        }

        // Visibility toggle
        var visBtn = item.querySelector('.attachment-visibility-btn');
        if (visBtn) {
            visBtn.addEventListener('click', function(e) {
                e.preventDefault();
                toggleVisibility(containerId, item, attachment);
            });
        }

        // Delete
        var deleteBtn = item.querySelector('.attachment-delete-btn');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                deleteAttachment(containerId, item, attachment);
            });
        }
    }

    /**
     * Start inline edit for caption
     */
    function startInlineEdit(containerId, item, attachment) {
        var captionEl = item.querySelector('.attachment-caption');
        var editBtn = item.querySelector('.attachment-edit-btn');

        if (!captionEl) return;

        var currentValue = attachment.caption || '';
        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control form-control-sm attachment-caption-input';
        input.value = currentValue;
        input.placeholder = 'Enter caption...';

        // Replace caption with input
        captionEl.style.display = 'none';
        editBtn.style.display = 'none';
        captionEl.parentNode.insertBefore(input, captionEl);
        input.focus();
        input.select();

        // Save on blur or enter
        function save() {
            var newValue = input.value.trim();
            if (newValue !== currentValue) {
                updateCaption(containerId, item, attachment, newValue);
            } else {
                cancelEdit();
            }
        }

        function cancelEdit() {
            input.remove();
            captionEl.style.display = '';
            editBtn.style.display = '';
        }

        input.addEventListener('blur', save);
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                save();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                cancelEdit();
            }
        });
    }

    /**
     * Update caption via AJAX
     */
    function updateCaption(containerId, item, attachment, newCaption) {
        var instance = instances[containerId];
        var config = instance.config;

        var formData = new FormData();
        formData.append('caption', newCaption);
        formData.append(csrfParam, csrfToken);

        fetch(config.updateUrl + '?id=' + attachment.id, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                attachment.caption = newCaption;
                var captionEl = item.querySelector('.attachment-caption');
                var editBtn = item.querySelector('.attachment-edit-btn');
                var input = item.querySelector('.attachment-caption-input');

                if (captionEl) {
                    captionEl.textContent = newCaption || attachment.originalName;
                    captionEl.style.display = '';
                }
                if (editBtn) {
                    editBtn.style.display = '';
                }
                if (input) {
                    input.remove();
                }
            } else {
                showError(data.error || 'Failed to update caption');
            }
        })
        .catch(function(error) {
            showError('Network error');
            console.error(error);
        });
    }

    /**
     * Toggle visibility
     */
    function toggleVisibility(containerId, item, attachment) {
        var instance = instances[containerId];
        var config = instance.config;
        var newValue = !attachment.isPublic;

        var formData = new FormData();
        formData.append('is_public', newValue ? 1 : 0);
        formData.append(csrfParam, csrfToken);

        fetch(config.updateUrl + '?id=' + attachment.id, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                attachment.isPublic = newValue;
                var btn = item.querySelector('.attachment-visibility-btn');
                var icon = btn.querySelector('i');

                if (newValue) {
                    icon.className = 'fas fa-eye';
                    btn.className = btn.className.replace('text-warning', 'text-success');
                    btn.title = 'Public (click to make private)';
                } else {
                    icon.className = 'fas fa-eye-slash';
                    btn.className = btn.className.replace('text-success', 'text-warning');
                    btn.title = 'Private (click to make public)';
                }
            } else {
                showError(data.error || 'Failed to update visibility');
            }
        })
        .catch(function(error) {
            showError('Network error');
            console.error(error);
        });
    }

    /**
     * Delete attachment
     */
    function deleteAttachment(containerId, item, attachment) {
        if (!confirm('Are you sure you want to delete this attachment?')) {
            return;
        }

        var instance = instances[containerId];
        var config = instance.config;

        var formData = new FormData();
        formData.append('deleteFile', 1);
        formData.append(csrfParam, csrfToken);

        fetch(config.deleteUrl + '?id=' + attachment.id, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                item.style.transition = 'opacity 0.3s, transform 0.3s';
                item.style.opacity = '0';
                item.style.transform = 'translateX(20px)';

                setTimeout(function() {
                    item.remove();
                    updateCounter(containerId);
                }, 300);
            } else {
                showError(data.error || 'Failed to delete attachment');
            }
        })
        .catch(function(error) {
            showError('Network error');
            console.error(error);
        });
    }

    /**
     * Save new order after drag
     */
    function saveOrder(containerId) {
        var instance = instances[containerId];
        var config = instance.config;
        var listEl = instance.container.querySelector('.attachment-list');

        if (!listEl) return;

        var items = listEl.querySelectorAll('.attachment-item');
        var orderedIds = [];

        items.forEach(function(item) {
            orderedIds.push(parseInt(item.getAttribute('data-id')));
        });

        var formData = new FormData();
        formData.append('entityType', config.entityType);
        formData.append('entityId', config.entityId);
        formData.append('orderedIds', JSON.stringify(orderedIds));
        formData.append(csrfParam, csrfToken);

        fetch(config.reorderUrl, {
            method: 'POST',
            body: formData
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (!data.success) {
                showError(data.error || 'Failed to save order');
            }
        })
        .catch(function(error) {
            showError('Network error');
            console.error(error);
        });
    }

    /**
     * Get current attachment count
     */
    function getAttachmentCount(containerId) {
        var instance = instances[containerId];
        var listEl = instance.container.querySelector('.attachment-list');

        if (!listEl) return 0;

        return listEl.querySelectorAll('.attachment-item').length;
    }

    /**
     * Update counter display
     */
    function updateCounter(containerId) {
        var instance = instances[containerId];
        var config = instance.config;
        var counterEl = instance.container.querySelector('.attachment-counter');

        if (!counterEl) return;

        var current = getAttachmentCount(containerId);
        counterEl.textContent = current + ' of ' + config.maxFiles + ' files';

        // Update dropzone state
        if (instance.dropzone) {
            if (current >= config.maxFiles) {
                instance.dropzone.disable();
                var dzEl = instance.container.querySelector('.attachment-dropzone');
                if (dzEl) {
                    dzEl.classList.add('dz-disabled');
                }
            } else {
                instance.dropzone.enable();
                var dzEl = instance.container.querySelector('.attachment-dropzone');
                if (dzEl) {
                    dzEl.classList.remove('dz-disabled');
                }
            }
        }
    }

    /**
     * Show error message
     */
    function showError(message) {
        // Try toastr first
        if (typeof toastr !== 'undefined') {
            toastr.error(message);
        } else {
            alert(message);
        }
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Public API
    return {
        init: init,
        getCount: getAttachmentCount
    };
})();
