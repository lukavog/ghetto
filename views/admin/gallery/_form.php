<?php

/**
 * Gallery Form
 *
 * @var yii\web\View $this
 * @var app\models\Gallery $model
 * @var yii\widgets\ActiveForm $form
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Gallery;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

$form = ActiveForm::begin([
    'options' => ['enctype' => 'multipart/form-data'],
]);

echo Html::beginTag('div', ['class' => 'row']);

    // Main content
    echo Html::beginTag('div', ['class' => 'col-lg-8']);
        FormSectionCard::begin(['title' => 'Gallery Information']);

            echo $form->field($model, 'name')->textInput(['maxlength' => true, 'autofocus' => true, 'placeholder' => PlaceholderHelper::get('name')]);

            echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])->hint(T::t('Leave empty to auto-generate from title.'));

            echo $form->field($model, 'description')->textarea(['rows' => 4, 'placeholder' => PlaceholderHelper::get('description')]);

            echo $form->field($model, 'cover_image')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('url')])->hint(T::t('URL or path to cover image. Leave empty to use first item.'));

        FormSectionCard::end();
    echo Html::endTag('div');

    // Sidebar
    echo Html::beginTag('div', ['class' => 'col-lg-4']);

        // Status
        FormSectionCard::begin(['title' => 'Status']);

            echo $form->field($model, 'status')->dropDownList(Gallery::getStatusLabels());

            echo $form->field($model, 'is_public')->checkbox();

            echo $form->field($model, 'sort_order')->textInput(['type' => 'number']);

        FormSectionCard::end();

        // Submit
        echo AdminFormSubmit::widget([
            'isNewRecord' => $model->isNewRecord,
            'entityName' => T::t('Gallery'),
            'showCancel' => true,
            'cancelUrl' => $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id],
        ]);

    echo Html::endTag('div');

echo Html::endTag('div');

ActiveForm::end();
