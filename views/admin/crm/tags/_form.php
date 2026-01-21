<?php
use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

$form = ActiveForm::begin();

echo Html::beginTag('div', ['class' => 'row']);
    echo Html::beginTag('div', ['class' => 'col-lg-6']);
        FormSectionCard::begin(['title' => 'Tag Details']);
            echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);
            echo $form->field($model, 'color')->textInput(['type' => 'color', 'style' => 'height: 38px']);
            echo $form->field($model, 'description')->textarea(['rows' => 2, 'placeholder' => PlaceholderHelper::get('description')]);
        FormSectionCard::end();

        // Submit
        echo AdminFormSubmit::widget([
            'isNewRecord' => $model->isNewRecord,
            'entityName' => 'Tag',
            'showCancel' => true,
            'cancelUrl' => ['index'],
        ]);
    echo Html::endTag('div');
echo Html::endTag('div');

ActiveForm::end();
