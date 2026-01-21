<?php

/**
 * Organization Form View
 *
 * @var yii\web\View $this
 * @var app\models\Organization $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Organization;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FeaturedImageCard;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\BlockEditorCard;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\SeoSettingsCard;

echo Html::beginTag('div', ['class' => 'organization-form']);

    $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data'],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Organization Details']);

                echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);

                echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])->hint(T::t('Leave empty to auto-generate from title.'));

            FormSectionCard::end();

            // Description Block Editor
            echo BlockEditorCard::widget([
                'model' => $model,
                'attribute' => 'description',
                'inputName' => 'Organization[description]',
                'title' => 'Description',
                'icon' => 'fas fa-align-left',
                'placeholder' => 'Describe your organization...',
                'autofocus' => false,
            ]);

            // SEO
            echo SeoSettingsCard::widget([
                'form' => $form,
                'model' => $model,
                'titleSourceId' => 'organization-name',
                'descriptionMaxlength' => 500,
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(Organization::getStatusLabels());

            FormSectionCard::end();

            // Subscription
            FormSectionCard::begin(['title' => 'Subscription']);

                echo $form->field($model, 'subscription_status')->dropDownList(Organization::getSubscriptionStatusLabels());

                echo $form->field($model, 'subscription_plan_id')->dropDownList(
                    \yii\helpers\ArrayHelper::map(\app\models\PricingPlan::find()->all(), 'id', 'name'),
                    ['prompt' => PlaceholderHelper::forDropdown('subscription_plan_id')]
                );

                echo $form->field($model, 'trial_ends_at')->textInput(['type' => 'datetime-local']);

                echo $form->field($model, 'subscription_ends_at')->textInput(['type' => 'datetime-local']);

            FormSectionCard::end();

            // Logo
            echo FeaturedImageCard::widget([
                'model' => $model,
                'form' => $form,
                'attribute' => 'logoFile',
                'imageUrlMethod' => 'getLogoUrl',
                'thumbUrlMethod' => 'getLogoThumbUrl',
                'hasImageMethod' => 'hasLogo',
                'removeInputName' => 'remove_logo',
                'title' => 'Logo',
                'icon' => 'fas fa-building',
            ]);

            // Attachments
            echo AttachmentsCard::widget([
                'entityType' => 'Organization',
                'entityId' => $model->isNewRecord ? null : $model->id,
            ]);

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Organization',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
