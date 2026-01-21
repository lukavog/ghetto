<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Canvas animations asset bundle
 * Infrastructure for Three.js background animations
 */
class CanvasAnimationsAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/canvas-animations.css',
    ];

    public $js = [
        'js/three.min.js',
        'js/canvas-animations.js',
    ];

    public $depends = [
        'yii\web\YiiAsset',
    ];
}
