<?php

/**
 * Update Event View
 *
 * @var yii\web\View $this
 * @var app\models\Content $content
 * @var app\models\ContentEvent $event
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update Event: {name}', ['name' => $content->title]);

echo Html::beginTag('div', ['class' => 'admin-events-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Events'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $event->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
            [
                'label' => $content->status === 'published' ? 'View Public' : 'Preview',
                'url' => ['/event/view', 'slug' => $content->slug],
                'icon' => 'fas fa-external-link-alt',
                'class' => 'btn-outline-secondary',
                'target' => '_blank',
            ],
        ],
    ]);

    echo $this->render('_form', [
        'content' => $content,
        'event' => $event,
    ]);

echo Html::endTag('div');
