<?php

/**
 * CRM Tag Update View
 *
 * @var yii\web\View $this
 * @var app\models\crm\Tag $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Tag') . ': ' . $model->name;

echo Html::beginTag('div', ['class' => 'admin-crm-tags-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Tags'),
    ]);

    echo $this->render('_form', ['model' => $model]);

echo Html::endTag('div');
