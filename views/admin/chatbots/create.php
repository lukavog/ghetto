<?php

/**
 * Admin chatbot create view
 *
 * @var \yii\web\View $this
 * @var \app\models\ChatBot $model
 */

use yii\helpers\Html;
use app\helpers\T;

$this->title = T::t('Create ChatBot');
$this->params['breadcrumbs'][] = ['label' => T::t('Admin'), 'url' => ['/admin']];
$this->params['breadcrumbs'][] = ['label' => T::t('ChatBots'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

echo Html::beginTag('div', ['class' => 'chatbot-create']);

    echo Html::tag('h1', Html::encode($this->title), ['class' => 'h3 mb-4']);

    echo $this->render('_form', ['model' => $model]);

echo Html::endTag('div');
