<?php

/**
 * Create Testimonial View
 *
 * @var yii\web\View $this
 * @var app\models\Testimonial $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Create Testimonial');

echo Html::beginTag('div', ['class' => 'admin-testimonials-create']);

    echo Html::tag('p', T::t('Add a new customer testimonial.'), ['class' => 'text-muted mb-4']);

    echo $this->render('_form', [
        'model' => $model,
    ]);

echo Html::endTag('div');
