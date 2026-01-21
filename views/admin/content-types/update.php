<?php

/**
 * Content Type Update View
 *
 * @var yii\web\View $this
 * @var app\models\ContentType $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Edit: {name}', ['name' => $model->label]);

echo Html::beginTag('div', ['class' => 'admin-content-types-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Content Types'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', ['model' => $model]);

echo Html::endTag('div');
