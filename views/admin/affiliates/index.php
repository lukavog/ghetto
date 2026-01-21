<?php
use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\helpers\AffiliateHelper;
use app\models\Affiliate;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Affiliates');

echo Html::beginTag('div', ['class' => 'admin-affiliates-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage affiliate partners and referrals.',
        'showCreate' => false,
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $stats['total_affiliates'] ?? 0, 'label' => 'Total', 'color' => 'primary'],
            ['value' => $stats['active_affiliates'] ?? 0, 'label' => 'Active', 'color' => 'success'],
            ['value' => $stats['pending_affiliates'] ?? 0, 'label' => 'Pending', 'color' => 'warning'],
            ['value' => $stats['total_clicks'] ?? 0, 'label' => 'Total Clicks', 'color' => 'info'],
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
                        'attribute' => 'user_id',
                        'value' => function ($model) {
                            return $model->user ? $model->user->username : '-';
                        },
                    ],
                    [
                        'attribute' => 'code',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('code', Html::encode($model->code));
                        },
                    ],
                    [
                        'attribute' => 'commission_rate',
                        'value' => function ($model) {
                            return $model->commission_rate . '%';
                        },
                    ],
                    'total_clicks',
                    'total_conversions',
                    [
                        'attribute' => 'total_earned',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::tag('strong', AffiliateHelper::getConfig('currencySymbol', '$') . number_format($model->total_earned, 2));
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Affiliate::STATUS_ACTIVE => 'success',
                                Affiliate::STATUS_PENDING => 'warning',
                                Affiliate::STATUS_SUSPENDED => 'danger',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusLabel(), ['class' => 'badge bg-' . $class]);
                        },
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
