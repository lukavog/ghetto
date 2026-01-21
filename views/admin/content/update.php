<?php

/**
 * Content Update View
 *
 * @var yii\web\View $this
 * @var app\models\Content $model
 * @var array $contentTypes
 * @var array $categories
 * @var array $tags
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Edit: {title}', ['title' => $model->title]);

echo Html::beginTag('div', ['class' => 'admin-content-update']);

    // Header with back, view, and preview buttons
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Content'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
            [
                'label' => $model->status === 'published' ? 'View Public' : 'Preview',
                'url' => $model->getUrl(),
                'icon' => 'fas fa-external-link-alt',
                'class' => 'btn-outline-secondary',
                'target' => '_blank',
            ],
        ],
    ]);

    echo $this->render('_form', [
        'model' => $model,
        'contentTypes' => $contentTypes,
        'categories' => $categories,
        'tags' => $tags,
    ]);

echo Html::endTag('div');
