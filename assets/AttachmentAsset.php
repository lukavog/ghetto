<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Attachment widget asset bundle.
 *
 * Includes Dropzone.js for drag-drop uploads and SortableJS for reordering.
 */
class AttachmentAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/dropzone.min.css',
        'css/attachments.css',
    ];
    public $js = [
        'js/vendor/dropzone.min.js',
        'js/vendor/Sortable.min.js',
        'js/attachments.js',
    ];
    public $depends = [
        'yii\web\JqueryAsset',
        'yii\bootstrap5\BootstrapAsset',
    ];
}
