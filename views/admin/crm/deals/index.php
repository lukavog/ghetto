<?php

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\InvoiceHelper;
use app\models\CrmDeal;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('CRM Deals');

echo Html::beginTag('div', ['class' => 'admin-crm-deals-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage sales deals and opportunities.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Deal',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $pipelineSummary['total_deals'] ?? 0, 'label' => 'Total Deals', 'color' => 'primary'],
            ['value' => InvoiceHelper::formatAmount($pipelineSummary['total_value'] ?? 0), 'label' => 'Pipeline Value', 'color' => 'success'],
            ['value' => ($pipelineSummary['win_rate'] ?? 0) . '%', 'label' => 'Win Rate', 'color' => 'info'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    'id',
                    'name',
                    [
                        'attribute' => 'contact_id',
                        'value' => function ($model) { return $model->contact ? $model->contact->first_name . ' ' . $model->contact->last_name : '-'; },
                    ],
                    [
                        'attribute' => 'value',
                        'format' => 'raw',
                        'value' => function ($model) { return Html::tag('strong', InvoiceHelper::formatAmount($model->value)); },
                    ],
                    [
                        'attribute' => 'stage',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->stage) {
                                CrmDeal::STAGE_WON => 'success',
                                CrmDeal::STAGE_LOST => 'danger',
                                CrmDeal::STAGE_NEGOTIATION => 'warning',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStageLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    'expected_close_date:date',
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(['delete', 'id' => $model->id]),
                            ];
                        },
                    ],
                ],
            ]);
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
