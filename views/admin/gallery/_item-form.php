<?php

/**
 * Gallery Item Form
 *
 * @var yii\web\View $this
 * @var app\models\Gallery $gallery
 * @var app\models\GalleryItem $model
 * @var yii\widgets\ActiveForm $form
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\FileHelper;
use app\models\GalleryItem;
use app\widgets\admin\AdminFormSubmit;

// Determine current source type based on model data
$sourceType = 'upload'; // default for new records
if (!$model->isNewRecord) {
    if ($model->file_id) {
        $sourceType = 'upload';
    } elseif ($model->type === GalleryItem::TYPE_VIDEO) {
        $sourceType = 'video';
    } elseif (!empty($model->url)) {
        $sourceType = 'url';
    }
}

$form = ActiveForm::begin([
    'options' => ['enctype' => 'multipart/form-data'],
]);

echo Html::beginTag('div', ['class' => 'row']);

    // Main content
    echo Html::beginTag('div', ['class' => 'col-lg-8']);

        // Source Type Selection
        echo Html::beginTag('div', ['class' => 'card mb-4']);
            echo Html::tag('div', T::t('Source Type'), ['class' => 'card-header']);
            echo Html::beginTag('div', ['class' => 'card-body']);

                echo Html::beginTag('div', ['class' => 'btn-group w-100', 'role' => 'group']);
                    echo Html::button(
                        Html::tag('i', '', ['class' => 'fas fa-upload me-2']) . T::t('Upload File'),
                        [
                            'class' => 'btn ' . ($sourceType === 'upload' ? 'btn-primary' : 'btn-outline-primary'),
                            'type' => 'button',
                            'data-source-type' => 'upload',
                            'id' => 'btn-source-upload',
                        ]
                    );
                    echo Html::button(
                        Html::tag('i', '', ['class' => 'fas fa-link me-2']) . T::t('External URL'),
                        [
                            'class' => 'btn ' . ($sourceType === 'url' ? 'btn-primary' : 'btn-outline-primary'),
                            'type' => 'button',
                            'data-source-type' => 'url',
                            'id' => 'btn-source-url',
                        ]
                    );
                    echo Html::button(
                        Html::tag('i', '', ['class' => 'fas fa-video me-2']) . T::t('Video'),
                        [
                            'class' => 'btn ' . ($sourceType === 'video' ? 'btn-primary' : 'btn-outline-primary'),
                            'type' => 'button',
                            'data-source-type' => 'video',
                            'id' => 'btn-source-video',
                        ]
                    );
                echo Html::endTag('div');

                echo Html::hiddenInput('source_type', $sourceType, ['id' => 'source-type-input']);

            echo Html::endTag('div');
        echo Html::endTag('div');

        // Upload Section
        echo Html::beginTag('div', ['class' => 'card mb-4', 'id' => 'upload-section', 'style' => $sourceType !== 'upload' ? 'display:none;' : '']);
            echo Html::tag('div', T::t('Upload Image'), ['class' => 'card-header']);
            echo Html::beginTag('div', ['class' => 'card-body']);

                // Current file info (for existing records with file)
                if (!$model->isNewRecord && $model->file_id && $model->file) {
                    echo Html::beginTag('div', ['class' => 'alert alert-info mb-3']);
                        echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                        echo T::t('Current file: {filename}', ['{filename}' => Html::encode($model->file->original_name)]);
                        echo Html::tag('br');
                        echo Html::tag('small', T::t('Upload a new file to replace it, or leave empty to keep current file.'), ['class' => 'text-muted']);
                    echo Html::endTag('div');
                }

                echo Html::beginTag('div', ['class' => 'mb-3']);
                    echo Html::label(T::t('Image File'), 'upload-file', ['class' => 'form-label']);
                    echo Html::fileInput('upload_file', null, [
                        'class' => 'form-control',
                        'id' => 'upload-file',
                        'accept' => 'image/*',
                    ]);
                    echo Html::tag('small', strtr(T::t('Max size: {size}. Allowed types: {types}'), [
                        '{size}' => FileHelper::getMaxUploadSizeFormatted(),
                        '{types}' => 'jpg, jpeg, png, gif, webp',
                    ]), ['class' => 'form-text text-muted']);
                echo Html::endTag('div');

                // Image preview
                echo Html::beginTag('div', ['id' => 'upload-preview', 'class' => 'text-center', 'style' => 'display:none;']);
                    echo Html::img('', [
                        'id' => 'upload-preview-img',
                        'class' => 'img-fluid rounded',
                        'style' => 'max-height: 200px;',
                    ]);
                echo Html::endTag('div');

            echo Html::endTag('div');
        echo Html::endTag('div');

        // URL Section (used for both External URL and Video URL)
        echo Html::beginTag('div', ['class' => 'card mb-4', 'id' => 'url-section', 'style' => ($sourceType !== 'url' && $sourceType !== 'video') ? 'display:none;' : '']);
            echo Html::beginTag('div', ['class' => 'card-header', 'id' => 'url-section-header']);
                echo Html::tag('span', T::t('External Image URL'), ['id' => 'url-header-text']);
            echo Html::endTag('div');
            echo Html::beginTag('div', ['class' => 'card-body']);

                echo $form->field($model, 'url')->textInput([
                    'maxlength' => true,
                    'placeholder' => T::t('https://example.com/image.jpg'),
                    'id' => 'galleryitem-url',
                ])->hint(Html::tag('span', T::t('Enter the direct URL to an image file.'), ['id' => 'url-hint-text']))->label(Html::tag('span', T::t('URL'), ['id' => 'url-label-text']));

            echo Html::endTag('div');
        echo Html::endTag('div');

        // Video Settings Section (provider/id fields only, shown when video is selected)
        echo Html::beginTag('div', ['class' => 'card mb-4', 'id' => 'video-settings-section', 'style' => $sourceType !== 'video' ? 'display:none;' : '']);
            echo Html::tag('div', T::t('Video Settings'), ['class' => 'card-header']);
            echo Html::beginTag('div', ['class' => 'card-body']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'video_provider')->dropDownList(
                            array_merge(['' => T::t('Auto-detect')], GalleryItem::getVideoProviderLabels())
                        );
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'video_id')->textInput(['maxlength' => true])->hint(T::t('Auto-detected from URL'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

            echo Html::endTag('div');
        echo Html::endTag('div');

        // Common fields (always visible)
        echo Html::beginTag('div', ['class' => 'card mb-4']);
            echo Html::tag('div', T::t('Item Details'), ['class' => 'card-header']);
            echo Html::beginTag('div', ['class' => 'card-body']);

                echo $form->field($model, 'caption')->textInput(['maxlength' => true]);

                echo $form->field($model, 'alt_text')->textInput(['maxlength' => true])->hint(T::t('Alt text for accessibility and SEO'));

                echo $form->field($model, 'thumbnail_url')->textInput([
                    'maxlength' => true,
                    'placeholder' => T::t('Custom thumbnail URL (optional)'),
                ])->hint(T::t('Leave empty to use auto-generated thumbnail'));

            echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');

    // Sidebar
    echo Html::beginTag('div', ['class' => 'col-lg-4']);

        // Hidden type field (will be set by JavaScript based on source type)
        echo $form->field($model, 'type')->hiddenInput(['id' => 'galleryitem-type-hidden'])->label(false);

        // Status
        echo Html::beginTag('div', ['class' => 'card mb-4']);
            echo Html::tag('div', T::t('Status'), ['class' => 'card-header']);
            echo Html::beginTag('div', ['class' => 'card-body']);

                echo $form->field($model, 'status')->dropDownList(GalleryItem::getStatusLabels());

                echo $form->field($model, 'is_public')->checkbox();

                echo $form->field($model, 'sort_order')->textInput(['type' => 'number']);

            echo Html::endTag('div');
        echo Html::endTag('div');

        // Preview (for existing records)
        if (!$model->isNewRecord && $model->getThumbnailUrl()) {
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', T::t('Current Preview'), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body text-center']);
                    if ($model->isVideo()) {
                        echo Html::beginTag('div', ['class' => 'position-relative']);
                            echo Html::img($model->getThumbnailUrl(), [
                                'class' => 'img-fluid rounded',
                                'style' => 'max-height: 200px;',
                            ]);
                            echo Html::tag('div',
                                Html::tag('i', '', ['class' => 'fas fa-play fa-2x']),
                                ['class' => 'position-absolute top-50 start-50 translate-middle text-white bg-dark bg-opacity-50 rounded-circle p-3']
                            );
                        echo Html::endTag('div');
                        echo Html::tag('div',
                            Html::tag('span', $model->getVideoProviderLabel(), ['class' => 'badge bg-secondary']),
                            ['class' => 'mt-2']
                        );
                    } else {
                        echo Html::img($model->getThumbnailUrl(), [
                            'class' => 'img-fluid rounded',
                            'style' => 'max-height: 200px;',
                        ]);
                    }
                echo Html::endTag('div');
            echo Html::endTag('div');
        }

        // Submit
        echo AdminFormSubmit::widget([
            'isNewRecord' => $model->isNewRecord,
            'entityName' => T::t('Item'),
            'showCancel' => true,
            'cancelUrl' => ['view', 'id' => $gallery->id],
        ]);

    echo Html::endTag('div');

echo Html::endTag('div');

ActiveForm::end();

// JavaScript for source type switching and preview
$urlPlaceholder = T::t('https://example.com/image.jpg');
$videoPlaceholder = T::t('https://www.youtube.com/watch?v=... or https://vimeo.com/...');
$urlHint = T::t('Enter the direct URL to an image file.');
$videoHint = T::t('Paste a YouTube or Vimeo URL. Video ID and thumbnail will be auto-detected.');
$urlLabel = T::t('Image URL');
$videoLabel = T::t('Video URL');
$urlHeader = T::t('External Image URL');
$videoHeader = T::t('Video URL');

$js = <<<JS
(function() {
    var sourceTypeInput = document.getElementById('source-type-input');
    var typeHidden = document.getElementById('galleryitem-type-hidden');
    var uploadSection = document.getElementById('upload-section');
    var urlSection = document.getElementById('url-section');
    var videoSettingsSection = document.getElementById('video-settings-section');
    var btnUpload = document.getElementById('btn-source-upload');
    var btnUrl = document.getElementById('btn-source-url');
    var btnVideo = document.getElementById('btn-source-video');
    var uploadFile = document.getElementById('upload-file');
    var uploadPreview = document.getElementById('upload-preview');
    var uploadPreviewImg = document.getElementById('upload-preview-img');
    var urlInput = document.getElementById('galleryitem-url');
    var urlHeaderText = document.getElementById('url-header-text');
    var urlLabelText = document.getElementById('url-label-text');
    var urlHintText = document.getElementById('url-hint-text');

    function setSourceType(type) {
        sourceTypeInput.value = type;

        // Update button states
        btnUpload.classList.toggle('btn-primary', type === 'upload');
        btnUpload.classList.toggle('btn-outline-primary', type !== 'upload');
        btnUrl.classList.toggle('btn-primary', type === 'url');
        btnUrl.classList.toggle('btn-outline-primary', type !== 'url');
        btnVideo.classList.toggle('btn-primary', type === 'video');
        btnVideo.classList.toggle('btn-outline-primary', type !== 'video');

        // Show/hide sections
        uploadSection.style.display = type === 'upload' ? '' : 'none';
        urlSection.style.display = (type === 'url' || type === 'video') ? '' : 'none';
        videoSettingsSection.style.display = type === 'video' ? '' : 'none';

        // Update URL field labels and placeholders based on type
        if (type === 'url') {
            urlInput.placeholder = '{$urlPlaceholder}';
            urlHeaderText.textContent = '{$urlHeader}';
            urlLabelText.textContent = '{$urlLabel}';
            urlHintText.textContent = '{$urlHint}';
        } else if (type === 'video') {
            urlInput.placeholder = '{$videoPlaceholder}';
            urlHeaderText.textContent = '{$videoHeader}';
            urlLabelText.textContent = '{$videoLabel}';
            urlHintText.textContent = '{$videoHint}';
        }

        // Set type field
        if (type === 'video') {
            typeHidden.value = 'video';
        } else {
            typeHidden.value = 'image';
        }
    }

    btnUpload.addEventListener('click', function() { setSourceType('upload'); });
    btnUrl.addEventListener('click', function() { setSourceType('url'); });
    btnVideo.addEventListener('click', function() { setSourceType('video'); });

    // File upload preview
    uploadFile.addEventListener('change', function(e) {
        var file = e.target.files[0];
        if (file && file.type.startsWith('image/')) {
            var reader = new FileReader();
            reader.onload = function(e) {
                uploadPreviewImg.src = e.target.result;
                uploadPreview.style.display = '';
            };
            reader.readAsDataURL(file);
        } else {
            uploadPreview.style.display = 'none';
        }
    });

    // Clear URL field when using upload mode
    var form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function() {
            var currentType = sourceTypeInput.value;
            if (currentType === 'upload') {
                // Clear URL field when uploading a file
                if (urlInput) urlInput.value = '';
            }
        });
    }
})();
JS;

$this->registerJs($js);
