<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Content Editor Asset Bundle
 *
 * Loads Editor.js and required plugins for block-based content editing.
 * All libraries are stored locally for optimization and offline support.
 */
class ContentEditorAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/content-editor.css',
    ];

    /**
     * JavaScript files - Editor.js core and plugins loaded locally
     * Order matters: core must load first, then plugins, then our wrapper
     */
    public $js = [
        // Editor.js core
        'js/editorjs/editorjs.min.js',

        // Block tools (original)
        'js/editorjs/header.min.js',
        'js/editorjs/paragraph.min.js',
        'js/editorjs/list.min.js',
        'js/editorjs/quote.min.js',
        'js/editorjs/image.min.js',
        'js/editorjs/delimiter.min.js',
        'js/editorjs/warning.min.js',

        // Block tools (new)
        'js/editorjs/table.min.js',
        'js/editorjs/code.min.js',
        'js/editorjs/embed.min.js',
        'js/editorjs/checklist.min.js',
        'js/editorjs/link.min.js',
        'js/editorjs/raw.min.js',
        'js/editorjs/nested-list.min.js',
        'js/editorjs/attaches.min.js',

        // Inline tools
        'js/editorjs/marker.min.js',
        'js/editorjs/inline-code.min.js',
        'js/editorjs/underline.min.js',

        // Our custom wrapper
        'js/content-editor.js',
    ];

    public $jsOptions = [
        'position' => \yii\web\View::POS_HEAD,
    ];

    public $depends = [
        'yii\web\JqueryAsset',
        'yii\bootstrap5\BootstrapAsset',
    ];
}
