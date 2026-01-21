<?php

/**
 * Content Create View
 *
 * @var yii\web\View $this
 * @var app\models\Content $model
 * @var array $contentTypes
 * @var array $categories
 * @var array $tags
 */

use app\helpers\T;

$this->title = T::t('Create Content');

echo $this->render('_form', [
    'model' => $model,
    'contentTypes' => $contentTypes,
    'categories' => $categories,
    'tags' => $tags,
]);
