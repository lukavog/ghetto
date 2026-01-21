<?php
use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\AffiliateHelper;
use app\models\AffiliatePayout;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Affiliate Payouts');

echo Html::beginTag('div', ['class' => 'admin-affiliate-payouts-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Process affiliate payout requests.',
        'showCreate' => false,
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $pendingPayouts, 'label' => 'Pending Payouts', 'color' => 'warning'],
            ['value' => AffiliateHelper::getConfig('currencySymbol', '$') . number_format($pendingAmount, 2), 'label' => 'Pending Amount', 'color' => 'danger'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);
            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    'id',
                    ['attribute' => 'affiliate_id', 'value' => function ($model) { return $model->affiliate && $model->affiliate->user ? $model->affiliate->user->username : 'Affiliate #' . $model->affiliate_id; }],
                    ['attribute' => 'amount', 'format' => 'raw', 'value' => function ($model) { return Html::tag('strong', AffiliateHelper::getConfig('currencySymbol', '$') . number_format($model->amount, 2)); }],
                    'payment_method',
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                AffiliatePayout::STATUS_PENDING => 'warning',
                                AffiliatePayout::STATUS_PROCESSING => 'info',
                                AffiliatePayout::STATUS_COMPLETED => 'success',
                                AffiliatePayout::STATUS_FAILED => 'danger',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
                    ],
                    'created_at:datetime',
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
