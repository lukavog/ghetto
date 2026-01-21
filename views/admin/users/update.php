<?php

/**
 * Update User View
 *
 * @var yii\web\View $this
 * @var app\models\User $model
 * @var array $roles
 * @var string $selectedRole
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Update User') . ': ' . $model->username;

echo Html::beginTag('div', ['class' => 'admin-users-update']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Users'),
        'actions' => [
            [
                'label' => 'View',
                'url' => ['view', 'id' => $model->id],
                'icon' => 'fas fa-eye',
                'class' => 'btn-outline-primary',
            ],
        ],
    ]);

    echo $this->render('_form', [
        'model' => $model,
        'roles' => $roles,
        'selectedRole' => $selectedRole,
    ]);

echo Html::endTag('div');
