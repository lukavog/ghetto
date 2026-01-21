<?php

/**
 * Content Type Create View
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $model
 */

use app\helpers\T;

$this->title = T::t('Create Content Type');

echo $this->render('_form', ['model' => $model]);
