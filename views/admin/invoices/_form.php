<?php

/**
 * Invoice Form View
 *
 * @var yii\web\View $this
 * @var app\models\Invoice $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Invoice;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'invoice-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Customer Information']);

                echo $form->field($model, 'customer_name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);
                echo $form->field($model, 'customer_email')->textInput(['type' => 'email', 'placeholder' => PlaceholderHelper::get('email')]);
                echo $form->field($model, 'billing_address')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('address')]);

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Invoice Details']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'subtotal')->textInput(['type' => 'number', 'step' => '0.01']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'tax_amount')->textInput(['type' => 'number', 'step' => '0.01']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'notes')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('notes')]);

            FormSectionCard::end();

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'currency')->textInput(['maxlength' => 3]);
                echo $form->field($model, 'issue_date')->textInput(['type' => 'date']);
                echo $form->field($model, 'due_date')->textInput(['type' => 'date']);

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Invoice',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
