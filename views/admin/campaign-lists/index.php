<?php

/**
 * Campaign Lists Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var app\models\search\EmailCampaignListSearch $searchModel
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Campaign Lists');

echo Html::beginTag('div', ['class' => 'admin-campaign-lists-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Create and manage reusable audience lists for campaigns.',
        'createUrl' => ['create'],
        'createLabel' => 'Create List',
        'actions' => [
            ['label' => 'Back to Campaigns', 'url' => ['/admin/campaigns'], 'icon' => 'fas fa-arrow-left', 'class' => 'btn-outline-secondary'],
        ],
    ]);

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'label' => T::t('Name'),
                        'format' => 'raw',
                        'value' => function ($model) {
                            $name = Html::encode($model->name);
                            $desc = $model->description ? Html::tag('small', Html::encode(substr($model->description, 0, 60)), ['class' => 'd-block text-muted']) : '';
                            return $name . $desc;
                        },
                    ],
                    [
                        'label' => T::t('Organization'),
                        'headerOptions' => ['style' => 'width: 150px'],
                        'value' => function ($model) {
                            return $model->organization ? $model->organization->name : T::t('Site-wide');
                        },
                    ],
                    [
                        'label' => T::t('Recipients'),
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 120px'],
                        'value' => function ($model) {
                            return Html::tag('span', Yii::$app->formatter->asInteger($model->recipient_count), ['class' => 'badge bg-primary']);
                        },
                    ],
                    [
                        'label' => T::t('Last Synced'),
                        'headerOptions' => ['style' => 'width: 150px'],
                        'value' => function ($model) {
                            return $model->last_synced_at ? Yii::$app->formatter->asDatetime($model->last_synced_at, 'short') : T::t('Never');
                        },
                    ],
                    [
                        'label' => T::t('Campaigns'),
                        'headerOptions' => ['style' => 'width: 100px'],
                        'value' => function ($model) {
                            return $model->getCampaigns()->count();
                        },
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::item(
                                    'Sync Recipients',
                                    ['sync', 'id' => $model->id],
                                    'fas fa-sync',
                                    ['type' => 'ajax', 'class' => 'text-info']
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => T::t('Are you sure you want to delete this list?')]
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
