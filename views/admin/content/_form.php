<?php

/**
 * Content Form
 *
 * @var yii\web\View $this
 * @var app\models\Content $model
 * @var array $contentTypes
 * @var array $categories
 * @var array $tags
 * @var app\models\ContentType|null $contentType
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;
use yii\helpers\Json;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Content;
use app\assets\ContentEditorAsset;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\SeoSettingsCard;

ContentEditorAsset::register($this);

// Build initial allowed blocks config from content type or global config
$globalBlocks = Yii::$app->params['blockEditor']['allowedBlocks'] ?? [];
$initialAllowedBlocks = $globalBlocks;

if (isset($contentType) && $contentType) {
    $typeBlocks = $contentType->getAllowedBlocksArray();
    if (!empty($typeBlocks)) {
        // Normalize format: convert {"heading": {"enabled": true}} to {"heading": true}
        $normalizedBlocks = [];
        foreach ($typeBlocks as $block => $config) {
            if (is_array($config)) {
                $normalizedBlocks[$block] = $config['enabled'] ?? false;
            } else {
                $normalizedBlocks[$block] = (bool)$config;
            }
        }
        $initialAllowedBlocks = $normalizedBlocks;
    }
}

$isNewRecord = $model->isNewRecord;

// Prepare blocks data for the editor
$blocksData = '';
if (!empty($model->blocks)) {
    if (is_string($model->blocks)) {
        $blocksData = $model->blocks;
    } else {
        $blocksData = Json::encode($model->blocks);
    }
}

echo Html::beginTag('div', ['class' => 'admin-content-form']);

    $form = ActiveForm::begin([
        'id' => 'content-form',
        'options' => ['enctype' => 'multipart/form-data'],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content area
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            FormSectionCard::begin(['title' => 'Content']);

                echo $form->field($model, 'title')->textInput([
                    'maxlength' => true,
                    'placeholder' => PlaceholderHelper::get('title'),
                    'autofocus' => true,
                ]);

                echo $form->field($model, 'slug')->textInput([
                    'maxlength' => true,
                    'placeholder' => PlaceholderHelper::get('slug'),
                ])->hint(T::t('Leave empty to auto-generate from title.'));

                echo $form->field($model, 'excerpt')->textarea([
                    'rows' => 3,
                    'placeholder' => PlaceholderHelper::get('excerpt'),
                ]);

                // Block editor
                echo Html::beginTag('div', ['class' => 'mb-3']);
                    echo Html::tag('label', T::t('Content'), ['class' => 'form-label']);
                    echo Html::beginTag('div', ['class' => 'content-editor-wrapper']);
                        echo Html::beginTag('div', [
                            'id' => 'editorjs',
                            'class' => 'content-editor-container',
                        ]);
                        echo Html::endTag('div');
                        // Hidden input to store blocks data
                        echo Html::hiddenInput('Content[blocks]', $blocksData, [
                            'id' => 'content-blocks-data',
                        ]);
                    echo Html::endTag('div');
                    echo Html::tag('div', T::t('Click the + button to add blocks. Drag to reorder.'), [
                        'class' => 'form-text text-muted',
                    ]);
                echo Html::endTag('div');

            FormSectionCard::end();

            // SEO
            echo SeoSettingsCard::widget([
                'form' => $form,
                'model' => $model,
                'titleSourceId' => 'content-title',
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Publish settings
            FormSectionCard::begin(['title' => 'Publish']);

                echo $form->field($model, 'status')->dropDownList(Content::getStatusOptions());

                echo $form->field($model, 'content_type_id')->dropDownList($contentTypes, [
                    'prompt' => PlaceholderHelper::forDropdown('content_type_id'),
                    'id' => 'content-type-select',
                ]);

                echo Html::beginTag('div', ['id' => 'category-container']);
                    echo $form->field($model, 'category_id')->dropDownList($categories, [
                        'prompt' => PlaceholderHelper::forDropdown('category_id'),
                        'id' => 'category-select',
                    ]);
                echo Html::endTag('div');

                echo $form->field($model, 'is_featured')->checkbox();

                echo $form->field($model, 'allow_comments')->checkbox();

            FormSectionCard::end();

            // Featured image
            FormSectionCard::begin(['title' => 'Featured Image']);

                if (!empty($model->featured_image)) {
                    echo Html::beginTag('div', ['class' => 'current-featured-image mb-3']);
                        echo Html::img($model->getFeaturedImageThumbUrl(), [
                            'class' => 'img-fluid rounded',
                            'style' => 'max-height: 200px',
                        ]);
                        echo Html::beginTag('div', ['class' => 'mt-2']);
                            echo Html::button(
                                Html::tag('i', '', ['class' => 'fas fa-trash me-1']) . T::t('Remove'),
                                [
                                    'class' => 'btn btn-sm btn-outline-danger',
                                    'type' => 'button',
                                    'id' => 'remove-featured-image-btn',
                                ]
                            );
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                    echo Html::hiddenInput('remove_featured_image', '0', ['id' => 'remove-featured-image']);
                }

                echo $form->field($model, 'featuredImageFile')->fileInput([
                    'accept' => 'image/*',
                    'class' => 'form-control',
                ])->hint(T::t('Upload JPG, PNG, GIF or WebP. Max 5MB.'));

            FormSectionCard::end();

            // Tags
            FormSectionCard::begin(['title' => 'Tags']);

                echo $form->field($model, 'tagIds')->checkboxList($tags, [
                    'class' => 'tag-checkboxes',
                ])->label(false);

                if (empty($tags)) {
                    echo Html::tag('p', T::t('No tags available.'), ['class' => 'text-muted mb-0']);
                }

            FormSectionCard::end();

            // Attachments
            echo AttachmentsCard::widget([
                'entityType' => 'Content',
                'entityId' => $model->isNewRecord ? null : $model->id,
            ]);

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Content',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');

// JavaScript for dynamic category loading and editor initialization
$getCategoriesUrl = Url::to(['get-categories']);
$getBlockConfigUrl = Url::to(['get-block-config']);
$imageUploadUrl = Url::to(['upload-image']);
$selectCategoryText = T::t('Select category...');
$initialAllowedBlocksJson = Json::encode($initialAllowedBlocks);
$js = <<<JS
// Store current editor config for reinitializing
var currentAllowedBlocks = {$initialAllowedBlocksJson};

// Initialize Content Editor (runs inside jQuery ready, DOM already loaded)
console.log('[Form] Initializing editor with blocks:', currentAllowedBlocks);

function initializeEditor(allowedBlocks) {
    if (typeof ContentEditor !== 'undefined' && typeof EditorJS !== 'undefined') {
        console.log('[Form] Initializing editor with blocks:', allowedBlocks);
        ContentEditor.init({
            holder: 'editorjs',
            hiddenInput: 'content-blocks-data',
            placeholder: 'Start writing your content...',
            imageUploadUrl: '{$imageUploadUrl}',
            allowedBlocks: allowedBlocks
        });
    } else {
        console.error('[Form] ContentEditor or EditorJS not available!');
    }
}

// Initial editor setup
initializeEditor(currentAllowedBlocks);

// Remove featured image handler
$('#remove-featured-image-btn').on('click', function() {
    if (confirm('Are you sure you want to remove the featured image?')) {
        $('#remove-featured-image').val('1');
        $('.current-featured-image').fadeOut();
    }
});

// Dynamic category loading and block config update
$('#content-type-select').on('change', function() {
    var typeId = $(this).val();

    if (!typeId) {
        $('#category-select').html('<option value="">{$selectCategoryText}</option>');
        return;
    }

    // Fetch categories
    $.ajax({
        url: '{$getCategoriesUrl}',
        type: 'GET',
        data: { typeId: typeId },
        success: function(response) {
            if (response.success) {
                var options = '<option value="">{$selectCategoryText}</option>';
                $.each(response.categories, function(id, name) {
                    options += '<option value="' + id + '">' + name + '</option>';
                });
                $('#category-select').html(options);
            }
        }
    });

    // Fetch block config for the new content type
    $.ajax({
        url: '{$getBlockConfigUrl}',
        type: 'GET',
        data: { typeId: typeId },
        success: function(response) {
            if (response.success && response.allowedBlocks) {
                console.log('[Form] Content type changed, new allowed blocks:', response.allowedBlocks);
                currentAllowedBlocks = response.allowedBlocks;

                // Destroy existing editor and reinitialize with new config
                if (typeof ContentEditor !== 'undefined' && ContentEditor.editor) {
                    // Save current content first
                    ContentEditor.editor.save().then(function(outputData) {
                        // Store current content
                        var currentContent = JSON.stringify(outputData);
                        $('#content-blocks-data').val(currentContent);

                        // Destroy editor using proper method (clears internal reference)
                        ContentEditor.destroy('editorjs');

                        // Clear the editor holder DOM
                        $('#editorjs').empty();

                        // Reinitialize with new config (content restored from hidden input)
                        setTimeout(function() {
                            initializeEditor(currentAllowedBlocks);
                        }, 100);
                    }).catch(function(error) {
                        console.error('[Form] Error saving editor content:', error);
                        // Still try to reinitialize
                        ContentEditor.destroy('editorjs');
                        $('#editorjs').empty();
                        setTimeout(function() {
                            initializeEditor(currentAllowedBlocks);
                        }, 100);
                    });
                }
            }
        }
    });
});

// Note: Form submission and editor save is handled by content-editor.js setupFormHandler()
JS;
$this->registerJs($js);
