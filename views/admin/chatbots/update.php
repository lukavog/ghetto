<?php

/**
 * Admin chatbot update view
 *
 * @var yii\web\View $this
 * @var app\models\ChatBot $model
 */

use yii\helpers\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update ChatBot') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-chatbots-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('ChatBots'),
    ]);

    echo $this->render('_form', ['model' => $model]);

echo Html::endTag('div');
