<?php

/**
 * Update Testimonial View
 *
 * @var yii\web\View $this
 * @var app\models\Testimonial $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Testimonial') . ': ' . $model->author_name;

echo Html::beginTag('div', ['class' => 'admin-testimonials-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Testimonials'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
