<?php

/**
 * View Payment Transaction
 *
 * @var yii\web\View $this
 * @var app\models\PaymentTransaction $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\RbacHelper;
use app\helpers\PaymentHelper;
use app\models\PaymentTransaction;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Transaction') . ': ' . $model->transaction_id;

echo Html::beginTag('div', ['class' => 'admin-payments-view']);

    // Header
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => 'Payments',
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main details
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            echo AdminCard::widget([
                'title' => 'Transaction Details',
                'icon' => 'fas fa-credit-card',
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped mb-0'],
                    'attributes' => [
                        'id',
                        [
                            'attribute' => 'transaction_id',
                            'format' => 'raw',
                            'value' => Html::tag('code', Html::encode($model->transaction_id)),
                        ],
                        [
                            'attribute' => 'provider',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                $icon = $model->provider === 'stripe' ? 'fa-cc-stripe' : 'fa-cc-paypal';
                                return Html::tag('i', '', ['class' => 'fab ' . $icon . ' me-1']) . ucfirst($model->provider);
                            },
                        ],
                        [
                            'attribute' => 'amount',
                            'value' => PaymentHelper::formatAmount($model->amount, $model->currency),
                        ],
                        'currency',
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => function () use ($model) {
                                $class = match ($model->status) {
                                    PaymentTransaction::STATUS_COMPLETED => 'success',
                                    PaymentTransaction::STATUS_PENDING => 'warning',
                                    PaymentTransaction::STATUS_FAILED => 'danger',
                                    PaymentTransaction::STATUS_REFUNDED => 'info',
                                    default => 'secondary',
                                };
                                return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                            },
                        ],
                        'type',
                        'entity_type',
                        'entity_id',
                        [
                            'attribute' => 'user_id',
                            'value' => $model->user ? $model->user->username : '-',
                        ],
                        'created_at:datetime',
                        'updated_at:datetime',
                    ],
                ]),
            ]);

            // Metadata
            if ($model->metadata) {
                echo AdminCard::widget([
                    'title' => 'Metadata',
                    'icon' => 'fas fa-code',
                    'content' => Html::tag('pre', Html::encode(json_encode(json_decode($model->metadata), JSON_PRETTY_PRINT)), ['class' => 'bg-light p-3 rounded mb-0']),
                ]);
            }

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Refund card
            if ($model->status === PaymentTransaction::STATUS_COMPLETED && RbacHelper::checkAccess('processRefunds')) {
                ob_start();
                $form = ActiveForm::begin(['action' => ['refund', 'id' => $model->id]]);

                    echo $form->field($model, 'amount')->textInput([
                        'type' => 'number',
                        'step' => '0.01',
                        'max' => $model->amount,
                        'value' => $model->amount,
                        'name' => 'amount',
                    ])->label(T::t('Refund Amount'));

                    echo Html::tag('div',
                        Html::textInput('reason', '', [
                            'class' => 'form-control',
                            'placeholder' => T::t('Reason for refund...'),
                        ]),
                        ['class' => 'mb-3']
                    );

                    echo Html::submitButton(
                        Html::tag('i', '', ['class' => 'fas fa-undo me-2']) . T::t('Process Refund'),
                        [
                            'class' => 'btn btn-warning w-100',
                            'data-confirm' => T::t('Are you sure you want to process this refund?'),
                        ]
                    );

                ActiveForm::end();
                $refundFormContent = ob_get_clean();

                echo AdminCard::widget([
                    'title' => 'Process Refund',
                    'icon' => 'fas fa-undo',
                    'headerOptions' => ['class' => 'card-header bg-warning text-dark'],
                    'content' => $refundFormContent,
                ]);
            }

            // Status info
            ob_start();
            if ($model->refunded_amount > 0) {
                echo Html::tag('p', T::t('Refunded Amount') . ': ' . Html::tag('strong', PaymentHelper::formatAmount($model->refunded_amount, $model->currency)));
            }

            if ($model->error_message) {
                echo Html::tag('div', Html::tag('strong', T::t('Error') . ':') . Html::tag('br') . Html::encode($model->error_message), ['class' => 'alert alert-danger mb-0']);
            }

            if (!$model->refunded_amount && !$model->error_message) {
                echo Html::tag('span', T::t('No additional status information'), ['class' => 'text-muted']);
            }
            $statusInfoContent = ob_get_clean();

            echo AdminCard::widget([
                'title' => 'Status Information',
                'icon' => 'fas fa-info-circle',
                'content' => $statusInfoContent,
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
