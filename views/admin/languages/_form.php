<?php

/**
 * Language Form (Partial)
 *
 * @var yii\web\View $this
 * @var app\models\Language $model
 * @var yii\bootstrap5\ActiveForm $form
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\widgets\admin\AdminFormSubmit;

$isNewRecord = $model->isNewRecord;

$form = ActiveForm::begin([
    'id' => 'language-form',
    'options' => ['class' => 'row g-3'],
]);

    // Language Code
    echo Html::beginTag('div', ['class' => 'col-md-4']);
        echo $form->field($model, 'lang_code')->textInput([
            'maxlength' => 10,
            'placeholder' => PlaceholderHelper::get('lang_code'),
            'pattern' => '[a-z]{2,3}(-[A-Z]{2})?',
        ])->hint(T::t('ISO language code (e.g., en, de, sl, en-US)'));
    echo Html::endTag('div');

    // Language Name
    echo Html::beginTag('div', ['class' => 'col-md-4']);
        echo $form->field($model, 'name')->textInput([
            'maxlength' => 100,
            'placeholder' => PlaceholderHelper::get('name'),
        ]);
    echo Html::endTag('div');

    // Sort Order
    echo Html::beginTag('div', ['class' => 'col-md-4']);
        echo $form->field($model, 'sort_order')->textInput([
            'type' => 'number',
            'min' => 0,
            'placeholder' => PlaceholderHelper::get('sort_order'),
        ])->hint(T::t('Lower numbers appear first'));
    echo Html::endTag('div');

    // Enabled checkbox
    echo Html::beginTag('div', ['class' => 'col-md-6']);
        echo $form->field($model, 'enabled')->checkbox([
            'label' => T::t('Enabled'),
        ])->hint(T::t('Disabled languages are not shown in the language switcher.'));
    echo Html::endTag('div');

    // Is Default checkbox (only for existing languages)
    if (!$isNewRecord) {
        echo Html::beginTag('div', ['class' => 'col-md-6']);
            echo $form->field($model, 'is_default')->checkbox([
                'label' => T::t('Default Language'),
                'disabled' => $model->is_default,
            ])->hint($model->is_default ? T::t('This is currently the default language.') : T::t('Set as the default language for new visitors.'));
        echo Html::endTag('div');
    }

    echo Html::beginTag('div', ['class' => 'col-12 mt-4']);
        echo AdminFormSubmit::widget([
            'isNewRecord' => $model->isNewRecord,
            'entityName' => 'Language',
            'showCancel' => true,
            'cancelUrl' => ['index'],
        ]);
    echo Html::endTag('div');

ActiveForm::end();
