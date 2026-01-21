<?php
use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\CrmDeal;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

$form = ActiveForm::begin();

echo Html::beginTag('div', ['class' => 'row']);
    echo Html::beginTag('div', ['class' => 'col-lg-8']);
        FormSectionCard::begin(['title' => 'Deal Information']);
            echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);
            echo $form->field($model, 'contact_id')->textInput(['type' => 'number', 'placeholder' => PlaceholderHelper::get('contact_id')]);
            echo Html::beginTag('div', ['class' => 'row']);
                echo Html::tag('div', $form->field($model, 'value')->textInput(['type' => 'number', 'step' => '0.01', 'placeholder' => PlaceholderHelper::get('amount')]), ['class' => 'col-md-6']);
                echo Html::tag('div', $form->field($model, 'probability')->textInput(['type' => 'number', 'min' => 0, 'max' => 100, 'placeholder' => PlaceholderHelper::get('probability')]), ['class' => 'col-md-6']);
            echo Html::endTag('div');
            echo $form->field($model, 'expected_close_date')->textInput(['type' => 'date', 'placeholder' => PlaceholderHelper::get('date')]);
            echo $form->field($model, 'description')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('description')]);
        FormSectionCard::end();
    echo Html::endTag('div');
    echo Html::beginTag('div', ['class' => 'col-lg-4']);
        FormSectionCard::begin(['title' => 'Stage']);
            echo $form->field($model, 'stage')->dropDownList(CrmDeal::getStageOptions());
        FormSectionCard::end();
        // Submit
        echo AdminFormSubmit::widget([
            'isNewRecord' => $model->isNewRecord,
            'entityName' => 'Deal',
            'showCancel' => true,
            'cancelUrl' => ['index'],
        ]);
    echo Html::endTag('div');
echo Html::endTag('div');

ActiveForm::end();
