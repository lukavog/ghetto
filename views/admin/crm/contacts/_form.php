<?php

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\CrmContact;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'crm-contact-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);
        echo Html::beginTag('div', ['class' => 'col-lg-8']);
            FormSectionCard::begin(['title' => 'Contact Information']);
                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::tag('div', $form->field($model, 'first_name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('first_name')]), ['class' => 'col-md-6']);
                    echo Html::tag('div', $form->field($model, 'last_name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('last_name')]), ['class' => 'col-md-6']);
                echo Html::endTag('div');
                echo $form->field($model, 'email')->textInput(['type' => 'email', 'maxlength' => true, 'placeholder' => PlaceholderHelper::get('email')]);
                echo $form->field($model, 'phone')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('phone')]);
                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::tag('div', $form->field($model, 'company')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('company')]), ['class' => 'col-md-6']);
                    echo Html::tag('div', $form->field($model, 'job_title')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('job_title')]), ['class' => 'col-md-6']);
                echo Html::endTag('div');
                echo $form->field($model, 'notes')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('notes')]);
            FormSectionCard::end();
        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);
            FormSectionCard::begin(['title' => 'Settings']);
                echo $form->field($model, 'type')->dropDownList(CrmContact::getTypeOptions());
                echo $form->field($model, 'score')->textInput(['type' => 'number', 'min' => 0]);
            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Contact',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);
        echo Html::endTag('div');
    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
