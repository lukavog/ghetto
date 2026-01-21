<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Background asset bundle
 * CSS-only asset for background images and videos
 * (Three.js animations use CanvasAnimationsAsset instead)
 */
class BackgroundAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/canvas-animations.css',
    ];

    public $js = [
        'js/background-theme-switcher.js',
    ];

    public $depends = [
        'yii\web\YiiAsset',
    ];
}
