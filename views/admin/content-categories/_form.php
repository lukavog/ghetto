<?php

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\ContentCategory;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\SeoSettingsCard;

$isNewRecord = $model->isNewRecord;

echo Html::beginTag('div', ['class' => 'admin-content-category-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Category Details']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'name')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('name'),
                        ]);
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'slug')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('slug'),
                        ])->hint(T::t('Leave empty to auto-generate from name.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'content_type_id')->dropDownList($contentTypes, [
                            'prompt' => PlaceholderHelper::forDropdown('content_type_id'),
                        ]);
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'parent_id')->dropDownList($parents, [
                            'prompt' => PlaceholderHelper::forDropdown('parent_id'),
                        ]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'description')->textarea([
                    'rows' => 3,
                    'placeholder' => PlaceholderHelper::get('description'),
                ]);

            FormSectionCard::end();

            // SEO Settings
            echo SeoSettingsCard::widget([
                'form' => $form,
                'model' => $model,
                'titleSourceId' => 'contentcategory-name',
                'descriptionMaxlength' => 500,
            ]);

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(ContentCategory::getStatusOptions());

                echo $form->field($model, 'sort_order')->textInput([
                    'type' => 'number',
                    'min' => 0,
                ]);

            FormSectionCard::end();

            echo AdminFormSubmit::widget([
                'isNewRecord' => $isNewRecord,
                'entityName' => 'Category',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
