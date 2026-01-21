<?php

/**
 * Subscribers Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\SubscriberSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $totalSubscribers
 * @var int $activeSubscribers
 * @var int $pendingSubscribers
 */

use yii\bootstrap5\Html;
use yii\grid\GridView;
use app\helpers\T;
use app\models\Subscriber;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminStatsRow;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Subscribers');

echo Html::beginTag('div', ['class' => 'admin-subscribers-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage newsletter subscribers.',
        'showCreate' => false,
        'actions' => [
            ['label' => 'Export CSV', 'url' => ['export'], 'icon' => 'fas fa-download', 'class' => 'btn-success'],
        ],
    ]);

    echo AdminStatsRow::widget([
        'stats' => [
            ['value' => $totalSubscribers, 'label' => 'Total Subscribers', 'color' => 'primary'],
            ['value' => $activeSubscribers, 'label' => 'Active', 'color' => 'success'],
            ['value' => $pendingSubscribers, 'label' => 'Pending Verification', 'color' => 'warning'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'card']);
        echo Html::beginTag('div', ['class' => 'card-body']);

            echo GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['style' => 'width: 60px'],
                    ],
                    'email:email',
                    [
                        'attribute' => 'status',
                        'filter' => [
                            Subscriber::STATUS_ACTIVE => T::t('Active'),
                            Subscriber::STATUS_PENDING => T::t('Pending'),
                            Subscriber::STATUS_UNSUBSCRIBED => T::t('Unsubscribed'),
                        ],
                        'value' => function ($model) {
                            $class = match ($model->status) {
                                Subscriber::STATUS_ACTIVE => 'success',
                                Subscriber::STATUS_PENDING => 'warning',
                                Subscriber::STATUS_UNSUBSCRIBED => 'secondary',
                                default => 'secondary',
                            };
                            return Html::tag('span', $model->getStatusName(), ['class' => 'badge bg-' . $class]);
                        },
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'verified_at',
                        'label' => T::t('Verified'),
                        'value' => function ($model) {
                            return $model->verified_at
                                ? Yii::$app->formatter->asDatetime($model->verified_at)
                                : Html::tag('em', T::t('Not verified'), ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'user_id',
                        'label' => T::t('Linked User'),
                        'value' => function ($model) {
                            if ($model->user_id && $model->user) {
                                return Html::a(
                                    Html::encode($model->user->username),
                                    ['/admin/users/view', 'id' => $model->user_id],
                                    ['class' => 'text-decoration-none']
                                );
                            }
                            return Html::tag('span', '-', ['class' => 'text-muted']);
                        },
                        'format' => 'raw',
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'created_at',
                        'value' => function ($model) {
                            return Yii::$app->formatter->asDatetime($model->created_at);
                        },
                        'filter' => false,
                    ],
                    [
                        'class' => AdminActionColumn::class,
                        'dropdown' => true,
                        'dropdownItems' => function ($model) {
                            return [
                                AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                                AdminActionsDropdown::toggleItem(
                                    ['toggle-status', 'id' => $model->id],
                                    $model->status == Subscriber::STATUS_ACTIVE
                                ),
                                AdminActionsDropdown::divider(),
                                AdminActionsDropdown::deleteItem(
                                    ['delete', 'id' => $model->id],
                                    ['confirm' => 'Are you sure you want to delete this subscriber?']
                                ),
                            ];
                        },
                    ],
                ],
            ]);

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
