<?php

/**
 * Tickets Summary Partial
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$tickets = $model->tickets;

if (empty($tickets)) {
    echo Html::tag('p', T::t('No tickets configured.'), ['class' => 'text-muted mb-0']);
} else {
    echo Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
    foreach ($tickets as $ticket) {
        echo Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center px-0']);
            echo Html::encode($ticket->name);
            echo Html::beginTag('span');
                echo Html::tag('span', $ticket->getFormattedPrice(), ['class' => 'badge bg-primary me-1']);
                echo Html::tag('span', $ticket->quantity_sold . '/' . ($ticket->quantity_total ?: '&infin;'), ['class' => 'badge bg-secondary']);
            echo Html::endTag('span');
        echo Html::endTag('li');
    }
    echo Html::endTag('ul');
}

echo Html::beginTag('div', ['class' => 'mt-3']);
    echo Html::a(T::t('Manage Tickets'), ['tickets', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-primary']);
echo Html::endTag('div');
