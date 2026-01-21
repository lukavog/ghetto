<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Header asset bundle
 */
class HeaderAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/header.css',
        'css/megamenu.css',
        'css/mobile-menu.css',
        'css/mobile-menu-button.css',
    ];
    public $js = [
        'js/header.js',
        'js/megamenu.js',
        'js/mobile-menu.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
        'app\assets\DesignSystemAsset',
    ];
}
