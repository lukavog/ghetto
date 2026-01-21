<?php

/**
 * Translation Form (Partial)
 *
 * @var yii\web\View $this
 * @var app\models\Translation $model
 * @var array $languages
 * @var array $entities Pre-loaded entities for current target type (optional)
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Translation;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

$isNewRecord = $model->isNewRecord;

// Determine if target_id field should be visible
$showTargetId = !empty($model->target) && $model->target !== Translation::TARGET_UI;

// Pre-load entities if target is set and not UI
$entities = $entities ?? [];

echo Html::beginTag('div', ['class' => 'admin-translation-form']);

    $form = ActiveForm::begin([
        'id' => 'translation-form',
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main form area
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Translation details card
            FormSectionCard::begin(['title' => 'Translation Details']);

                // Languages row
                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'original_lang_code')->dropDownList($languages, [
                            'prompt' => PlaceholderHelper::forDropdown('language'),
                        ]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'target_lang_code')->dropDownList($languages, [
                            'prompt' => PlaceholderHelper::forDropdown('language'),
                        ]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                // Original Value
                echo $form->field($model, 'original_value')->textarea([
                    'rows' => 4,
                    'placeholder' => PlaceholderHelper::get('original_value'),
                ]);

                // Translated Value
                echo $form->field($model, 'translated_value')->textarea([
                    'rows' => 4,
                    'placeholder' => PlaceholderHelper::get('translated_value'),
                    'id' => 'translation-translated_value',
                ]);

            FormSectionCard::end();

            // Settings card
            FormSectionCard::begin(['title' => 'Settings']);

                echo Html::beginTag('div', ['class' => 'row']);
                    // Method
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'method')->dropDownList([
                            Translation::METHOD_MANUAL => T::t('Manual'),
                            Translation::METHOD_GOOGLE => T::t('Google'),
                            Translation::METHOD_OPENAI => T::t('OpenAI'),
                            Translation::METHOD_ANTHROPIC => T::t('Anthropic'),
                            Translation::METHOD_DEEPL => T::t('DeepL'),
                        ], ['id' => 'translation-method']);
                    echo Html::endTag('div');

                    // Target Type
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'target')->dropDownList([
                            Translation::TARGET_UI => T::t('UI'),
                            Translation::TARGET_CONTENT => T::t('Content'),
                            Translation::TARGET_EVENT => T::t('Event'),
                            Translation::TARGET_ORGANIZATION => T::t('Organization'),
                        ], ['id' => 'translation-target']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                // Target ID (dynamic dropdown, shown when target != ui)
                echo Html::beginTag('div', [
                    'id' => 'target-id-container',
                    'class' => 'row',
                    'style' => $showTargetId ? '' : 'display: none;',
                ]);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'target_id')->dropDownList($entities, [
                            'prompt' => PlaceholderHelper::forDropdown('target_id'),
                            'id' => 'translation-target_id',
                        ])->label(T::t('Target Entity'));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'column')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('column'),
                        ])->hint(T::t('Optional: Specific field being translated'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Translation',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');

// JavaScript for dynamic entity loading
$getEntitiesUrl = Url::to(['get-entities']);
$selectEntityText = T::t('Select entity...');
$loadingText = T::t('Loading...');
$csrfToken = \Yii::$app->request->csrfToken;

$js = <<<JS
(function() {
    var targetSelect = $('#translation-target');
    var targetIdContainer = $('#target-id-container');
    var targetIdSelect = $('#translation-target_id');

    // Toggle target_id visibility and load entities
    targetSelect.on('change', function() {
        var targetType = $(this).val();

        if (targetType === 'ui' || !targetType) {
            targetIdContainer.hide();
            targetIdSelect.val('');
            return;
        }

        // Show container and load entities
        targetIdContainer.show();
        targetIdSelect.html('<option value="">{$loadingText}</option>');

        $.ajax({
            url: '{$getEntitiesUrl}',
            type: 'GET',
            data: { type: targetType },
            success: function(response) {
                if (response.success) {
                    var options = '<option value="">{$selectEntityText}</option>';
                    $.each(response.entities, function(id, name) {
                        options += '<option value="' + id + '">' + name + '</option>';
                    });
                    targetIdSelect.html(options);
                }
            },
            error: function() {
                targetIdSelect.html('<option value="">{$selectEntityText}</option>');
            }
        });
    });
})();
JS;
$this->registerJs($js);
