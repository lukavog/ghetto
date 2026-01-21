<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Admin panel asset bundle.
 *
 * Registers admin-specific CSS and JavaScript files.
 * Depends on AppAsset to inherit Bootstrap 5, design system, and base styles.
 */
class AdminAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/admin.css',
        'css/admin-search.css',
    ];
    public $js = [
        'js/admin.js',
        'js/admin-search.js',
        'js/admin-actions.js',
    ];
    public $depends = [
        'app\assets\AppAsset',
        'yii\bootstrap5\BootstrapPluginAsset',
    ];
}
