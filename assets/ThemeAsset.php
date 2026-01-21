<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Theme switching asset bundle
 * Handles light/dark/system theme switching with CSS variables
 */
class ThemeAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/theme.css',
    ];

    public $js = [
        'js/theme.js',
    ];

    public $depends = [
        'yii\web\YiiAsset',
        'app\assets\DesignSystemAsset',
    ];

    /**
     * @var array Theme configuration from params
     */
    public $themeConfig = [];

    public function init()
    {
        parent::init();

        // Get theme config from params
        $this->themeConfig = \Yii::$app->params['theme'] ?? [
            'default' => 'system',
            'enableTransition' => true,
            'persistChoice' => true,
        ];
    }
}
