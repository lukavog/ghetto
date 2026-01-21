<?php

use yii\bootstrap5\Html;
use app\helpers\T;

/** @var yii\web\View $this */
/** @var app\models\Variable $model */
/** @var array $entityTypes */
/** @var array $dataTypes */
/** @var array $groups */

$this->title = T::t('Create Variable');

echo Html::beginTag('div', ['class' => 'admin-variables-create']);

    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Variables'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5',
                Html::tag('i', '', ['class' => 'fas fa-plus me-2']) . T::t('Create New Variable'),
                ['class' => 'mb-0']
            );
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo $this->render('_form', [
                'model' => $model,
                'entityTypes' => $entityTypes,
                'dataTypes' => $dataTypes,
                'groups' => $groups,
            ]);
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
