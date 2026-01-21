<?php

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Community;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FeaturedImageCard;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\BlockEditorCard;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\SeoSettingsCard;

$form = ActiveForm::begin([
    'options' => ['enctype' => 'multipart/form-data'],
]);

echo Html::beginTag('div', ['class' => 'row']);
    echo Html::beginTag('div', ['class' => 'col-lg-8']);
        FormSectionCard::begin(['title' => 'Community Details']);
            echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);
            echo $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')])->hint(T::t('Leave empty to auto-generate from title.'));
        FormSectionCard::end();

        // Description Block Editor
        echo BlockEditorCard::widget([
            'model' => $model,
            'attribute' => 'description',
            'inputName' => 'Community[description]',
            'title' => 'Description',
            'icon' => 'fas fa-align-left',
            'placeholder' => 'Describe your community...',
            'autofocus' => false,
        ]);

        // SEO
        echo SeoSettingsCard::widget([
            'form' => $form,
            'model' => $model,
            'titleSourceId' => 'community-name',
            'descriptionMaxlength' => 500,
        ]);

    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'col-lg-4']);
        FormSectionCard::begin(['title' => 'Settings']);
            echo $form->field($model, 'status')->dropDownList(Community::getStatusOptions());
            echo $form->field($model, 'type')->dropDownList(Community::getTypeOptions());
            echo $form->field($model, 'organization_id')->dropDownList($organizations, ['class' => 'form-select']);
        FormSectionCard::end();

        // Cover Image
        echo FeaturedImageCard::widget([
            'model' => $model,
            'form' => $form,
            'attribute' => 'featuredImageFile',
            'title' => 'Cover Image',
            'icon' => 'fas fa-image',
        ]);

        // Attachments
        echo AttachmentsCard::widget([
            'entityType' => 'Community',
            'entityId' => $model->isNewRecord ? null : $model->id,
        ]);

        // Submit
        echo AdminFormSubmit::widget([
            'isNewRecord' => $model->isNewRecord,
            'entityName' => 'Community',
            'showCancel' => true,
            'cancelUrl' => ['index'],
        ]);
    echo Html::endTag('div');
echo Html::endTag('div');

ActiveForm::end();
