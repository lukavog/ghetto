<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Scroll Navigation Asset Bundle
 *
 * Contains CSS and JavaScript for scroll-to-top and section navigation widgets.
 * This bundle is automatically registered by the widgets, but can also be
 * registered manually when needed.
 *
 * Usage:
 *   ScrollNavigationAsset::register($this);
 */
class ScrollNavigationAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/scroll-navigation.css',
    ];

    public $js = [
        'js/scroll-navigation.js',
    ];

    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
    ];
}
