<?php

use app\helpers\T;

$this->title = T::t('Create Category');

echo $this->render('_form', [
    'model' => $model,
    'contentTypes' => $contentTypes,
    'parents' => $parents,
]);
