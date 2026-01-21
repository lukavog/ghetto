<?php

/**
 * Payment Providers View
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\PaymentProvider;

$this->title = T::t('Payment Providers');

echo Html::beginTag('div', ['class' => 'admin-payment-providers']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Payments'),
            ['index'],
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
        echo Html::tag('p', T::t('Manage payment gateway configurations.'), ['class' => 'text-muted mb-0']);
    echo Html::endTag('div');

    // Grid
    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    'id',
                    [
                        'attribute' => 'name',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $icon = $model->name === 'stripe' ? 'fa-cc-stripe' : 'fa-cc-paypal';
                            return Html::tag('i', '', ['class' => 'fab ' . $icon . ' me-2']) . ucfirst($model->name);
                        },
                    ],
                    'display_name',
                    [
                        'attribute' => 'is_active',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->is_active
                                ? Html::tag('span', T::t('Active'), ['class' => 'badge bg-success'])
                                : Html::tag('span', T::t('Inactive'), ['class' => 'badge bg-secondary']);
                        },
                    ],
                    [
                        'attribute' => 'is_test_mode',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->is_test_mode
                                ? Html::tag('span', T::t('Test Mode'), ['class' => 'badge bg-warning text-dark'])
                                : Html::tag('span', T::t('Live'), ['class' => 'badge bg-primary']);
                        },
                    ],
                    'sort_order',
                ],
            ]);

            echo Html::tag('div',
                Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']) .
                T::t('Payment provider credentials are configured in the .env file for security.'),
                ['class' => 'alert alert-info mt-3']
            );

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
