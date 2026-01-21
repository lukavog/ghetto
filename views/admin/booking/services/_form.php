<?php

/**
 * Booking Service Form View
 *
 * @var yii\web\View $this
 * @var app\models\BookingService $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\BookingService;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\SeoSettingsCard;

echo Html::beginTag('div', ['class' => 'booking-service-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Service Details']);

                echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);
                echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])->hint(T::t('Leave empty to auto-generate from title.'));
                echo $form->field($model, 'description')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('description')]);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'duration')->textInput(['type' => 'number', 'min' => 1]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'price')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'max_participants')->textInput(['type' => 'number', 'min' => 1]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

            // SEO Settings
            echo SeoSettingsCard::widget([
                'form' => $form,
                'model' => $model,
                'titleSourceId' => 'bookingservice-name',
                'descriptionMaxlength' => 500,
            ]);

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(BookingService::getStatusOptions());
                echo $form->field($model, 'buffer_before')->textInput(['type' => 'number', 'min' => 0]);
                echo $form->field($model, 'buffer_after')->textInput(['type' => 'number', 'min' => 0]);
                echo $form->field($model, 'sort_order')->textInput(['type' => 'number', 'min' => 0]);

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Service',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
