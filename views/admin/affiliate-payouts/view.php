<?php

/**
 * View Affiliate Payout
 *
 * @var yii\web\View $this
 * @var app\models\AffiliatePayout $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\widgets\DetailView;
use app\helpers\T;
use app\helpers\AffiliateHelper;
use app\models\AffiliatePayout;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Payout') . ' #' . $model->id;

// Determine status badge class
$statusClass = match ($model->status) {
    AffiliatePayout::STATUS_COMPLETED => 'success',
    AffiliatePayout::STATUS_PENDING => 'warning',
    AffiliatePayout::STATUS_FAILED => 'danger',
    default => 'secondary',
};

echo Html::beginTag('div', ['class' => 'admin-affiliate-payouts-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Affiliate Payouts'),
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Payout Details card
            $notesContent = '';
            if ($model->notes) {
                $notesContent = Html::tag('h6', T::t('Notes'), ['class' => 'mt-3']) . Html::encode($model->notes);
            }

            echo AdminCard::widget([
                'title' => T::t('Payout Details'),
                'icon' => 'fas fa-money-check-alt',
                'headerActions' => Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $statusClass]),
                'content' => DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-striped'],
                    'attributes' => [
                        'id',
                        ['attribute' => 'affiliate_id', 'value' => $model->affiliate && $model->affiliate->user ? $model->affiliate->user->username : 'Affiliate #' . $model->affiliate_id],
                        ['attribute' => 'amount', 'value' => AffiliateHelper::getConfig('currencySymbol', '$') . number_format($model->amount, 2)],
                        'payment_method',
                        'payment_email',
                        'transaction_id',
                        'processed_at:datetime',
                        'created_at:datetime',
                    ],
                ]) . $notesContent,
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            if ($model->status === AffiliatePayout::STATUS_PENDING) {

                // Process Payout card
                ob_start();
                $form = ActiveForm::begin(['action' => ['process', 'id' => $model->id]]);
                    echo Html::tag('div', Html::textInput('transaction_id', '', ['class' => 'form-control', 'placeholder' => T::t('Transaction ID')]), ['class' => 'mb-3']);
                    echo Html::submitButton(Html::tag('i', '', ['class' => 'fas fa-check me-2']) . T::t('Mark as Completed'), ['class' => 'btn btn-success w-100']);
                ActiveForm::end();
                $processContent = ob_get_clean();

                echo AdminCard::widget([
                    'title' => T::t('Process Payout'),
                    'icon' => 'fas fa-check-circle',
                    'options' => ['class' => 'card mb-4 border-success'],
                    'headerOptions' => ['class' => 'card-header bg-success text-white'],
                    'content' => $processContent,
                ]);

                // Mark as Failed card
                ob_start();
                $form = ActiveForm::begin(['action' => ['fail', 'id' => $model->id]]);
                    echo Html::tag('div', Html::textInput('reason', '', ['class' => 'form-control', 'placeholder' => T::t('Reason for failure')]), ['class' => 'mb-3']);
                    echo Html::submitButton(Html::tag('i', '', ['class' => 'fas fa-times me-2']) . T::t('Mark as Failed'), ['class' => 'btn btn-danger w-100']);
                ActiveForm::end();
                $failContent = ob_get_clean();

                echo AdminCard::widget([
                    'title' => T::t('Mark as Failed'),
                    'icon' => 'fas fa-times-circle',
                    'options' => ['class' => 'card mb-4 border-danger'],
                    'headerOptions' => ['class' => 'card-header bg-danger text-white'],
                    'content' => $failContent,
                ]);

            }

        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
