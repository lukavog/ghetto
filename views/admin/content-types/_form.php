<?php

/**
 * Content Type Form
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\ContentType;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

$isNewRecord = $model->isNewRecord;

echo Html::beginTag('div', ['class' => 'admin-content-type-form']);

    $form = ActiveForm::begin([
        'id' => 'content-type-form',
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Basic Info']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'name')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('name'),
                        ])->hint(T::t('Internal name, lowercase, no spaces.'));
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'label')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('label'),
                        ])->hint(T::t('Display name shown to users.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'slug')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('slug'),
                        ])->hint(T::t('Leave empty to auto-generate from title.'));
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'icon')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('icon'),
                        ])->hint(T::t('Font Awesome icon class.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'description')->textarea([
                    'rows' => 3,
                    'placeholder' => PlaceholderHelper::get('description'),
                ]);

            FormSectionCard::end();

            // JSON configuration
            FormSectionCard::begin(['title' => 'Block Configuration']);

                echo $form->field($model, 'default_blocks')->textarea([
                    'rows' => 5,
                    'placeholder' => PlaceholderHelper::get('default_blocks'),
                ])->hint(T::t('JSON array of default blocks for new content.'));

                echo $form->field($model, 'allowed_blocks')->textarea([
                    'rows' => 8,
                    'placeholder' => PlaceholderHelper::get('allowed_blocks'),
                ])->hint(T::t('JSON object defining allowed block types and limits.'));

                echo $form->field($model, 'settings')->textarea([
                    'rows' => 3,
                    'placeholder' => PlaceholderHelper::get('settings'),
                ])->hint(T::t('JSON object for type-specific settings (comments, featured, etc.).'));

            FormSectionCard::end();

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(ContentType::getStatusOptions());

                echo $form->field($model, 'sort_order')->textInput([
                    'type' => 'number',
                    'min' => 0,
                ]);

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $isNewRecord,
                'entityName' => 'Content Type',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
