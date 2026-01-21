<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Newsletter widget asset bundle
 * Handles newsletter subscription forms with AJAX submission
 */
class NewsletterAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/newsletter.css',
    ];

    public $js = [
        'js/newsletter.js',
    ];

    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
        'app\assets\DesignSystemAsset',
    ];
}
