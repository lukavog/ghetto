<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Design System Asset Bundle
 *
 * Loads the CSS variables/design tokens file that serves as the single source
 * of truth for all design-related values (colors, spacing, typography, etc.)
 *
 * This asset MUST be loaded before any other component assets to ensure
 * CSS variables are available when component styles are parsed.
 */
class DesignSystemAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/variables.css',
    ];

    public $js = [];

    public $depends = [
        'yii\bootstrap5\BootstrapAsset',
    ];
}
