<?php

/**
 * Create Translation View
 *
 * @var yii\web\View $this
 * @var app\models\Translation $model
 * @var array $languages
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Add Translation');

echo Html::beginTag('div', ['class' => 'admin-translations-create']);

    // Back button
    echo Html::beginTag('div', ['class' => 'mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Translations'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    echo Html::endTag('div');

    // Form card
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-language me-2']) . T::t('Add New Translation'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo $this->render('_form', ['model' => $model, 'languages' => $languages]);
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
