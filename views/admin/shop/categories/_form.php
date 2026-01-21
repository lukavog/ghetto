<?php

/**
 * Category Form View
 *
 * @var yii\web\View $this
 * @var app\models\ProductCategory $model
 * @var array $parentCategories
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'category-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);

        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Category Details']);

                echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);

                echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])->hint(T::t('Leave empty to auto-generate from title.'));

                echo $form->field($model, 'parent_id')->dropDownList($parentCategories, ['prompt' => PlaceholderHelper::forDropdown('parent_id')]);

                echo $form->field($model, 'description')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('description')]);

                echo $form->field($model, 'sort_order')->textInput(['type' => 'number', 'min' => 0, 'placeholder' => PlaceholderHelper::get('sort_order')]);

            FormSectionCard::end();

        echo Html::endTag('div');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Category',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
