<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Language Asset Bundle
 *
 * Loads CSS and JS for the language switcher widget
 */
class LanguageAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/language.css',
    ];

    public $js = [
        'js/language.js',
    ];

    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
        'app\assets\DesignSystemAsset',
    ];
}
