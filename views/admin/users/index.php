<?php

/**
 * Users Index View
 *
 * @var yii\web\View $this
 * @var app\models\search\UserSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $roles
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\models\User;
use app\widgets\admin\AdminIndexHeader;
use app\widgets\admin\AdminGridCard;
use app\widgets\admin\StatusBadgeColumn;
use app\widgets\admin\AdminActionColumn;
use app\widgets\admin\AdminActionsDropdown;

$this->title = T::t('Users');

echo Html::beginTag('div', ['class' => 'admin-users-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage user accounts, roles, and permissions.',
        'createUrl' => ['create'],
        'createLabel' => 'Create User',
    ]);

    echo AdminGridCard::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            [
                'attribute' => 'id',
                'headerOptions' => ['style' => 'width: 80px'],
            ],
            'username',
            'email:email',
            [
                'attribute' => 'role',
                'label' => T::t('Role'),
                'filter' => $roles,
                'value' => function ($model) {
                    $roles = (new \yii\db\Query())
                        ->select(['item_name'])
                        ->from('{{%auth_assignment}}')
                        ->where(['user_id' => $model->id])
                        ->column();
                    return implode(', ', $roles) ?: Html::tag('em', T::t('No role'), ['class' => 'text-muted']);
                },
                'format' => 'raw',
            ],
            [
                'class' => StatusBadgeColumn::class,
                'attribute' => 'status',
                'filter' => [
                    User::STATUS_ACTIVE => T::t('Active'),
                    User::STATUS_INACTIVE => T::t('Inactive'),
                    User::STATUS_DELETED => T::t('Deleted'),
                ],
                'labelMethod' => 'getStatusLabel',
                'statusMap' => [
                    User::STATUS_ACTIVE => ['label' => 'Active', 'class' => 'success'],
                    User::STATUS_INACTIVE => ['label' => 'Inactive', 'class' => 'warning'],
                    User::STATUS_DELETED => ['label' => 'Deleted', 'class' => 'danger'],
                ],
                'headerOptions' => ['style' => 'width: 100px'],
            ],
            [
                'attribute' => 'created_at',
                'value' => function ($model) {
                    return Yii::$app->formatter->asDatetime($model->created_at);
                },
                'filter' => false,
                'headerOptions' => ['style' => 'width: 150px'],
            ],
            [
                'class' => AdminActionColumn::class,
                'dropdown' => true,
                'dropdownItems' => function ($model) {
                    $items = [
                        AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
                        AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
                    ];

                    // Toggle and delete only for other users
                    if ($model->id != Yii::$app->user->id) {
                        $items[] = AdminActionsDropdown::toggleItem(
                            ['toggle-status', 'id' => $model->id],
                            $model->status == User::STATUS_ACTIVE
                        );
                        $items[] = AdminActionsDropdown::divider();
                        $items[] = AdminActionsDropdown::deleteItem(
                            ['delete', 'id' => $model->id],
                            ['confirm' => 'Are you sure you want to delete this user?']
                        );
                    }

                    return $items;
                },
            ],
        ],
    ]);

echo Html::endTag('div');
