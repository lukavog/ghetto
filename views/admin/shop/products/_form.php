<?php

/**
 * Product Form View
 *
 * @var yii\web\View $this
 * @var app\models\Product $model
 * @var array $categories
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Product;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FeaturedImageCard;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\BlockEditorCard;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\SeoSettingsCard;

echo Html::beginTag('div', ['class' => 'product-form']);

    $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data'],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Product Information']);

                echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);

                echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])->hint(T::t('Leave empty to auto-generate from title.'));

                echo $form->field($model, 'short_description')->textarea(['rows' => 2, 'placeholder' => PlaceholderHelper::get('short_description')]);

            FormSectionCard::end();

            // Description Block Editor
            echo BlockEditorCard::widget([
                'model' => $model,
                'attribute' => 'description',
                'inputName' => 'Product[description]',
                'title' => 'Description',
                'icon' => 'fas fa-align-left',
                'placeholder' => 'Write your product description...',
                'autofocus' => false,
            ]);

            FormSectionCard::begin(['title' => 'Pricing']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'price')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'compare_price')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'cost_price')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Inventory']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'sku')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('sku')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'quantity')->textInput(['type' => 'number', 'min' => 0]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'low_stock_threshold')->textInput(['type' => 'number', 'min' => 0]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'track_inventory')->checkbox();
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'allow_backorder')->checkbox();
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

            // SEO Settings
            echo SeoSettingsCard::widget([
                'form' => $form,
                'model' => $model,
                'titleSourceId' => 'product-name',
                'descriptionMaxlength' => 500,
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(Product::getStatusOptions());

                echo $form->field($model, 'type')->dropDownList(Product::getTypeOptions());

                echo $form->field($model, 'category_id')->dropDownList(
                    $categories,
                    ['prompt' => PlaceholderHelper::forDropdown('category_id')]
                );

                echo $form->field($model, 'is_featured')->checkbox();

                echo $form->field($model, 'tax_included')->checkbox();

            FormSectionCard::end();

            FormSectionCard::begin(['title' => 'Shipping']);

                echo $form->field($model, 'weight')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0])->hint(T::t('Weight in grams (g)'));

                echo Html::tag('label', T::t('Dimensions (mm)'), ['class' => 'form-label']);
                echo Html::beginTag('div', ['class' => 'row g-2 mb-3']);
                    echo Html::beginTag('div', ['class' => 'col-4']);
                        echo $form->field($model, 'length', ['template' => '{input}{error}'])->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0, 'placeholder' => T::t('Length')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-4']);
                        echo $form->field($model, 'width', ['template' => '{input}{error}'])->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0, 'placeholder' => T::t('Width')]);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-4']);
                        echo $form->field($model, 'height', ['template' => '{input}{error}'])->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0, 'placeholder' => T::t('Height')]);
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

            // Featured Image
            echo FeaturedImageCard::widget([
                'model' => $model,
                'form' => $form,
                'attribute' => 'featuredImageFile',
                'title' => 'Featured Image',
                'icon' => 'fas fa-image',
            ]);

            // Gallery Images & Attachments
            echo AttachmentsCard::widget([
                'entityType' => 'Product',
                'entityId' => $model->isNewRecord ? null : $model->id,
                'title' => T::t('Gallery & Attachments'),
            ]);

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Product',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
