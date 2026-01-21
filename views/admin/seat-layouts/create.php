<?php

/**
 * Create Seat Layout
 *
 * @var yii\web\View $this
 * @var app\models\EventSeatLayout $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\models\EventSeatLayout;
use app\widgets\admin\AdminFormSubmit;

$this->title = T::t('Create Seat Layout');

echo Html::beginTag('div', ['class' => 'admin-seat-layouts-create']);

    // Header
    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Layouts'),
            ['index'],
            ['class' => 'btn btn-outline-secondary']
        );
    echo Html::endTag('div');

    // Form
    $form = ActiveForm::begin(['id' => 'seat-layout-form']);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Basic Info
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                    echo Html::tag('span', T::t('Basic Information'), ['class' => 'fw-medium']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo $form->field($model, 'name')->textInput([
                        'maxlength' => 100,
                        'placeholder' => T::t('e.g., Main Hall, Theater A, Grand Ballroom'),
                    ]);

                    echo $form->field($model, 'description')->textarea([
                        'rows' => 3,
                        'placeholder' => T::t('Optional description for this layout'),
                    ]);

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Layout Configuration
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('i', '', ['class' => 'fas fa-th me-2']);
                    echo Html::tag('span', T::t('Layout Configuration'), ['class' => 'fw-medium']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    // Layout Type Selection
                    echo $form->field($model, 'layout_type')->radioList(EventSeatLayout::getTypeOptions(), [
                        'item' => function ($index, $label, $name, $checked, $value) {
                            $icons = [
                                EventSeatLayout::TYPE_GRID => 'fas fa-th',
                                EventSeatLayout::TYPE_TABLES => 'fas fa-circle',
                            ];
                            $descriptions = [
                                EventSeatLayout::TYPE_GRID => T::t('Configurable rows and columns with flexible labeling'),
                                EventSeatLayout::TYPE_TABLES => T::t('Round tables with seats around them (T1-S1, T1-S2...)'),
                            ];
                            $icon = $icons[$value] ?? 'fas fa-chair';
                            $desc = $descriptions[$value] ?? '';

                            $html = Html::beginTag('div', ['class' => 'form-check form-check-inline mb-3 me-4']);
                            $html .= Html::radio($name, $checked, [
                                'value' => $value,
                                'id' => 'layout-type-' . $value,
                                'class' => 'form-check-input',
                            ]);
                            $html .= Html::label(
                                Html::tag('i', '', ['class' => $icon . ' me-2']) . $label .
                                Html::tag('div', $desc, ['class' => 'small text-muted']),
                                'layout-type-' . $value,
                                ['class' => 'form-check-label']
                            );
                            $html .= Html::endTag('div');
                            return $html;
                        },
                    ])->label(false);

                    // Grid options
                    echo Html::beginTag('div', ['id' => 'grid-options', 'class' => 'mt-3']);

                        // Grid size
                        echo Html::beginTag('div', ['class' => 'row']);
                            echo Html::beginTag('div', ['class' => 'col-md-3']);
                                echo $form->field($model, 'rows')->textInput([
                                    'type' => 'number',
                                    'min' => 1,
                                    'max' => 100,
                                    'value' => $model->rows ?: 10,
                                ]);
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'col-md-3']);
                                echo $form->field($model, 'columns')->textInput([
                                    'type' => 'number',
                                    'min' => 1,
                                    'max' => 100,
                                    'value' => $model->columns ?: 20,
                                ]);
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'col-md-3']);
                                echo Html::label(T::t('Row Labels'), 'row_label_type', ['class' => 'form-label']);
                                echo Html::dropDownList('row_label_type', EventSeatLayout::ROW_LABEL_LETTERS,
                                    EventSeatLayout::getRowLabelTypeOptions(),
                                    ['class' => 'form-select', 'id' => 'row_label_type']
                                );
                            echo Html::endTag('div');
                            echo Html::beginTag('div', ['class' => 'col-md-3']);
                                echo Html::label(T::t('Seat Format'), 'seat_label_format', ['class' => 'form-label']);
                                echo Html::dropDownList('seat_label_format', EventSeatLayout::SEAT_FORMAT_CONCAT,
                                    EventSeatLayout::getSeatLabelFormatOptions(),
                                    ['class' => 'form-select', 'id' => 'seat_label_format']
                                );
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Advanced options (collapsible)
                        echo Html::beginTag('div', ['class' => 'mt-3']);
                            echo Html::a(
                                Html::tag('i', '', ['class' => 'fas fa-cog me-1']) . T::t('Advanced Options'),
                                '#advanced-options',
                                ['data-bs-toggle' => 'collapse', 'class' => 'small text-decoration-none']
                            );

                            echo Html::beginTag('div', ['class' => 'collapse mt-3', 'id' => 'advanced-options']);
                                echo Html::beginTag('div', ['class' => 'row']);
                                    // Custom prefix
                                    echo Html::beginTag('div', ['class' => 'col-md-4', 'id' => 'prefix-field']);
                                        echo Html::label(T::t('Row Prefix'), 'row_label_prefix', ['class' => 'form-label']);
                                        echo Html::textInput('row_label_prefix', '', [
                                            'id' => 'row_label_prefix',
                                            'class' => 'form-control',
                                            'placeholder' => T::t('e.g., Row '),
                                        ]);
                                        echo Html::tag('div', T::t('Added before row label'), ['class' => 'form-text']);
                                    echo Html::endTag('div');

                                    // Start row number
                                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                                        echo Html::label(T::t('Start Row At'), 'row_label_start', ['class' => 'form-label']);
                                        echo Html::textInput('row_label_start', '1', [
                                            'id' => 'row_label_start',
                                            'class' => 'form-control',
                                            'type' => 'number',
                                            'min' => 1,
                                        ]);
                                        echo Html::tag('div', T::t('First row number (for numbers/roman)'), ['class' => 'form-text']);
                                    echo Html::endTag('div');

                                    // Seat number start
                                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                                        echo Html::label(T::t('Start Seat At'), 'seat_number_start', ['class' => 'form-label']);
                                        echo Html::textInput('seat_number_start', '1', [
                                            'id' => 'seat_number_start',
                                            'class' => 'form-control',
                                            'type' => 'number',
                                            'min' => 1,
                                        ]);
                                        echo Html::tag('div', T::t('First seat number in each row'), ['class' => 'form-text']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');

                                // Template field (shown only for template format)
                                echo Html::beginTag('div', ['class' => 'row mt-3', 'id' => 'template-field', 'style' => 'display: none;']);
                                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                                        echo Html::label(T::t('Label Template'), 'seat_label_template', ['class' => 'form-label']);
                                        echo Html::textInput('seat_label_template', '{row}{seat}', [
                                            'id' => 'seat_label_template',
                                            'class' => 'form-control',
                                            'placeholder' => '{row}{seat}',
                                        ]);
                                        echo Html::tag('div', T::t('Use {row} and {seat} as placeholders'), ['class' => 'form-text']);
                                    echo Html::endTag('div');
                                echo Html::endTag('div');
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Preview
                        echo Html::beginTag('div', ['class' => 'mt-3 p-3 bg-light rounded']);
                            echo Html::tag('strong', T::t('Preview: '), ['class' => 'me-2']);
                            echo Html::tag('code', 'A1, A2, A3... B1, B2, B3...', ['id' => 'label-preview']);
                        echo Html::endTag('div');

                    echo Html::endTag('div');

                    // Tables options
                    echo Html::beginTag('div', ['id' => 'tables-options', 'class' => 'row mt-3', 'style' => 'display: none;']);
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            echo Html::label(T::t('Number of Tables'), 'tables', ['class' => 'form-label']);
                            echo Html::textInput('tables', 10, [
                                'id' => 'tables',
                                'class' => 'form-control',
                                'type' => 'number',
                                'min' => 1,
                                'max' => 100,
                            ]);
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            echo Html::label(T::t('Seats per Table'), 'seats_per_table', ['class' => 'form-label']);
                            echo Html::textInput('seats_per_table', 8, [
                                'id' => 'seats_per_table',
                                'class' => 'form-control',
                                'type' => 'number',
                                'min' => 2,
                                'max' => 20,
                            ]);
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Settings
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('i', '', ['class' => 'fas fa-cog me-2']);
                    echo Html::tag('span', T::t('Settings'), ['class' => 'fw-medium']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo $form->field($model, 'is_template')->checkbox([
                        'label' => T::t('Save as reusable template'),
                    ])->hint(T::t('Templates can be assigned to multiple events'));

                    echo $form->field($model, 'status')->dropDownList(EventSeatLayout::getStatusOptions());

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Info
            echo Html::beginTag('div', ['class' => 'card mb-4 bg-info bg-opacity-10 border-info']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::tag('i', '', ['class' => 'fas fa-lightbulb me-2 text-info']);
                    echo Html::tag('strong', T::t('What happens next?'));
                    echo Html::tag('p', T::t('After creating the layout, you can customize individual seats: mark aisles, assign seat categories, and designate accessible spots.'), ['class' => 'mb-0 mt-2 small']);
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => T::t('Seat Layout'),
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');

// JavaScript for layout type toggling and preview
$js = <<<JS
(function() {
    var gridOptions = document.getElementById('grid-options');
    var tablesOptions = document.getElementById('tables-options');
    var templateField = document.getElementById('template-field');
    var prefixField = document.getElementById('prefix-field');
    var previewEl = document.getElementById('label-preview');
    var rowLabelType = document.getElementById('row_label_type');
    var seatFormat = document.getElementById('seat_label_format');

    // Layout type switching
    document.querySelectorAll('input[name="EventSeatLayout[layout_type]"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (this.value === 'grid') {
                gridOptions.style.display = 'block';
                tablesOptions.style.display = 'none';
            } else if (this.value === 'tables') {
                gridOptions.style.display = 'none';
                tablesOptions.style.display = 'flex';
            }
        });
    });

    // Show/hide template field based on seat format
    seatFormat.addEventListener('change', function() {
        templateField.style.display = this.value === 'template' ? 'block' : 'none';
        updatePreview();
    });

    // Update preview on any relevant change
    function updatePreview() {
        var rowType = rowLabelType.value;
        var format = seatFormat.value;
        var prefix = document.getElementById('row_label_prefix').value;
        var template = document.getElementById('seat_label_template').value || '{row}{seat}';
        var rowStart = parseInt(document.getElementById('row_label_start').value) || 1;
        var seatStart = parseInt(document.getElementById('seat_number_start').value) || 1;

        var rowLabels = [];
        if (rowType === 'letters') {
            rowLabels = ['A', 'B', 'C'];
        } else if (rowType === 'numbers') {
            rowLabels = [prefix + rowStart, prefix + (rowStart + 1), prefix + (rowStart + 2)];
        } else if (rowType === 'roman') {
            var romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
            rowLabels = [prefix + romans[rowStart - 1], prefix + romans[rowStart], prefix + romans[rowStart + 1]];
        } else if (rowType === 'custom') {
            rowLabels = [prefix + rowStart, prefix + (rowStart + 1), prefix + (rowStart + 2)];
        }

        var samples = [];
        for (var i = 0; i < 2; i++) {
            var rowLabel = rowLabels[i] || rowLabels[0];
            for (var s = 0; s < 3; s++) {
                var seatNum = seatStart + s;
                var seatLabel;
                if (format === 'concat') {
                    seatLabel = rowLabel + seatNum;
                } else if (format === 'dash') {
                    seatLabel = rowLabel + '-' + seatNum;
                } else if (format === 'template') {
                    seatLabel = template.replace('{row}', rowLabel).replace('{seat}', seatNum);
                }
                samples.push(seatLabel);
            }
            samples.push('...');
        }

        previewEl.textContent = samples.join(' ');
    }

    // Attach change listeners to all relevant inputs
    rowLabelType.addEventListener('change', updatePreview);
    document.getElementById('row_label_prefix').addEventListener('input', updatePreview);
    document.getElementById('row_label_start').addEventListener('input', updatePreview);
    document.getElementById('seat_number_start').addEventListener('input', updatePreview);
    document.getElementById('seat_label_template').addEventListener('input', updatePreview);

    // Trigger initial state
    var checkedRadio = document.querySelector('input[name="EventSeatLayout[layout_type]"]:checked');
    if (checkedRadio) {
        checkedRadio.dispatchEvent(new Event('change'));
    }
    updatePreview();
})();
JS;
$this->registerJs($js);
