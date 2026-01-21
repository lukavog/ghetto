<?php

/**
 * Add Item to Gallery View
 *
 * @var yii\web\View $this
 * @var app\models\Gallery $gallery
 * @var app\models\GalleryItem $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$this->title = T::t('Add Item to Gallery') . ': ' . $gallery->name;

echo Html::beginTag('div', ['class' => 'admin-gallery-add-item']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Gallery'), ['view', 'id' => $gallery->id], ['class' => 'btn btn-outline-secondary']);
    echo Html::endTag('div');

    // Form
    echo $this->render('_item-form', [
        'gallery' => $gallery,
        'model' => $model,
    ]);

echo Html::endTag('div');
