<?php

/**
 * Coupon Form View
 *
 * @var yii\web\View $this
 * @var app\models\ShopCoupon $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\ShopCoupon;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'coupon-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Coupon Details']);

                echo $form->field($model, 'code')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('code')]);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'type')->dropDownList(ShopCoupon::getTypeOptions());
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'value')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'description')->textarea(['rows' => 2]);

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Restrictions']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'minimum_order')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'maximum_discount')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'usage_limit')->textInput(['type' => 'number', 'min' => 0, 'placeholder' => PlaceholderHelper::get('usage_limit')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'usage_limit_per_user')->textInput(['type' => 'number', 'min' => 0, 'placeholder' => PlaceholderHelper::get('usage_limit_per_user')]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(ShopCoupon::getStatusOptions());

                echo $form->field($model, 'starts_at')->textInput(['type' => 'datetime-local']);

                echo $form->field($model, 'expires_at')->textInput(['type' => 'datetime-local']);

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Coupon',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
