<?php

/**
 * Contact Update View
 *
 * @var yii\web\View $this
 * @var app\models\crm\Contact $model
 * @var array $tags
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Contact') . ': ' . $model->first_name . ' ' . $model->last_name;

echo Html::beginTag('div', ['class' => 'admin-contacts-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Contacts'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', ['model' => $model, 'tags' => $tags]);

echo Html::endTag('div');
