<?php

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Variable;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

/** @var yii\web\View $this */
/** @var app\models\Variable $model */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var array $entityTypes */
/** @var array $dataTypes */
/** @var array $groups */

$isNewRecord = $model->isNewRecord;

$form = ActiveForm::begin([
    'id' => 'variable-form',
]);

echo Html::beginTag('div', ['class' => 'row']);

    // Main content
    echo Html::beginTag('div', ['class' => 'col-lg-8']);

        // Basic Information Card
        FormSectionCard::begin(['title' => 'Basic Information']);

            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'variable_key')->textInput([
                        'maxlength' => true,
                        'autofocus' => $isNewRecord,
                        'placeholder' => PlaceholderHelper::get('variable_key'),
                        'class' => 'form-control font-monospace',
                    ])->hint(T::t('Unique identifier (lowercase, underscores only).'));
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'name')->textInput([
                        'maxlength' => true,
                        'placeholder' => PlaceholderHelper::get('name'),
                    ])->hint(T::t('Human-readable name shown to users.'));
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo $form->field($model, 'entity_type')->dropDownList($entityTypes, [
                        'prompt' => PlaceholderHelper::forDropdown('entity_type'),
                        'class' => 'form-select',
                    ]);
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo $form->field($model, 'data_type')->dropDownList($dataTypes, [
                        'class' => 'form-select',
                    ]);
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-4']);
                    echo $form->field($model, 'variable_group')->dropDownList($groups, [
                        'class' => 'form-select',
                    ]);
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo $form->field($model, 'description')->textarea([
                'rows' => 2,
                'placeholder' => PlaceholderHelper::get('description'),
            ]);

        FormSectionCard::end();

        // Value Settings Card
        FormSectionCard::begin(['title' => 'Value Settings']);

            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'default_value')->textarea([
                        'rows' => 2,
                        'placeholder' => PlaceholderHelper::get('default_value'),
                    ])->hint(T::t('Default value when entity has no custom value set.'));
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'placeholder')->textInput([
                        'maxlength' => true,
                        'placeholder' => PlaceholderHelper::get('placeholder'),
                    ])->hint(T::t('Placeholder shown in empty input fields.'));
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo $form->field($model, 'options')->textarea([
                'rows' => 3,
                'class' => 'form-control font-monospace',
                'placeholder' => PlaceholderHelper::get('options'),
            ])->hint(T::t('JSON array of options for select/multiselect types.'));

        FormSectionCard::end();

        // Advanced Settings Card
        FormSectionCard::begin(['title' => 'Advanced Settings']);

            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'validation_rules')->textarea([
                        'rows' => 2,
                        'class' => 'form-control font-monospace',
                        'placeholder' => PlaceholderHelper::get('validation_rules'),
                    ])->hint(T::t('Optional Yii2 validation rules as JSON array.'));
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'ui_config')->textarea([
                        'rows' => 2,
                        'class' => 'form-control font-monospace',
                        'placeholder' => PlaceholderHelper::get('ui_config'),
                    ])->hint(T::t('Optional UI configuration as JSON object.'));
                echo Html::endTag('div');
            echo Html::endTag('div');

            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'view_roles')->textarea([
                        'rows' => 1,
                        'class' => 'form-control font-monospace',
                        'placeholder' => PlaceholderHelper::get('view_roles'),
                    ])->hint(T::t('Roles that can view this variable. Empty = everyone.'));
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'col-md-6']);
                    echo $form->field($model, 'edit_roles')->textarea([
                        'rows' => 1,
                        'class' => 'form-control font-monospace',
                        'placeholder' => PlaceholderHelper::get('edit_roles'),
                    ])->hint(T::t('Roles that can edit this variable. Empty = owner/self only.'));
                echo Html::endTag('div');
            echo Html::endTag('div');

        FormSectionCard::end();

    echo Html::endTag('div');

    // Sidebar
    echo Html::beginTag('div', ['class' => 'col-lg-4']);

        // Settings Card
        FormSectionCard::begin(['title' => 'Settings']);

            echo $form->field($model, 'status')->dropDownList(Variable::getStatusOptions(), [
                'class' => 'form-select',
            ]);

            echo $form->field($model, 'sort_order')->textInput([
                'type' => 'number',
                'min' => 0,
            ])->hint(T::t('Display order within group.'));

        FormSectionCard::end();

        // Flags Card
        FormSectionCard::begin(['title' => 'Flags']);

            echo $form->field($model, 'show_in_settings')->checkbox();
            echo $form->field($model, 'show_in_admin')->checkbox();
            echo $form->field($model, 'is_required')->checkbox();
            echo $form->field($model, 'is_system')->checkbox()->hint(T::t('System variables cannot be deleted.'));
            echo $form->field($model, 'is_encrypted')->checkbox()->hint(T::t('Encrypt value in database.'));

        FormSectionCard::end();

        // Submit
        echo AdminFormSubmit::widget([
            'isNewRecord' => $model->isNewRecord,
            'entityName' => 'Variable',
            'showCancel' => true,
            'cancelUrl' => ['index'],
        ]);

    echo Html::endTag('div');

echo Html::endTag('div');

ActiveForm::end();
