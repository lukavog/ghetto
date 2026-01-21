<?php

/**
 * Create User View
 *
 * @var yii\web\View $this
 * @var app\models\User $model
 * @var array $roles
 * @var string $selectedRole
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;

$this->title = T::t('Create User');

echo Html::beginTag('div', ['class' => 'admin-users-create']);

    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Users'),
    ]);

    echo $this->render('_form', [
        'model' => $model,
        'roles' => $roles,
        'selectedRole' => $selectedRole,
    ]);

echo Html::endTag('div');
