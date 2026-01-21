<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Footer asset bundle
 */
class FooterAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/footer.css',
    ];
    public $js = [
        'js/footer.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
        'app\assets\DesignSystemAsset',
    ];
}
