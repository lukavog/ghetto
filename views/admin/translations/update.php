<?php

/**
 * Update Translation View
 *
 * @var yii\web\View $this
 * @var app\models\Translation $model
 * @var array $languages
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Edit Translation');

echo Html::beginTag('div', ['class' => 'admin-translations-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Translations'),
    ]);

    // Form card
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-header']);
            echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-language me-2']) . T::t('Edit Translation'), ['class' => 'mb-0']);
        echo Html::endTag('div');
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo $this->render('_form', ['model' => $model, 'languages' => $languages]);
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
