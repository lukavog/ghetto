<?php

/**
 * Pricing Plan Form View
 *
 * @var yii\web\View $this
 * @var app\models\PricingPlan $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\helpers\PricingHelper;
use app\models\PricingPlan;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'pricing-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Plan Information']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])->hint(T::t('Leave empty to auto-generate from title.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'description')->textarea(['rows' => 2, 'placeholder' => PlaceholderHelper::get('description')]);

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Pricing']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'price')->textInput(['type' => 'number', 'step' => '0.01', 'min' => '0', 'placeholder' => PlaceholderHelper::get('price')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'currency')->dropDownList(PricingHelper::getCurrencies());
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'billing_period')->dropDownList(PricingPlan::getBillingPeriodLabels());
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Features']);

                echo Html::beginTag('div', ['class' => 'mb-3']);
                    echo Html::label(T::t('Features (one per line)'), 'features_list', ['class' => 'form-label']);
                    echo Html::textarea('features_list', implode("\n", $model->getFeaturesArray()), [
                        'class' => 'form-control',
                        'rows' => 8,
                        'placeholder' => PlaceholderHelper::get('features_list'),
                    ]);
                    echo Html::tag('small', T::t('Enter each feature on a new line.'), ['class' => 'text-muted']);
                echo Html::endTag('div');

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Call to Action']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'cta_text')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('cta_text')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'cta_url')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('url')]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(PricingPlan::getStatusLabels());

                echo $form->field($model, 'is_featured')->checkbox();

                echo $form->field($model, 'is_popular')->checkbox()->hint(T::t('Shows "Most Popular" badge'));

                echo $form->field($model, 'sort_order')->textInput(['type' => 'number', 'min' => 0]);

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Plan',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
