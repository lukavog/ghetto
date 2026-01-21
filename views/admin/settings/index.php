<?php

/**
 * System Settings Index View
 *
 * @var yii\web\View $this
 * @var array $groups
 * @var array $groupLabels
 * @var array $groupIcons
 * @var array $featureStatus
 */

use yii\bootstrap5\Html;
use yii\helpers\Url;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;

$this->title = T::t('System Settings');

echo Html::beginTag('div', ['class' => 'admin-settings-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage system configuration settings.',
        'showCreate' => false,
    ]);

    // Search bar
    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::beginTag('div', ['class' => 'input-group', 'style' => 'max-width: 300px;']);
            echo Html::textInput('', '', [
                'id' => 'settingsSearch',
                'class' => 'form-control form-control-sm',
                'placeholder' => T::t('Ctrl+K to search...'),
            ]);
            echo Html::beginTag('span', ['class' => 'input-group-text']);
                echo Html::tag('i', '', ['class' => 'fas fa-search']);
            echo Html::endTag('span');
        echo Html::endTag('div');
    echo Html::endTag('div');

    // =========================================================================
    // Feature Status Panel (Collapsible)
    // =========================================================================
    $disabledCount = $featureStatus['totalDisabled'];
    $enabledCount = $featureStatus['totalEnabled'];

    if ($disabledCount > 0) {
        echo Html::beginTag('div', ['class' => 'mb-3']);
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-exclamation-triangle me-2']) .
                T::t('Feature Status') . ' ' .
                Html::tag('span', $disabledCount . ' ' . T::t('disabled'), ['class' => 'badge bg-warning text-dark ms-2']) .
                Html::tag('i', '', ['class' => 'fas fa-chevron-down ms-2 small']),
                '#featureStatusCollapse',
                [
                    'class' => 'text-muted text-decoration-none small',
                    'data-bs-toggle' => 'collapse',
                    'aria-expanded' => 'false',
                ]
            );
            echo Html::beginTag('div', ['class' => 'collapse mt-2', 'id' => 'featureStatusCollapse']);
                echo Html::beginTag('div', ['class' => 'd-flex flex-wrap gap-1']);
                foreach ($featureStatus['disabled'] as $feature) {
                    $badgeClass = !empty($feature['critical']) ? 'badge bg-danger' : 'badge bg-secondary';
                    echo Html::tag('span',
                        Html::tag('i', '', ['class' => $feature['icon'] . ' me-1']) . $feature['name'],
                        ['class' => $badgeClass . ' small', 'title' => 'features.' . $feature['key'] . ' = false']
                    );
                }
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    }

    // Tabs
    echo Html::beginTag('ul', ['class' => 'nav nav-tabs', 'id' => 'settingsTabs', 'role' => 'tablist']);
    $first = true;
    foreach ($groups as $group => $settings) {
        $label = $groupLabels[$group] ?? ucfirst($group);
        $icon = $groupIcons[$group] ?? 'fas fa-cog';
        echo Html::beginTag('li', ['class' => 'nav-item', 'role' => 'presentation']);
            echo Html::a(
                Html::tag('i', '', ['class' => $icon . ' me-2']) . $label,
                '#tab-' . $group,
                [
                    'class' => 'nav-link' . ($first ? ' active' : ''),
                    'id' => 'tab-link-' . $group,
                    'data-bs-toggle' => 'tab',
                    'role' => 'tab',
                    'aria-controls' => 'tab-' . $group,
                    'aria-selected' => $first ? 'true' : 'false',
                ]
            );
        echo Html::endTag('li');
        $first = false;
    }
    echo Html::endTag('ul');

    // Tab content
    echo Html::beginTag('div', ['class' => 'tab-content', 'id' => 'settingsTabsContent']);
    $first = true;
    foreach ($groups as $group => $settings) {
        echo Html::beginTag('div', [
            'class' => 'tab-pane fade' . ($first ? ' show active' : ''),
            'id' => 'tab-' . $group,
            'role' => 'tabpanel',
            'aria-labelledby' => 'tab-link-' . $group,
        ]);

            echo Html::beginTag('div', ['class' => 'card mt-3']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('table', ['class' => 'table table-hover mb-0']);
                        echo Html::beginTag('thead');
                            echo Html::beginTag('tr');
                                echo Html::tag('th', T::t('Setting'), ['style' => 'width: 200px']);
                                echo Html::tag('th', T::t('Value'));
                                echo Html::tag('th', T::t('Description'));
                                echo Html::tag('th', '', ['style' => 'width: 100px']);
                            echo Html::endTag('tr');
                        echo Html::endTag('thead');
                        echo Html::beginTag('tbody');

                        foreach ($settings as $setting) {
                            echo Html::beginTag('tr', ['data-key' => $setting->setting_key]);

                                // Key
                                echo Html::beginTag('td');
                                    echo Html::tag('code', Html::encode($setting->setting_key));
                                    echo Html::tag('br');
                                    echo Html::tag('small', T::t($setting->setting_type), ['class' => 'badge bg-secondary']);
                                    if ($setting->is_system) {
                                        echo ' ';
                                        echo Html::tag('small', T::t('System'), ['class' => 'badge bg-warning text-dark']);
                                    }
                                echo Html::endTag('td');

                                // Value input
                                echo Html::beginTag('td');
                                $inputId = 'setting-' . $setting->id;
                                $value = $setting->setting_value;

                                switch ($setting->setting_type) {
                                    case 'boolean':
                                        echo Html::beginTag('div', ['class' => 'form-check form-switch']);
                                            echo Html::checkbox('', $value == '1', [
                                                'class' => 'form-check-input setting-input',
                                                'id' => $inputId,
                                                'data-key' => $setting->setting_key,
                                                'data-type' => 'boolean',
                                            ]);
                                        echo Html::endTag('div');
                                        break;

                                    case 'number':
                                        echo Html::textInput('', $value, [
                                            'class' => 'form-control form-control-sm setting-input',
                                            'id' => $inputId,
                                            'type' => 'number',
                                            'data-key' => $setting->setting_key,
                                            'data-type' => 'number',
                                        ]);
                                        break;

                                    case 'json':
                                        echo Html::textarea('', $value, [
                                            'class' => 'form-control form-control-sm setting-input font-monospace',
                                            'id' => $inputId,
                                            'rows' => 3,
                                            'data-key' => $setting->setting_key,
                                            'data-type' => 'json',
                                        ]);
                                        break;

                                    case 'encrypted':
                                        echo Html::passwordInput('', $value ? '********' : '', [
                                            'class' => 'form-control form-control-sm setting-input',
                                            'id' => $inputId,
                                            'data-key' => $setting->setting_key,
                                            'data-type' => 'encrypted',
                                            'placeholder' => T::t('Enter to change'),
                                        ]);
                                        break;

                                    default: // string
                                        if ($setting->options) {
                                            $options = json_decode($setting->options, true) ?: [];
                                            echo Html::dropDownList('', $value, array_combine($options, $options), [
                                                'class' => 'form-select form-select-sm setting-input',
                                                'id' => $inputId,
                                                'data-key' => $setting->setting_key,
                                                'data-type' => 'string',
                                            ]);
                                        } else {
                                            echo Html::textInput('', $value, [
                                                'class' => 'form-control form-control-sm setting-input',
                                                'id' => $inputId,
                                                'data-key' => $setting->setting_key,
                                                'data-type' => 'string',
                                            ]);
                                        }
                                        break;
                                }
                                echo Html::endTag('td');

                                // Description
                                echo Html::beginTag('td');
                                    echo Html::tag('small', Html::encode($setting->description ?: '-'), ['class' => 'text-muted']);
                                echo Html::endTag('td');

                                // Save button
                                echo Html::beginTag('td');
                                    echo Html::button(
                                        Html::tag('i', '', ['class' => 'fas fa-save']),
                                        [
                                            'class' => 'btn btn-sm btn-primary btn-save-setting',
                                            'data-key' => $setting->setting_key,
                                            'title' => T::t('Save'),
                                        ]
                                    );
                                echo Html::endTag('td');

                            echo Html::endTag('tr');
                        }

                        echo Html::endTag('tbody');
                    echo Html::endTag('table');
                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');
        $first = false;
    }
    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript for saving settings
$updateUrl = Url::to(['update']);
$csrfToken = Yii::$app->request->csrfToken;
$errorMessage = T::t('An error occurred');

$js = <<<JS
$(document).on('click', '.btn-save-setting', function() {
    var btn = $(this);
    var key = btn.data('key');
    var row = btn.closest('tr');
    var input = row.find('.setting-input');
    var type = input.data('type');
    var value;

    if (type === 'boolean') {
        value = input.is(':checked') ? 'true' : 'false';
    } else {
        value = input.val();
    }

    btn.prop('disabled', true);
    btn.html('<i class="fas fa-spinner fa-spin"></i>');

    $.ajax({
        url: '{$updateUrl}',
        type: 'POST',
        data: {
            key: key,
            value: value,
            _csrf: '{$csrfToken}'
        },
        success: function(response) {
            btn.prop('disabled', false);
            btn.html('<i class="fas fa-save"></i>');

            if (response.success) {
                btn.removeClass('btn-primary').addClass('btn-success');
                setTimeout(function() {
                    btn.removeClass('btn-success').addClass('btn-primary');
                }, 2000);
            } else {
                alert(response.message || '{$errorMessage}');
            }
        },
        error: function() {
            btn.prop('disabled', false);
            btn.html('<i class="fas fa-save"></i>');
            alert('{$errorMessage}');
        }
    });
});

// Save on Enter key for text inputs
$(document).on('keypress', '.setting-input', function(e) {
    if (e.which === 13 && !$(this).is('textarea')) {
        $(this).closest('tr').find('.btn-save-setting').click();
        return false;
    }
});

// Ctrl+K shortcut to focus search
$(document).on('keydown', function(e) {
    if (e.key === 'k' && (e.ctrlKey || e.metaKey)) {
        e.preventDefault();
        $('#settingsSearch').focus().select();
    }
    // Escape to clear and blur
    if (e.key === 'Escape' && $(e.target).is('#settingsSearch')) {
        $('#settingsSearch').val('').trigger('input').blur();
    }
});

// Settings search filter
$('#settingsSearch').on('input', function() {
    var query = $(this).val().toLowerCase().trim();
    var firstVisibleTab = null;

    // Iterate through each tab pane
    $('#settingsTabsContent .tab-pane').each(function() {
        var tabPane = $(this);
        var tabId = tabPane.attr('id');
        var tabLink = $('#tab-link-' + tabId.replace('tab-', ''));
        var visibleRows = 0;

        // Filter rows in this tab
        tabPane.find('tbody tr').each(function() {
            var row = $(this);
            var key = row.find('code').text().toLowerCase();
            var desc = row.find('td:eq(2)').text().toLowerCase();

            if (query === '' || key.indexOf(query) !== -1 || desc.indexOf(query) !== -1) {
                row.show();
                visibleRows++;
            } else {
                row.hide();
            }
        });

        // Show/hide tab based on results
        if (visibleRows > 0 || query === '') {
            tabLink.parent().show();
            if (!firstVisibleTab) {
                firstVisibleTab = tabId;
            }
        } else {
            tabLink.parent().hide();
        }
    });

    // Switch to first visible tab if current tab is hidden
    if (query !== '') {
        var activeTab = $('#settingsTabs .nav-link.active');
        if (activeTab.parent().is(':hidden') && firstVisibleTab) {
            $('#tab-link-' + firstVisibleTab.replace('tab-', '')).tab('show');
        }
    }
});
JS;
$this->registerJs($js);
