/**
 * Seat Layout Editor
 *
 * Grid-based seat editor with category assignment and blocking.
 * Supports grid layouts (configurable rows/columns) and round tables (circular) layouts.
 */
var SeatLayoutEditor = (function() {
    'use strict';

    var instance = null;
    var DEBUG = false;

    function log(msg, data) {
        if (DEBUG) {
            console.log('[SeatLayoutEditor] ' + msg, data || '');
        }
    }

    var defaults = {
        containerId: 'seat-editor',
        saveUrl: null,
        csrfToken: null,
        seats: [],
        categories: [],
        layoutType: 'grid',
    };

    var state = {
        seats: [],
        categories: [],
        layoutType: 'grid',
        currentTool: 'select',
        selectedCategory: null,
        isDirty: false,
        selectedSeats: [], // Array of seat labels that are selected
        lastClickedSeat: null, // For shift+click range selection
    };

    function init(options) {
        var config = Object.assign({}, defaults, options);

        log('Initializing with config', config);

        state.seats = config.seats || [];
        state.categories = config.categories || [];
        state.layoutType = config.layoutType || 'grid';
        state.saveUrl = config.saveUrl;
        state.csrfToken = config.csrfToken;

        var container = document.getElementById(config.containerId);
        if (!container) {
            console.error('[SeatLayoutEditor] Container not found:', config.containerId);
            return;
        }

        state.container = container;

        render();
        bindEvents();
        bindToolEvents();
        bindCategoryEvents();
        bindSaveButton();
        bindSelectionTools();
        bindCategoryActions();

        instance = state;
        return instance;
    }

    function render() {
        if (!state.seats.length) {
            state.container.innerHTML = '<p class="text-muted text-center py-5">No seats to display.</p>';
            return;
        }

        if (state.layoutType === 'tables') {
            renderTablesLayout();
        } else {
            renderGridLayout();
        }
    }

    /**
     * Render grid-style layout (rows and columns)
     */
    function renderGridLayout() {
        // Find grid dimensions
        var maxX = 0, maxY = 0;
        state.seats.forEach(function(seat) {
            maxX = Math.max(maxX, seat.x_position);
            maxY = Math.max(maxY, seat.y_position);
        });

        // Sort seats by position for correct rendering
        var sortedSeats = state.seats.slice().sort(function(a, b) {
            return (a.y_position * 1000 + a.x_position) - (b.y_position * 1000 + b.x_position);
        });

        // Create grid HTML
        var gridStyle = 'display: grid; grid-template-columns: repeat(' + (maxX + 1) + ', 40px); gap: 4px; justify-content: center; padding: 20px;';
        var html = '<div class="seat-grid grid-layout" style="' + gridStyle + '">';

        // Create a map for quick lookup
        var seatMap = {};
        sortedSeats.forEach(function(seat) {
            var key = seat.y_position + '-' + seat.x_position;
            seatMap[key] = seat;
        });

        // Render grid cells
        for (var y = 0; y <= maxY; y++) {
            for (var x = 0; x <= maxX; x++) {
                var key = y + '-' + x;
                var seat = seatMap[key];

                if (seat) {
                    html += renderSeat(seat);
                } else {
                    // Empty cell
                    html += '<div class="seat-cell seat-empty"></div>';
                }
            }
        }

        html += '</div>';
        state.container.innerHTML = html;
    }

    /**
     * Render round tables layout with seats in circles
     */
    function renderTablesLayout() {
        // Group seats by table
        var tables = {};
        state.seats.forEach(function(seat) {
            var tableName = seat.row_name || 'T1';
            if (!tables[tableName]) {
                tables[tableName] = [];
            }
            tables[tableName].push(seat);
        });

        var tableNames = Object.keys(tables).sort(function(a, b) {
            // Sort T1, T2, ... T10
            var numA = parseInt(a.replace('T', '')) || 0;
            var numB = parseInt(b.replace('T', '')) || 0;
            return numA - numB;
        });

        // Layout tables in a grid (adjust based on count)
        var tableCount = tableNames.length;
        var tablesPerRow = Math.ceil(Math.sqrt(tableCount));
        if (tablesPerRow < 3) tablesPerRow = 3;

        var tableSize = 180; // Size of each table container
        var tableRadius = 35; // Radius of the table circle
        var seatRadius = 55; // Radius where seats are placed

        var html = '<div class="tables-layout" style="display: flex; flex-wrap: wrap; gap: 20px; padding: 20px; justify-content: center;">';

        tableNames.forEach(function(tableName, index) {
            var tableSeats = tables[tableName];
            var seatsPerTable = tableSeats.length;

            html += '<div class="table-container" style="position: relative; width: ' + tableSize + 'px; height: ' + tableSize + 'px;">';

            // Draw table circle
            html += '<div class="table-circle" style="' +
                'position: absolute; ' +
                'left: 50%; top: 50%; ' +
                'transform: translate(-50%, -50%); ' +
                'width: ' + (tableRadius * 2) + 'px; ' +
                'height: ' + (tableRadius * 2) + 'px; ' +
                'border-radius: 50%; ' +
                'background: #e9ecef; ' +
                'border: 2px solid #adb5bd; ' +
                'display: flex; align-items: center; justify-content: center; ' +
                'font-weight: bold; color: #6c757d; font-size: 12px;">' +
                tableName +
                '</div>';

            // Sort seats by seat number for consistent placement
            tableSeats.sort(function(a, b) {
                return (a.seat_number || 0) - (b.seat_number || 0);
            });

            // Place seats around the table
            tableSeats.forEach(function(seat, seatIndex) {
                var angle = (seatIndex / seatsPerTable) * 2 * Math.PI - Math.PI / 2; // Start from top
                var x = Math.cos(angle) * seatRadius + tableSize / 2;
                var y = Math.sin(angle) * seatRadius + tableSize / 2;

                var category = state.categories.find(function(c) { return c.id == seat.category_id; });
                var isUncategorized = !seat.is_blocked && !category;
                var isSelected = state.selectedSeats.indexOf(seat.label) !== -1;
                var bgColor = seat.is_blocked ? '#95a5a6' : (category ? category.color : '#6c757d');

                // Build border/box-shadow based on state
                var boxShadow = '';
                var border = '1px solid rgba(0,0,0,0.2)';
                if (isSelected && seat.is_accessible) {
                    boxShadow = '0 0 0 3px #0d6efd, 0 0 0 5px #f1c40f';
                } else if (isSelected) {
                    boxShadow = '0 0 0 3px #0d6efd, 0 0 0 5px rgba(13, 110, 253, 0.3)';
                } else if (seat.is_accessible) {
                    border = '3px solid #f1c40f';
                }

                var classes = ['seat-cell', 'seat-round'];
                if (seat.is_blocked) classes.push('seat-blocked');
                if (seat.is_accessible) classes.push('seat-accessible');
                if (isUncategorized) classes.push('seat-uncategorized');
                if (isSelected) classes.push('seat-selected');

                var seatSize = 32;
                var seatLabel = seat.is_blocked ? '' : (isUncategorized ? '?' : 'S' + (seat.seat_number || (seatIndex + 1)));

                var style = 'position: absolute; ' +
                    'left: ' + (x - seatSize / 2) + 'px; ' +
                    'top: ' + (y - seatSize / 2) + 'px; ' +
                    'width: ' + seatSize + 'px; ' +
                    'height: ' + seatSize + 'px; ' +
                    'border-radius: 50%; ' +
                    'background-color: ' + bgColor + '; ' +
                    'border: ' + border + '; ' +
                    (boxShadow ? 'box-shadow: ' + boxShadow + '; ' : '') +
                    'display: flex; align-items: center; justify-content: center; ' +
                    'font-size: 10px; color: white; text-shadow: 0 1px 1px rgba(0,0,0,0.3); ' +
                    'cursor: pointer; transition: transform 0.15s;' +
                    (isSelected ? ' transform: scale(1.05);' : '');

                html += '<div class="' + classes.join(' ') + '" ' +
                    'data-seat-id="' + seat.id + '" ' +
                    'data-label="' + seat.label + '" ' +
                    'style="' + style + '" ' +
                    'title="' + seat.label + (isUncategorized ? ' (Uncategorized)' : '') + '">' +
                    seatLabel +
                    '</div>';
            });

            html += '</div>';
        });

        html += '</div>';
        state.container.innerHTML = html;
    }

    function renderSeat(seat) {
        var category = state.categories.find(function(c) { return c.id == seat.category_id; });
        var isUncategorized = !seat.is_blocked && !category;
        var isSelected = state.selectedSeats.indexOf(seat.label) !== -1;
        var bgColor = seat.is_blocked ? '#95a5a6' : (category ? category.color : '#6c757d');
        var borderStyle = seat.is_accessible ? '3px solid #f1c40f' : 'none';

        var classes = ['seat-cell'];
        if (seat.is_blocked) classes.push('seat-blocked');
        if (seat.is_accessible) classes.push('seat-accessible');
        if (isUncategorized) classes.push('seat-uncategorized');
        if (isSelected) classes.push('seat-selected');

        var style = [
            'background-color: ' + bgColor,
            'border: ' + borderStyle,
        ].join('; ');

        // Add selection ring if selected
        if (isSelected) {
            style += '; box-shadow: 0 0 0 3px #0d6efd, 0 0 0 5px rgba(13, 110, 253, 0.3)';
        }

        // Show "?" for uncategorized, label for categorized, empty for blocked
        var displayLabel = seat.is_blocked ? '' : (isUncategorized ? '?' : seat.label);

        return '<div class="' + classes.join(' ') + '" ' +
            'data-seat-id="' + seat.id + '" ' +
            'data-label="' + seat.label + '" ' +
            'data-row="' + seat.y_position + '" ' +
            'data-col="' + seat.x_position + '" ' +
            'style="' + style + '" ' +
            'title="' + seat.label + (isUncategorized ? ' (Uncategorized)' : '') + '">' +
            displayLabel +
            '</div>';
    }

    function bindEvents() {
        state.container.addEventListener('click', function(e) {
            var seatCell = e.target.closest('.seat-cell');
            if (!seatCell || seatCell.classList.contains('seat-empty')) return;

            var label = seatCell.dataset.label;
            var seat = state.seats.find(function(s) { return s.label === label; });
            if (!seat) return;

            log('Seat clicked', { label: label, tool: state.currentTool, shift: e.shiftKey, ctrl: e.ctrlKey || e.metaKey });

            // Handle selection with modifiers in select mode
            if (state.currentTool === 'select') {
                if (e.shiftKey && state.lastClickedSeat && state.layoutType !== 'tables') {
                    // Shift+click: range select (grid layout only)
                    selectRange(state.lastClickedSeat, label);
                } else if (e.ctrlKey || e.metaKey) {
                    // Ctrl+click: toggle selection
                    toggleSelection(label);
                } else {
                    // Normal click: select only this seat
                    state.selectedSeats = [label];
                }
                state.lastClickedSeat = label;
            } else if (state.currentTool === 'block') {
                // Apply to selected seats if any, otherwise just this seat
                var seatsToModify = state.selectedSeats.length > 0 ? getSelectedSeatObjects() : [seat];
                seatsToModify.forEach(function(s) {
                    s.is_blocked = !s.is_blocked;
                });
                state.isDirty = true;
            } else if (state.currentTool === 'accessible') {
                var seatsToModify = state.selectedSeats.length > 0 ? getSelectedSeatObjects() : [seat];
                seatsToModify.forEach(function(s) {
                    s.is_accessible = !s.is_accessible;
                });
                state.isDirty = true;
            } else if (state.selectedCategory) {
                // Apply category to selected seats if any, otherwise just this seat
                var seatsToModify = state.selectedSeats.length > 0 ? getSelectedSeatObjects() : [seat];
                seatsToModify.forEach(function(s) {
                    if (!s.is_blocked) {
                        s.category_id = state.selectedCategory;
                    }
                });
                state.isDirty = true;
            }

            render();
            updateSeatCount();
            updateSelectionCount();
        });
    }

    /**
     * Get seat objects for selected seats
     */
    function getSelectedSeatObjects() {
        return state.seats.filter(function(s) {
            return state.selectedSeats.indexOf(s.label) !== -1;
        });
    }

    /**
     * Toggle a seat's selection
     */
    function toggleSelection(label) {
        var index = state.selectedSeats.indexOf(label);
        if (index === -1) {
            state.selectedSeats.push(label);
        } else {
            state.selectedSeats.splice(index, 1);
        }
    }

    /**
     * Select range of seats between two labels (by grid position)
     */
    function selectRange(fromLabel, toLabel) {
        var fromSeat = state.seats.find(function(s) { return s.label === fromLabel; });
        var toSeat = state.seats.find(function(s) { return s.label === toLabel; });
        if (!fromSeat || !toSeat) return;

        var minRow = Math.min(fromSeat.y_position, toSeat.y_position);
        var maxRow = Math.max(fromSeat.y_position, toSeat.y_position);
        var minCol = Math.min(fromSeat.x_position, toSeat.x_position);
        var maxCol = Math.max(fromSeat.x_position, toSeat.x_position);

        state.seats.forEach(function(seat) {
            if (seat.y_position >= minRow && seat.y_position <= maxRow &&
                seat.x_position >= minCol && seat.x_position <= maxCol) {
                if (state.selectedSeats.indexOf(seat.label) === -1) {
                    state.selectedSeats.push(seat.label);
                }
            }
        });
    }

    /**
     * Update selection count display
     */
    function updateSelectionCount() {
        var badge = document.getElementById('seat-count-badge');
        if (badge && state.selectedSeats.length > 0) {
            var available = state.seats.filter(function(s) { return !s.is_blocked; }).length;
            badge.textContent = available + ' seats (' + state.selectedSeats.length + ' selected)';
        }
    }

    function bindToolEvents() {
        document.querySelectorAll('.seat-tool').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.seat-tool').forEach(function(b) {
                    b.classList.remove('active');
                });
                btn.classList.add('active');
                state.currentTool = btn.dataset.tool;
                state.selectedCategory = null;

                // Clear category selection
                document.querySelectorAll('.seat-category-btn').forEach(function(b) {
                    b.classList.remove('active');
                });

                log('Tool selected', state.currentTool);
            });
        });
    }

    function bindCategoryEvents() {
        document.querySelectorAll('.seat-category-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.seat-category-btn').forEach(function(b) {
                    b.classList.remove('active');
                });
                btn.classList.add('active');
                state.selectedCategory = parseInt(btn.dataset.categoryId);
                state.currentTool = 'category';

                // Clear tool selection
                document.querySelectorAll('.seat-tool').forEach(function(b) {
                    b.classList.remove('active');
                });

                log('Category selected', state.selectedCategory);
            });
        });
    }

    function bindSaveButton() {
        var saveBtn = document.getElementById('save-seats-btn');
        if (saveBtn) {
            saveBtn.addEventListener('click', function() {
                save();
            });
        }
    }

    function updateSeatCount() {
        var available = state.seats.filter(function(s) { return !s.is_blocked; }).length;
        var badge = document.getElementById('seat-count-badge');
        if (badge) {
            badge.textContent = available + ' seats';
        }
    }

    function save() {
        if (!state.saveUrl) {
            console.error('[SeatLayoutEditor] No save URL configured');
            return;
        }

        var saveBtn = document.getElementById('save-seats-btn');
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';
        }

        var formData = new FormData();
        formData.append('seats', JSON.stringify(state.seats));
        formData.append('_csrf', state.csrfToken);

        fetch(state.saveUrl, {
            method: 'POST',
            body: formData,
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                state.isDirty = false;
                // Update button to show success
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.classList.remove('btn-success');
                    saveBtn.classList.add('btn-outline-success');
                    saveBtn.innerHTML = '<i class="fas fa-check me-1"></i> Saved!';
                    // Reset button after 2 seconds
                    setTimeout(function() {
                        saveBtn.classList.remove('btn-outline-success');
                        saveBtn.classList.add('btn-success');
                        saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Changes';
                    }, 2000);
                }
                if (data.total_seats !== undefined) {
                    var badge = document.getElementById('seat-count-badge');
                    if (badge) {
                        badge.textContent = data.total_seats + ' seats';
                    }
                }
            } else {
                // Only alert on error
                alert(data.error || 'Failed to save');
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Changes';
                }
            }
        })
        .catch(function(error) {
            console.error('Save error:', error);
            alert('Failed to save: ' + error.message);
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Changes';
            }
        });
    }

    function showNotification(type, message) {
        // Try to use toastr if available
        if (typeof toastr !== 'undefined') {
            if (type === 'success') {
                toastr.success(message);
            } else {
                toastr.error(message);
            }
        } else {
            // Fallback to alert
            alert(message);
        }
    }

    function getSeats() {
        return state.seats;
    }

    function isDirty() {
        return state.isDirty;
    }

    function destroy() {
        if (state.container) {
            state.container.innerHTML = '';
        }
        instance = null;
    }

    /**
     * Update categories and re-render
     * @param {Array} newCategories - Array of category objects
     */
    function updateCategories(newCategories) {
        state.categories = newCategories || [];
        render();
        log('Categories updated', state.categories);
    }

    /**
     * Clear category_id from seats that had a deleted category
     * @param {number} categoryId - The deleted category ID
     */
    function clearCategoryFromSeats(categoryId) {
        state.seats.forEach(function(seat) {
            if (seat.category_id == categoryId) {
                seat.category_id = null;
            }
        });
        render();
        log('Cleared category from seats', categoryId);
    }

    /**
     * Bind selection tool buttons (All, Clear, Invert)
     */
    function bindSelectionTools() {
        // Select All
        var selectAllBtn = document.getElementById('select-all-btn');
        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function() {
                state.selectedSeats = state.seats.filter(function(s) {
                    return !s.is_blocked;
                }).map(function(s) {
                    return s.label;
                });
                render();
                updateSelectionCount();
                log('Select all', state.selectedSeats.length);
            });
        }

        // Clear Selection
        var clearBtn = document.getElementById('clear-selection-btn');
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                state.selectedSeats = [];
                state.lastClickedSeat = null;
                render();
                updateSeatCount();
                log('Clear selection');
            });
        }

        // Invert Selection
        var invertBtn = document.getElementById('invert-selection-btn');
        if (invertBtn) {
            invertBtn.addEventListener('click', function() {
                var newSelection = [];
                state.seats.forEach(function(seat) {
                    if (!seat.is_blocked && state.selectedSeats.indexOf(seat.label) === -1) {
                        newSelection.push(seat.label);
                    }
                });
                state.selectedSeats = newSelection;
                render();
                updateSelectionCount();
                log('Invert selection', state.selectedSeats.length);
            });
        }
    }

    /**
     * Bind category dropdown actions
     */
    function bindCategoryActions() {
        // Select all seats with this category
        document.querySelectorAll('.select-category-seats-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var item = this.closest('.category-item');
                var catId = parseInt(item.dataset.categoryId);
                state.selectedSeats = state.seats.filter(function(s) {
                    return s.category_id == catId && !s.is_blocked;
                }).map(function(s) {
                    return s.label;
                });
                render();
                updateSelectionCount();
                log('Selected all seats with category', catId);
            });
        });

        // Assign category to selected seats
        document.querySelectorAll('.assign-category-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                if (state.selectedSeats.length === 0) {
                    alert('No seats selected. Select seats first.');
                    return;
                }
                var item = this.closest('.category-item');
                var catId = parseInt(item.dataset.categoryId);
                getSelectedSeatObjects().forEach(function(seat) {
                    if (!seat.is_blocked) {
                        seat.category_id = catId;
                    }
                });
                state.isDirty = true;
                render();
                log('Assigned category to selected seats', catId);
            });
        });

        // Assign all uncategorized seats to this category
        document.querySelectorAll('.assign-uncategorized-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var item = this.closest('.category-item');
                var catId = parseInt(item.dataset.categoryId);
                var count = 0;
                state.seats.forEach(function(seat) {
                    if (!seat.is_blocked && !seat.category_id) {
                        seat.category_id = catId;
                        count++;
                    }
                });
                if (count > 0) {
                    state.isDirty = true;
                    render();
                    log('Assigned ' + count + ' uncategorized seats to category', catId);
                } else {
                    alert('No uncategorized seats to assign.');
                }
            });
        });
    }

    // Warn before leaving if unsaved changes
    window.addEventListener('beforeunload', function(e) {
        if (state.isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    return {
        init: init,
        getSeats: getSeats,
        isDirty: isDirty,
        save: save,
        destroy: destroy,
        updateCategories: updateCategories,
        clearCategoryFromSeats: clearCategoryFromSeats,
    };
})();
