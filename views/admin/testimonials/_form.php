<?php

/**
 * Testimonial Form View
 *
 * @var yii\web\View $this
 * @var app\models\Testimonial $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Testimonial;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'testimonial-form']);

    $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data'],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Author Information']);

                echo $form->field($model, 'author_name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('author_name')]);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'author_title')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('author_title')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'author_company')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('author_company')]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Testimonial Content']);

                echo $form->field($model, 'content')->textarea(['rows' => 5, 'placeholder' => PlaceholderHelper::get('content')]);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'rating')->dropDownList([
                            '' => T::t('No rating'),
                            5 => '5 - ' . T::t('Excellent'),
                            4 => '4 - ' . T::t('Very Good'),
                            3 => '3 - ' . T::t('Good'),
                            2 => '2 - ' . T::t('Fair'),
                            1 => '1 - ' . T::t('Poor'),
                        ]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'source')->dropDownList(Testimonial::getSourceLabels());
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'source_url')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('url')]);

            FormSectionCard::end();

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(Testimonial::getStatusLabels());

                echo $form->field($model, 'is_featured')->checkbox();

                echo $form->field($model, 'sort_order')->textInput(['type' => 'number', 'min' => 0]);

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Testimonial',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
