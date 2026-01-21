<?php

/**
 * Invoices Index View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalInvoices
 * @var int $unpaidInvoices
 * @var int $overdueInvoices
 * @var float $totalRevenue
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\InvoiceHelper;
use app\models\Invoice;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Invoices');

echo Html::beginTag('div', ['class' => 'admin-invoices-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage invoices and billing.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Invoice',
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalInvoices, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $unpaidInvoices, 'label' => 'Unpaid', 'color' => 'warning'],
            ['value' => $overdueInvoices, 'label' => 'Overdue', 'color' => 'danger'],
            ['value' => InvoiceHelper::formatAmount($totalRevenue), 'label' => 'Revenue', 'color' => 'success'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'invoice_number',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->invoice_number));
                        },
                    ],
                    [
                        'attribute' => 'customer_name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $html = Html::encode($model->customer_name);
                            $html .= Html::tag('br');
                            $html .= Html::tag('small', Html::encode($model->customer_email), ['class' => 'text-muted']);
                            return $html;
                        },
                    ],
                    [
                        'attribute' => 'total',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', InvoiceHelper::formatAmount($model->total, $model->currency));
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Invoice::STATUS_DRAFT => 'secondary',
                                Invoice::STATUS_SENT => 'warning',
                                Invoice::STATUS_VIEWED => 'info',
                                Invoice::STATUS_PAID => 'success',
                                Invoice::STATUS_OVERDUE => 'danger',
                                Invoice::STATUS_VOIDED => 'dark',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    [
                        'attribute' => 'due_date',
                        'format' => 'date',
                    ],
                    [
                        'attribute' => 'created_at',
                        'format' => 'datetime',
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
