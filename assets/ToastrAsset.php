<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Toastr Asset Bundle
 *
 * Includes Toastr JS library for toast notifications.
 * Only loaded when flashMessages.library = 'toastr' in params.php
 *
 * This asset bundle uses CDN by default. To use npm package instead:
 * 1. Run: npm install toastr --save
 * 2. Change $sourcePath to '@npm/toastr/build'
 * 3. Remove $css and $js CDN URLs
 * 4. Add: public $css = ['toastr.min.css'];
 * 5. Add: public $js = ['toastr.min.js'];
 *
 * @see https://github.com/CodeSeven/toastr
 */
class ToastrAsset extends AssetBundle
{
    /**
     * @var string Base path for local assets
     */
    public $basePath = '@webroot';

    /**
     * @var string Base URL for local assets
     */
    public $baseUrl = '@web';

    /**
     * @var array CSS files (local)
     */
    public $css = [
        'css/toastr.min.css',
    ];

    /**
     * @var array JS files (local)
     */
    public $js = [
        'js/toastr.min.js',
    ];

    /**
     * @var array Asset dependencies
     */
    public $depends = [
        'yii\web\JqueryAsset',
    ];
}
