<?php

/**
 * Upload File
 *
 * @var yii\web\View $this
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\helpers\FileHelper;
use app\models\File;

$this->title = T::t('Upload File');

echo Html::beginTag('div', ['class' => 'admin-files-upload']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Files'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-upload me-2']) . T::t('Upload File'), ['class' => 'mb-0']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    echo Html::beginForm(['upload'], 'post', ['enctype' => 'multipart/form-data']);

                        // File type
                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::tag('label', T::t('File Type'), ['class' => 'form-label', 'for' => 'type']);
                            echo Html::dropDownList('type', File::TYPE_DOCUMENT, File::getTypeOptions(), [
                                'class' => 'form-select',
                                'id' => 'type',
                            ]);
                        echo Html::endTag('div');

                        // File input
                        echo Html::beginTag('div', ['class' => 'mb-3']);
                            echo Html::tag('label', T::t('Select File'), ['class' => 'form-label', 'for' => 'file']);
                            echo Html::fileInput('file', null, [
                                'class' => 'form-control',
                                'id' => 'file',
                                'required' => true,
                            ]);
                            echo Html::tag('small', strtr(T::t('Max size: {size}. Allowed types: {types}'), [
                                '{size}' => FileHelper::getMaxUploadSizeFormatted(),
                                '{types}' => implode(', ', FileHelper::getAllowedExtensions()),
                            ]), ['class' => 'form-text text-muted']);
                        echo Html::endTag('div');

                        // Submit
                        echo Html::submitButton(
                            Html::tag('i', '', ['class' => 'fas fa-upload me-2']) . T::t('Upload'),
                            ['class' => 'btn btn-primary']
                        );

                    echo Html::endForm();

                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
