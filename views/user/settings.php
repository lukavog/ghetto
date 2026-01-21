<?php

/**
 * User Settings View
 *
 * Tabbed settings page with Account, Preferences, and Privacy tabs.
 *
 * @var yii\web\View $this
 * @var app\models\User $model
 * @var app\models\ChangePasswordForm $passwordForm
 * @var array $preferences
 * @var string $activeTab
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\SeoHelper;
use app\helpers\ConfigHelper;
use app\helpers\LanguageHelper;
use app\helpers\VariableHelper;
use app\models\Language;
use app\models\Variable;

SeoHelper::setTitle(T::t('Settings'));

$this->params['breadcrumbs'][] = T::t('Settings');

$allowAccountDeletion = ConfigHelper::getBool('allow_account_deletion', true);
$deletionRequiresPassword = ConfigHelper::getBool('deletion_requires_password', true);

// Get available languages
$languages = Language::getEnabledList();

// Tab configuration
$tabs = [
    'account' => [
        'label' => T::t('Account'),
        'icon' => 'fas fa-user-shield',
    ],
    'preferences' => [
        'label' => T::t('Preferences'),
        'icon' => 'fas fa-sliders-h',
    ],
    'privacy' => [
        'label' => T::t('Privacy'),
        'icon' => 'fas fa-lock',
    ],
];

// Add Custom Fields tab if enabled and has variables
$showCustomTab = VariableHelper::isEnabled() && VariableHelper::getConfig('showInUserSettings', true);
$userVariables = $showCustomTab ? VariableHelper::getGroupedVariables(Variable::ENTITY_USER) : [];
if ($showCustomTab && !empty($userVariables)) {
    $tabs['custom'] = [
        'label' => T::t(VariableHelper::getConfig('userSettingsTabLabel', 'Custom Fields')),
        'icon' => VariableHelper::getConfig('userSettingsTabIcon', 'fas fa-th-list'),
    ];
}

echo Html::beginTag('div', ['class' => 'user-settings py-4']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-10']);

            // Header
            echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
                echo Html::tag('h2',
                    Html::tag('i', '', ['class' => 'fas fa-cog me-2']) . T::t('Settings'),
                    ['class' => 'mb-0']
                );
                echo Html::a(
                    Html::tag('i', '', ['class' => 'fas fa-user me-2']) . T::t('My Profile'),
                    ['profile'],
                    ['class' => 'btn btn-outline-primary']
                );
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-body p-0']);

                    echo Html::beginTag('div', ['class' => 'row g-0']);

                        // Sidebar Tabs
                        echo Html::beginTag('div', ['class' => 'col-md-3 border-end']);
                            echo Html::beginTag('div', ['class' => 'nav flex-column nav-pills p-3', 'id' => 'settings-tabs', 'role' => 'tablist', 'aria-orientation' => 'vertical']);
                            foreach ($tabs as $tabId => $tab) {
                                echo Html::a(
                                    Html::tag('i', '', ['class' => $tab['icon'] . ' me-2']) . $tab['label'],
                                    '#tab-' . $tabId,
                                    [
                                        'class' => 'nav-link text-start' . ($activeTab === $tabId ? ' active' : ''),
                                        'id' => 'tab-link-' . $tabId,
                                        'data-bs-toggle' => 'pill',
                                        'role' => 'tab',
                                        'aria-controls' => 'tab-' . $tabId,
                                        'aria-selected' => $activeTab === $tabId ? 'true' : 'false',
                                    ]
                                );
                            }
                            echo Html::endTag('div');
                        echo Html::endTag('div');

                        // Tab Content
                        echo Html::beginTag('div', ['class' => 'col-md-9']);
                            echo Html::beginTag('div', ['class' => 'tab-content p-4', 'id' => 'settings-tabs-content']);

                                // Account Tab
                                echo Html::beginTag('div', [
                                    'class' => 'tab-pane fade' . ($activeTab === 'account' ? ' show active' : ''),
                                    'id' => 'tab-account',
                                    'role' => 'tabpanel',
                                    'aria-labelledby' => 'tab-link-account',
                                ]);

                                    // Profile Picture Section
                                    echo Html::tag('h4', T::t('Profile Picture'), ['class' => 'mb-4']);

                                    echo Html::beginTag('div', ['class' => 'row align-items-center mb-4']);
                                        // Current Avatar
                                        echo Html::beginTag('div', ['class' => 'col-auto']);
                                            echo Html::img($model->getAvatarUrl(), [
                                                'class' => 'rounded-circle avatar-lg avatar-img',
                                                'alt' => T::t('Profile picture'),
                                            ]);
                                        echo Html::endTag('div');

                                        // Upload Form
                                        echo Html::beginTag('div', ['class' => 'col']);
                                            echo Html::beginForm(['upload-avatar'], 'post', [
                                                'enctype' => 'multipart/form-data',
                                                'id' => 'avatar-upload-form',
                                            ]);
                                                echo Html::beginTag('div', ['class' => 'mb-2']);
                                                    echo Html::fileInput('avatar', null, [
                                                        'class' => 'form-control',
                                                        'accept' => 'image/jpeg,image/png,image/gif,image/webp',
                                                    ]);
                                                    echo Html::tag('small', T::t('Max size: 10MB. Formats: JPG, PNG, GIF, WebP'), ['class' => 'form-text text-muted']);
                                                echo Html::endTag('div');
                                                echo Html::beginTag('div', ['class' => 'd-flex gap-2']);
                                                    echo Html::submitButton(
                                                        Html::tag('i', '', ['class' => 'fas fa-upload me-2']) . T::t('Upload'),
                                                        ['class' => 'btn btn-primary btn-sm']
                                                    );
                                                echo Html::endTag('div');
                                            echo Html::endForm();

                                            // Remove Avatar button
                                            if ($model->hasAvatar()) {
                                                echo Html::beginForm(['remove-avatar'], 'post', ['class' => 'mt-2']);
                                                    echo Html::submitButton(
                                                        Html::tag('i', '', ['class' => 'fas fa-trash me-2']) . T::t('Remove'),
                                                        [
                                                            'class' => 'btn btn-outline-danger btn-sm',
                                                            'data-confirm' => T::t('Are you sure you want to remove your profile picture?'),
                                                        ]
                                                    );
                                                echo Html::endForm();
                                            }
                                        echo Html::endTag('div');
                                    echo Html::endTag('div');

                                    echo Html::tag('hr', '', ['class' => 'my-4']);

                                    echo Html::tag('h4', T::t('Change Password'), ['class' => 'mb-4']);

                                    $form = ActiveForm::begin([
                                        'id' => 'change-password-form',
                                        'action' => ['change-password'],
                                        'method' => 'post',
                                    ]);

                                        echo $form->field($passwordForm, 'currentPassword')->passwordInput([
                                            'class' => 'form-control',
                                            'autocomplete' => 'current-password',
                                        ]);

                                        echo $form->field($passwordForm, 'newPassword')->passwordInput([
                                            'class' => 'form-control',
                                            'autocomplete' => 'new-password',
                                        ])->hint(strtr(T::t('Minimum {min} characters.'), ['{min}' => ConfigHelper::getPasswordMinLength()]));

                                        echo $form->field($passwordForm, 'newPasswordRepeat')->passwordInput([
                                            'class' => 'form-control',
                                            'autocomplete' => 'new-password',
                                        ]);

                                        echo Html::beginTag('div', ['class' => 'mt-4']);
                                            echo Html::submitButton(
                                                Html::tag('i', '', ['class' => 'fas fa-key me-2']) . T::t('Change Password'),
                                                ['class' => 'btn btn-primary']
                                            );
                                        echo Html::endTag('div');

                                    ActiveForm::end();

                                    // Connected Accounts (OAuth)
                                    echo Html::tag('hr', '', ['class' => 'my-4']);
                                    echo Html::tag('h4', T::t('Connected Accounts'), ['class' => 'mb-3']);

                                    $oauthAccounts = $model->oauthAccounts ?? [];
                                    if (empty($oauthAccounts)) {
                                        echo Html::tag('p',
                                            Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']) . T::t('No connected accounts.'),
                                            ['class' => 'text-muted']
                                        );
                                    } else {
                                        echo Html::beginTag('ul', ['class' => 'list-group']);
                                        foreach ($oauthAccounts as $account) {
                                            echo Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center']);
                                                echo Html::beginTag('span');
                                                    echo Html::tag('i', '', ['class' => 'fab fa-' . strtolower($account->provider) . ' me-2']);
                                                    echo Html::encode(ucfirst($account->provider));
                                                echo Html::endTag('span');
                                                echo Html::tag('span',
                                                    Html::encode($account->email ?: $account->username),
                                                    ['class' => 'text-muted']
                                                );
                                            echo Html::endTag('li');
                                        }
                                        echo Html::endTag('ul');
                                    }

                                echo Html::endTag('div');

                                // Preferences Tab
                                echo Html::beginTag('div', [
                                    'class' => 'tab-pane fade' . ($activeTab === 'preferences' ? ' show active' : ''),
                                    'id' => 'tab-preferences',
                                    'role' => 'tabpanel',
                                    'aria-labelledby' => 'tab-link-preferences',
                                ]);

                                    echo Html::tag('h4', T::t('Appearance'), ['class' => 'mb-4']);

                                    echo Html::beginForm(['update-preferences'], 'post', ['id' => 'preferences-form']);

                                        // Theme preference
                                        echo Html::beginTag('div', ['class' => 'mb-4']);
                                            echo Html::tag('label', T::t('Theme'), ['class' => 'form-label']);
                                            echo Html::beginTag('div', ['class' => 'btn-group w-100', 'role' => 'group']);
                                                $themeOptions = [
                                                    'light' => ['label' => T::t('Light'), 'icon' => 'fas fa-sun'],
                                                    'dark' => ['label' => T::t('Dark'), 'icon' => 'fas fa-moon'],
                                                    'system' => ['label' => T::t('System'), 'icon' => 'fas fa-desktop'],
                                                ];
                                                foreach ($themeOptions as $value => $option) {
                                                    echo Html::radio('theme', $preferences['theme'] === $value, [
                                                        'value' => $value,
                                                        'id' => 'theme-' . $value,
                                                        'class' => 'btn-check',
                                                        'autocomplete' => 'off',
                                                    ]);
                                                    echo Html::tag('label',
                                                        Html::tag('i', '', ['class' => $option['icon'] . ' me-1']) . $option['label'],
                                                        ['class' => 'btn btn-outline-primary', 'for' => 'theme-' . $value]
                                                    );
                                                }
                                            echo Html::endTag('div');
                                            echo Html::tag('small', T::t('Theme changes are applied immediately.'), ['class' => 'form-text text-muted']);
                                        echo Html::endTag('div');

                                        // Language preference
                                        if (LanguageHelper::isEnabled() && !empty($languages)) {
                                            echo Html::beginTag('div', ['class' => 'mb-4']);
                                                echo Html::tag('label', T::t('Language'), ['class' => 'form-label', 'for' => 'language']);
                                                echo Html::dropDownList('language', $preferences['language'], $languages, [
                                                    'class' => 'form-select',
                                                    'id' => 'language',
                                                ]);
                                                echo Html::tag('small', T::t('Select your preferred language.'), ['class' => 'form-text text-muted']);
                                            echo Html::endTag('div');
                                        }

                                        echo Html::beginTag('div', ['class' => 'mt-4']);
                                            echo Html::submitButton(
                                                Html::tag('i', '', ['class' => 'fas fa-save me-2']) . T::t('Save Preferences'),
                                                ['class' => 'btn btn-primary']
                                            );
                                        echo Html::endTag('div');

                                    echo Html::endForm();

                                    // Future extensibility note
                                    echo Html::tag('hr', '', ['class' => 'my-4']);
                                    echo Html::beginTag('div', ['class' => 'alert alert-info']);
                                        echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                                        echo T::t('More preferences will be available soon.');
                                    echo Html::endTag('div');

                                echo Html::endTag('div');

                                // Privacy Tab
                                echo Html::beginTag('div', [
                                    'class' => 'tab-pane fade' . ($activeTab === 'privacy' ? ' show active' : ''),
                                    'id' => 'tab-privacy',
                                    'role' => 'tabpanel',
                                    'aria-labelledby' => 'tab-link-privacy',
                                ]);

                                    echo Html::tag('h4', T::t('Privacy & Data'), ['class' => 'mb-4']);

                                    // Download data section
                                    echo Html::beginTag('div', ['class' => 'mb-4']);
                                        echo Html::tag('h5', T::t('Download Your Data'), ['class' => 'mb-2']);
                                        echo Html::tag('p', T::t('Request a copy of your personal data.'), ['class' => 'text-muted mb-3']);
                                        echo Html::button(
                                            Html::tag('i', '', ['class' => 'fas fa-download me-2']) . T::t('Request Data Export'),
                                            ['class' => 'btn btn-outline-secondary', 'disabled' => true]
                                        );
                                        echo Html::tag('small', T::t('Coming soon.'), ['class' => 'form-text text-muted d-block mt-2']);
                                    echo Html::endTag('div');

                                    // Delete account section
                                    if ($allowAccountDeletion) {
                                        echo Html::tag('hr', '', ['class' => 'my-4']);

                                        echo Html::beginTag('div', ['class' => 'border border-danger rounded p-4']);
                                            echo Html::tag('h5',
                                                Html::tag('i', '', ['class' => 'fas fa-exclamation-triangle me-2 text-danger']) . T::t('Delete Account'),
                                                ['class' => 'text-danger mb-3']
                                            );
                                            echo Html::tag('p', T::t('Once you delete your account, there is no going back. Please be certain.'), ['class' => 'mb-3']);

                                            echo Html::button(
                                                Html::tag('i', '', ['class' => 'fas fa-trash me-2']) . T::t('Delete My Account'),
                                                [
                                                    'class' => 'btn btn-danger',
                                                    'data-bs-toggle' => 'modal',
                                                    'data-bs-target' => '#deleteAccountModal',
                                                ]
                                            );
                                        echo Html::endTag('div');
                                    }

                                echo Html::endTag('div');

                                // Custom Fields Tab
                                if (!empty($userVariables)) {
                                    echo Html::beginTag('div', [
                                        'class' => 'tab-pane fade' . ($activeTab === 'custom' ? ' show active' : ''),
                                        'id' => 'tab-custom',
                                        'role' => 'tabpanel',
                                        'aria-labelledby' => 'tab-link-custom',
                                    ]);

                                        echo Html::tag('h4', T::t('Custom Fields'), ['class' => 'mb-4']);

                                        // Get current values
                                        $userValues = VariableHelper::getUserVariables();

                                        echo Html::beginForm(['update-variables'], 'post', ['id' => 'custom-fields-form']);

                                        $groupLabels = Variable::getGroupOptions();
                                        foreach ($userVariables as $group => $variables) {
                                            $groupLabel = $groupLabels[$group] ?? ucfirst($group);
                                            echo Html::tag('h5', T::t($groupLabel), ['class' => 'mt-4 mb-3 text-muted border-bottom pb-2']);

                                            foreach ($variables as $variable) {
                                                // Check if user can edit this variable
                                                if (!$variable->canEdit(null, true)) {
                                                    continue;
                                                }

                                                $currentValue = $userValues[$variable->variable_key] ?? $variable->getTypedDefault();

                                                echo Html::beginTag('div', ['class' => 'mb-3']);
                                                    echo Html::tag('label', Html::encode($variable->name), [
                                                        'class' => 'form-label' . ($variable->is_required ? ' required' : ''),
                                                        'for' => 'var-' . $variable->variable_key,
                                                    ]);

                                                    // Render appropriate input based on data_type
                                                    echo VariableHelper::renderInput($variable, $currentValue);

                                                    if ($variable->description) {
                                                        echo Html::tag('small', Html::encode($variable->description), ['class' => 'form-text text-muted']);
                                                    }
                                                echo Html::endTag('div');
                                            }
                                        }

                                        echo Html::beginTag('div', ['class' => 'mt-4']);
                                            echo Html::submitButton(
                                                Html::tag('i', '', ['class' => 'fas fa-save me-2']) . T::t('Save Custom Fields'),
                                                ['class' => 'btn btn-primary']
                                            );
                                        echo Html::endTag('div');

                                        echo Html::endForm();

                                    echo Html::endTag('div');
                                }

                            echo Html::endTag('div');
                        echo Html::endTag('div');

                    echo Html::endTag('div');

                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// Delete Account Modal
if ($allowAccountDeletion) {
    echo Html::beginTag('div', [
        'class' => 'modal fade',
        'id' => 'deleteAccountModal',
        'tabindex' => '-1',
        'aria-labelledby' => 'deleteAccountModalLabel',
        'aria-hidden' => 'true',
    ]);
        echo Html::beginTag('div', ['class' => 'modal-dialog']);
            echo Html::beginTag('div', ['class' => 'modal-content']);
                echo Html::beginForm(['delete-account'], 'post');

                    echo Html::beginTag('div', ['class' => 'modal-header border-danger']);
                        echo Html::tag('h5',
                            Html::tag('i', '', ['class' => 'fas fa-exclamation-triangle me-2 text-danger']) . T::t('Delete Account'),
                            ['class' => 'modal-title', 'id' => 'deleteAccountModalLabel']
                        );
                        echo Html::button(
                            Html::tag('span', '&times;', ['aria-hidden' => 'true']),
                            ['class' => 'btn-close', 'data-bs-dismiss' => 'modal', 'aria-label' => T::t('Close')]
                        );
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['class' => 'modal-body']);
                        echo Html::tag('p', T::t('Are you absolutely sure you want to delete your account?'), ['class' => 'fw-bold']);
                        echo Html::tag('p', T::t('This action cannot be undone. All your data will be permanently removed.'));

                        if ($deletionRequiresPassword) {
                            echo Html::beginTag('div', ['class' => 'mt-3']);
                                echo Html::tag('label', T::t('Enter your password to confirm:'), ['class' => 'form-label', 'for' => 'delete-password']);
                                echo Html::passwordInput('password', '', [
                                    'class' => 'form-control',
                                    'id' => 'delete-password',
                                    'required' => true,
                                    'autocomplete' => 'current-password',
                                ]);
                            echo Html::endTag('div');
                        }
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['class' => 'modal-footer']);
                        echo Html::button(T::t('Cancel'), ['class' => 'btn btn-secondary', 'data-bs-dismiss' => 'modal']);
                        echo Html::submitButton(
                            Html::tag('i', '', ['class' => 'fas fa-trash me-2']) . T::t('Yes, Delete My Account'),
                            ['class' => 'btn btn-danger']
                        );
                    echo Html::endTag('div');

                echo Html::endForm();
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');
}

// Theme change JavaScript
$themeJs = <<<JS
// Handle theme button clicks
document.querySelectorAll('input[name="theme"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        var theme = this.value;
        var effectiveTheme = theme;

        if (theme === 'system') {
            effectiveTheme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }

        document.documentElement.setAttribute('data-theme', effectiveTheme);
        document.documentElement.setAttribute('data-bs-theme', effectiveTheme);

        try {
            localStorage.setItem('theme-preference', theme);
        } catch(e) {}
    });
});
JS;
$this->registerJs($themeJs);
