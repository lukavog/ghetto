<?php

/**
 * View Invoice
 *
 * @var yii\web\View $this
 * @var app\models\Invoice $model
 */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\InvoiceHelper;
use app\models\Invoice;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;
use app\widgets\admin\QuickActionsCard;

$this->title = T::t('Invoice') . ': ' . $model->invoice_number;

$statusClass = match ($model->status) {
    Invoice::STATUS_PAID => 'success',
    Invoice::STATUS_OVERDUE => 'danger',
    Invoice::STATUS_SENT => 'warning',
    default => 'secondary',
};

echo Html::beginTag('div', ['class' => 'admin-invoices-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => 'Invoices',
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'id' => $model->id],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
                'visible' => $model->status === Invoice::STATUS_DRAFT,
            ],
            [
                'label' => 'Send',
                'url' => ['send', 'id' => $model->id],
                'icon' => 'fas fa-paper-plane',
                'class' => 'btn-success',
                'visible' => $model->status === Invoice::STATUS_DRAFT,
                'options' => ['data-method' => 'post'],
            ],
            [
                'label' => 'Void',
                'url' => ['void', 'id' => $model->id],
                'icon' => 'fas fa-ban',
                'class' => 'btn-danger',
                'visible' => in_array($model->status, [Invoice::STATUS_DRAFT, Invoice::STATUS_SENT]),
                'options' => [
                    'data-method' => 'post',
                    'data-confirm' => T::t('Are you sure you want to void this invoice?'),
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main details
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            echo AdminCard::widget([
                'title' => 'Invoice Details',
                'icon' => 'fas fa-file-invoice',
                'headerActions' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped mb-0'],
                    'attributes' => [
                        [
                            'attribute' => 'invoice_number',
                            'format' => 'raw',
                            'value' => Html::tag('code', Html::encode($model->invoice_number)),
                        ],
                        'customer_name',
                        'customer_email:email',
                        'customer_address:ntext',
                        [
                            'attribute' => 'subtotal',
                            'value' => InvoiceHelper::formatAmount($model->subtotal, $model->currency),
                        ],
                        [
                            'attribute' => 'tax_amount',
                            'value' => InvoiceHelper::formatAmount($model->tax_amount, $model->currency),
                        ],
                        [
                            'attribute' => 'total',
                            'format' => 'raw',
                            'value' => Html::tag('strong', InvoiceHelper::formatAmount($model->total, $model->currency)),
                        ],
                        [
                            'attribute' => 'amount_paid',
                            'value' => InvoiceHelper::formatAmount($model->amount_paid, $model->currency),
                        ],
                        'issue_date:date',
                        'due_date:date',
                        'paid_at:datetime',
                        'created_at:datetime',
                    ],
                ]),
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            echo AdminCard::widget([
                'title' => 'Notes',
                'icon' => 'fas fa-sticky-note',
                'content' => $model->notes
                    ? Html::encode($model->notes)
                    : Html::tag('span', T::t('No notes'), ['class' => 'text-muted']),
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
