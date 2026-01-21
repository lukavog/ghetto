<?php

/**
 * Lists Summary Partial
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 */

use yii\bootstrap5\Html;
use app\helpers\T;

$lists = $model->getLists()->all();

echo Html::beginTag('div', ['class' => 'lists-summary']);

    if (empty($lists)) {
        echo Html::tag('p', T::t('No audience lists linked to this campaign.'), ['class' => 'text-muted small mb-0']);
    } else {
        echo Html::beginTag('ul', ['class' => 'list-group list-group-flush']);
            foreach ($lists as $list) {
                echo Html::beginTag('li', ['class' => 'list-group-item d-flex justify-content-between align-items-center px-0 py-2']);
                    echo Html::a(Html::encode($list->name), ['/admin/campaign-lists/view', 'id' => $list->id], ['class' => 'small']);
                    echo Html::tag('span', Yii::$app->formatter->asInteger($list->recipient_count), ['class' => 'badge bg-secondary']);
                echo Html::endTag('li');
            }
        echo Html::endTag('ul');
    }

echo Html::endTag('div');
