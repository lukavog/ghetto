<?php

/**
 * Update Seat Layout (with Seat Editor)
 *
 * @var yii\web\View $this
 * @var app\models\EventSeatLayout $model
 * @var array $seats
 * @var array $categories
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Json;
use yii\helpers\Url;
use app\helpers\T;
use app\widgets\admin\AdminFormSubmit;

$this->title = T::t('Edit: {name}', ['name' => $model->name]);

// Register JS and CSS with cache buster based on file modification time
$jsCacheBuster = '?v=' . filemtime(Yii::getAlias('@webroot/js/seat-layout-editor.js'));
$cssCacheBuster = '?v=' . filemtime(Yii::getAlias('@webroot/css/seat-layout-editor.css'));
$this->registerCssFile('@web/css/seat-layout-editor.css' . $cssCacheBuster, ['depends' => [\yii\bootstrap5\BootstrapAsset::class]]);
$this->registerJsFile('@web/js/seat-layout-editor.js' . $jsCacheBuster, ['depends' => [\yii\web\JqueryAsset::class]]);

echo Html::beginTag('div', ['class' => 'admin-seat-layouts-update']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::beginTag('div');
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Layouts'),
                ['index'],
                ['class' => 'btn btn-outline-secondary me-2']
            );
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-eye me-2']) . T::t('View'),
                ['view', 'id' => $model->id],
                ['class' => 'btn btn-outline-secondary']
            );
        echo Html::endTag('div');
        echo Html::tag('h4', Html::encode($model->name), ['class' => 'mb-0']);
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content - Seat Editor
        echo Html::beginTag('div', ['class' => 'col-lg-9']);

            // Seat Editor Card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header d-flex justify-content-between align-items-center']);
                    echo Html::beginTag('div');
                        echo Html::tag('i', '', ['class' => 'fas fa-th me-2']);
                        echo Html::tag('span', T::t('Seat Editor'), ['class' => 'fw-medium']);
                        echo Html::tag('span', T::t('{count} seats', ['count' => $model->total_seats]), [
                            'class' => 'badge bg-secondary ms-2',
                            'id' => 'seat-count-badge'
                        ]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div');
                        echo Html::button(
                            Html::tag('i', '', ['class' => 'fas fa-save me-1']) . T::t('Save Changes'),
                            ['class' => 'btn btn-sm btn-success', 'id' => 'save-seats-btn']
                        );
                    echo Html::endTag('div');
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    // Warning if no seats
                    if (empty($seats)) {
                        echo Html::beginTag('div', ['class' => 'alert alert-warning']);
                            echo Html::tag('i', '', ['class' => 'fas fa-exclamation-triangle me-2']);
                            echo Html::tag('strong', T::t('No seats found.'));
                            echo ' ' . T::t('The seat data may not have been saved properly. Please click "Regenerate Seats" to create the seats.');
                            echo Html::tag('div', Html::a(
                                Html::tag('i', '', ['class' => 'fas fa-sync me-2']) . T::t('Regenerate Seats'),
                                ['regenerate-seats', 'id' => $model->id],
                                ['class' => 'btn btn-warning mt-2', 'data-method' => 'post', 'data-confirm' => T::t('This will create all seats based on the layout configuration. Continue?')]
                            ), ['class' => 'mt-2']);
                        echo Html::endTag('div');
                    }

                    // Editor container
                    echo Html::tag('div', '', [
                        'id' => 'seat-editor',
                        'data-save-url' => Url::to(['save-seats', 'id' => $model->id]),
                        'data-csrf-token' => Yii::$app->request->csrfToken,
                    ]);

                    // Inline legend below grid
                    echo Html::beginTag('div', ['class' => 'd-flex flex-wrap gap-3 justify-content-center mt-3 pt-3 border-top small text-body-secondary']);
                        echo Html::tag('span', Html::tag('span', '?', ['class' => 'seat-legend-box seat-uncategorized']) . ' ' . T::t('Uncategorized'));
                        echo Html::tag('span', Html::tag('span', '', ['class' => 'seat-legend-box seat-blocked']) . ' ' . T::t('Blocked'));
                        echo Html::tag('span', Html::tag('span', '', ['class' => 'seat-legend-box seat-accessible']) . ' ' . T::t('Accessible'));
                        echo Html::tag('span', Html::tag('span', '', ['class' => 'seat-legend-box seat-selected-legend']) . ' ' . T::t('Selected'));
                    echo Html::endTag('div');

                    // Keyboard shortcuts tip (different for grid vs tables)
                    if ($model->layout_type === 'tables') {
                        echo Html::tag('p',
                            T::t('Tip: {ctrl} to toggle selection', [
                                'ctrl' => Html::tag('kbd', 'Ctrl') . '+' . T::t('click'),
                            ]),
                            ['class' => 'text-center small text-body-secondary mt-2 mb-0']
                        );
                    } else {
                        echo Html::tag('p',
                            T::t('Tip: {shift} for range, {ctrl} to toggle', [
                                'shift' => Html::tag('kbd', 'Shift') . '+' . T::t('click'),
                                'ctrl' => Html::tag('kbd', 'Ctrl') . '+' . T::t('click'),
                            ]),
                            ['class' => 'text-center small text-body-secondary mt-2 mb-0']
                        );
                    }

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Basic Info Card (collapsible)
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']) .
                        Html::tag('span', T::t('Layout Settings'), ['class' => 'fw-medium']),
                        '#layout-settings',
                        ['data-bs-toggle' => 'collapse', 'class' => 'text-decoration-none text-body']
                    );
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'collapse', 'id' => 'layout-settings']);
                    echo Html::beginTag('div', ['class' => 'card-body']);

                        $form = ActiveForm::begin(['id' => 'layout-form']);

                        echo Html::beginTag('div', ['class' => 'row']);
                            echo Html::beginTag('div', ['class' => 'col-md-6']);
                                echo $form->field($model, 'name')->textInput(['maxlength' => 100]);
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'col-md-3']);
                                echo $form->field($model, 'status')->dropDownList(\app\models\EventSeatLayout::getStatusOptions());
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'col-md-3']);
                                echo $form->field($model, 'is_template')->checkbox();
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        echo $form->field($model, 'description')->textarea(['rows' => 2]);

                        echo Html::submitButton(T::t('Save Settings'), ['class' => 'btn btn-primary']);

                        ActiveForm::end();

                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

        // Sidebar - Tools & Categories
        echo Html::beginTag('div', ['class' => 'col-lg-3']);

            // Tools Card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('i', '', ['class' => 'fas fa-tools me-2']);
                    echo Html::tag('span', T::t('Tools'), ['class' => 'fw-medium']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo Html::beginTag('div', ['class' => 'd-grid gap-2 mb-3']);
                        echo Html::button(
                            Html::tag('i', '', ['class' => 'fas fa-mouse-pointer me-2']) . T::t('Select'),
                            ['class' => 'btn btn-outline-secondary seat-tool active', 'data-tool' => 'select']
                        );
                        echo Html::button(
                            Html::tag('i', '', ['class' => 'fas fa-ban me-2']) . T::t('Block/Unblock'),
                            ['class' => 'btn btn-outline-secondary seat-tool', 'data-tool' => 'block']
                        );
                        echo Html::button(
                            Html::tag('i', '', ['class' => 'fas fa-wheelchair me-2']) . T::t('Accessible'),
                            ['class' => 'btn btn-outline-secondary seat-tool', 'data-tool' => 'accessible']
                        );
                    echo Html::endTag('div');

                    // Selection tools
                    echo Html::tag('p', T::t('Selection'), ['class' => 'small text-body-secondary mb-2 fw-medium']);
                    echo Html::beginTag('div', ['class' => 'd-flex flex-wrap gap-1']);
                        echo Html::button(
                            Html::tag('i', '', ['class' => 'fas fa-check-double me-1']) . T::t('All'),
                            ['class' => 'btn btn-sm btn-outline-secondary', 'id' => 'select-all-btn', 'title' => T::t('Select all seats')]
                        );
                        echo Html::button(
                            Html::tag('i', '', ['class' => 'fas fa-times me-1']) . T::t('Clear'),
                            ['class' => 'btn btn-sm btn-outline-secondary', 'id' => 'clear-selection-btn', 'title' => T::t('Clear selection')]
                        );
                        echo Html::button(
                            Html::tag('i', '', ['class' => 'fas fa-exchange-alt me-1']) . T::t('Invert'),
                            ['class' => 'btn btn-sm btn-outline-secondary', 'id' => 'invert-selection-btn', 'title' => T::t('Invert selection')]
                        );
                    echo Html::endTag('div');

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Categories Card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header d-flex justify-content-between align-items-center']);
                    echo Html::beginTag('div');
                        echo Html::tag('i', '', ['class' => 'fas fa-tags me-2']);
                        echo Html::tag('span', T::t('Categories'), ['class' => 'fw-medium']);
                    echo Html::endTag('div');
                    echo Html::button(
                        Html::tag('i', '', ['class' => 'fas fa-plus']),
                        ['class' => 'btn btn-sm btn-outline-primary', 'id' => 'add-category-btn', 'title' => T::t('Add Category')]
                    );
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo Html::tag('p', T::t('Click to assign. Use dropdown for actions.'), ['class' => 'small text-muted mb-3']);

                    echo Html::beginTag('div', ['class' => 'd-grid gap-2', 'id' => 'category-buttons']);
                        foreach ($categories as $cat) {
                            echo Html::beginTag('div', ['class' => 'btn-group w-100 category-item', 'data-category-id' => $cat['id']]);
                                echo Html::button(
                                    Html::tag('span', '', [
                                        'class' => 'd-inline-block rounded me-2',
                                        'style' => "width: 16px; height: 16px; background-color: {$cat['color']};"
                                    ]) . Html::encode($cat['name']),
                                    [
                                        'class' => 'btn btn-outline-secondary text-start seat-category-btn flex-grow-1',
                                        'data-category-id' => $cat['id'],
                                        'data-category-color' => $cat['color'],
                                        'data-category-name' => $cat['name'],
                                    ]
                                );
                                // Dropdown toggle (small square arrow)
                                echo Html::button(
                                    Html::tag('span', T::t('Toggle Dropdown'), ['class' => 'visually-hidden']),
                                    [
                                        'class' => 'btn btn-outline-secondary dropdown-toggle dropdown-toggle-split category-dropdown-toggle',
                                        'data-bs-toggle' => 'dropdown',
                                        'aria-expanded' => 'false',
                                    ]
                                );
                                // Dropdown menu
                                echo Html::beginTag('ul', ['class' => 'dropdown-menu dropdown-menu-end']);
                                    echo Html::tag('li', Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-check-double me-2']) . T::t('Select all with this category'),
                                        '#',
                                        ['class' => 'dropdown-item select-category-seats-btn']
                                    ));
                                    echo Html::tag('li', Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-fill me-2']) . T::t('Assign to selected seats'),
                                        '#',
                                        ['class' => 'dropdown-item assign-category-btn']
                                    ));
                                    echo Html::tag('li', Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-question me-2']) . T::t('Assign all uncategorized'),
                                        '#',
                                        ['class' => 'dropdown-item assign-uncategorized-btn']
                                    ));
                                    echo Html::tag('li', '', ['class' => 'dropdown-divider']);
                                    echo Html::tag('li', Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-pencil-alt me-2']) . T::t('Edit'),
                                        '#',
                                        ['class' => 'dropdown-item edit-category-btn']
                                    ));
                                    echo Html::tag('li', Html::a(
                                        Html::tag('i', '', ['class' => 'fas fa-trash me-2 text-danger']) . T::t('Delete'),
                                        '#',
                                        ['class' => 'dropdown-item text-danger delete-category-btn']
                                    ));
                                echo Html::endTag('ul');
                            echo Html::endTag('div');
                        }
                    echo Html::endTag('div');

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Category Edit Modal
            echo Html::beginTag('div', ['class' => 'modal fade', 'id' => 'category-modal', 'tabindex' => '-1']);
                echo Html::beginTag('div', ['class' => 'modal-dialog modal-sm']);
                    echo Html::beginTag('div', ['class' => 'modal-content']);
                        echo Html::beginTag('div', ['class' => 'modal-header']);
                            echo Html::tag('h5', T::t('Category'), ['class' => 'modal-title', 'id' => 'category-modal-title']);
                            echo Html::button('', ['type' => 'button', 'class' => 'btn-close', 'data-bs-dismiss' => 'modal']);
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'modal-body']);
                            echo Html::hiddenInput('category_id', '', ['id' => 'category-id-input']);
                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::label(T::t('Name'), 'category-name-input', ['class' => 'form-label']);
                                echo Html::textInput('category_name', '', ['class' => 'form-control', 'id' => 'category-name-input', 'required' => true]);
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::label(T::t('Color'), 'category-color-input', ['class' => 'form-label']);
                                echo Html::input('color', 'category_color', '#3498db', ['class' => 'form-control form-control-color w-100', 'id' => 'category-color-input']);
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'modal-footer']);
                            echo Html::button(T::t('Cancel'), ['type' => 'button', 'class' => 'btn btn-secondary', 'data-bs-dismiss' => 'modal']);
                            echo Html::button(T::t('Save'), ['type' => 'button', 'class' => 'btn btn-primary', 'id' => 'save-category-btn']);
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');

// Initialize editor
$seatsJson = Json::encode($seats);
$categoriesJson = Json::encode($categories);
$saveUrl = Url::to(['save-seats', 'id' => $model->id]);
$saveCategoriesUrl = Url::to(['save-categories', 'id' => $model->id]);
$csrfToken = Yii::$app->request->csrfToken;
$layoutType = $model->layout_type;

$js = <<<JS
SeatLayoutEditor.init({
    containerId: 'seat-editor',
    saveUrl: '{$saveUrl}',
    csrfToken: '{$csrfToken}',
    seats: {$seatsJson},
    categories: {$categoriesJson},
    layoutType: '{$layoutType}'
});

// Category Management
(function() {
    var modal = new bootstrap.Modal(document.getElementById('category-modal'));
    var categories = {$categoriesJson};
    var saveCategoriesUrl = '{$saveCategoriesUrl}';
    var csrfToken = '{$csrfToken}';
    var deletedCategoryId = null;

    // Add category
    document.getElementById('add-category-btn').addEventListener('click', function() {
        document.getElementById('category-modal-title').textContent = 'Add Category';
        document.getElementById('category-id-input').value = '';
        document.getElementById('category-name-input').value = '';
        document.getElementById('category-color-input').value = '#3498db';
        modal.show();
    });

    // Edit category (now in dropdown)
    document.querySelectorAll('.edit-category-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var item = this.closest('.category-item');
            var catBtn = item.querySelector('.seat-category-btn');
            document.getElementById('category-modal-title').textContent = 'Edit Category';
            document.getElementById('category-id-input').value = catBtn.dataset.categoryId;
            document.getElementById('category-name-input').value = catBtn.dataset.categoryName;
            document.getElementById('category-color-input').value = catBtn.dataset.categoryColor;
            modal.show();
        });
    });

    // Delete category (now in dropdown)
    document.querySelectorAll('.delete-category-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (!confirm('Delete this category? Seats will become uncategorized.')) return;
            var item = this.closest('.category-item');
            var catId = parseInt(item.dataset.categoryId);
            deletedCategoryId = catId;
            // Remove from local array
            categories = categories.filter(function(c) { return c.id !== catId; });
            item.remove();
            // Save and update UI
            saveCategoriesAjax(function(data) {
                // Update SeatLayoutEditor state
                if (typeof SeatLayoutEditor !== 'undefined') {
                    // Update categories in editor
                    SeatLayoutEditor.updateCategories(data.categories);
                    // Clear category_id for seats that had the deleted category
                    SeatLayoutEditor.clearCategoryFromSeats(deletedCategoryId);
                }
                deletedCategoryId = null;
            });
        });
    });

    // Save category
    document.getElementById('save-category-btn').addEventListener('click', function() {
        var id = document.getElementById('category-id-input').value;
        var name = document.getElementById('category-name-input').value.trim();
        var color = document.getElementById('category-color-input').value;

        if (!name) {
            alert('Please enter a name');
            return;
        }

        if (id) {
            // Update existing
            categories = categories.map(function(c) {
                if (c.id == id) {
                    return {id: parseInt(id), name: name, color: color};
                }
                return c;
            });
        } else {
            // Add new (temporary ID, server will assign real one)
            categories.push({name: name, color: color});
        }

        saveCategoriesAjax(function() {
            modal.hide();
            location.reload(); // Reload to show updated categories
        });
    });

    function saveCategoriesAjax(callback) {
        fetch(saveCategoriesUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({categories: categories})
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                if (callback) callback(data);
            } else {
                alert(data.error || 'Error saving categories');
            }
        })
        .catch(function(err) {
            alert('Error: ' + err);
        });
    }
})();
JS;
$this->registerJs($js);
