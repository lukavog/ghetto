<?php

/**
 * Content Tag Form
 *
 * @var yii\web\View $this
 * @var app\models\ContentTag $model
 * @var yii\bootstrap5\ActiveForm $form
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\SeoSettingsCard;

echo Html::beginTag('div', ['class' => 'content-tag-form']);

    $form = ActiveForm::begin();

    FormSectionCard::begin(['title' => 'Tag Details']);

        echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);

        echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])
            ->hint(T::t('Leave empty to auto-generate from title.'));

        echo $form->field($model, 'description')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('description')]);

    FormSectionCard::end();

    // SEO Settings
    echo SeoSettingsCard::widget([
        'form' => $form,
        'model' => $model,
        'titleSourceId' => 'contenttag-name',
        'descriptionMaxlength' => 500,
    ]);

    // Submit
    echo AdminFormSubmit::widget([
        'isNewRecord' => $model->isNewRecord,
        'entityName' => 'Tag',
        'showCancel' => true,
        'cancelUrl' => ['index'],
    ]);

    ActiveForm::end();

echo Html::endTag('div');
