<?php

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\CrmContact;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('CRM Contacts');

echo Html::beginTag('div', ['class' => 'admin-crm-contacts-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage leads, customers, and partners.',
        'createUrl' => ['create'],
        'createLabel' => 'Add Contact',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total'] ?? 0, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $stats['leads'] ?? 0, 'label' => 'Leads', 'color' => 'warning'],
            ['value' => $stats['customers'] ?? 0, 'label' => 'Customers', 'color' => 'success'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    'id',
                    [
                        'attribute' => 'first_name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::encode($model->first_name . ' ' . $model->last_name);
                        },
                    ],
                    'email:email',
                    'company',
                    [
                        'attribute' => 'type',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->type) {
                                CrmContact::TYPE_LEAD => 'warning',
                                CrmContact::TYPE_CUSTOMER => 'success',
                                CrmContact::TYPE_PARTNER => 'info',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getTypeLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    'created_at:datetime',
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
