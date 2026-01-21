<?php

/**
 * Roles & Permissions Index View
 *
 * @var yii\web\View $this
 * @var array $roles
 * @var array $permissions
 */

use yii\bootstrap5\Html;
use app\helpers\T;
use app\widgets\admin\AdminIndexHeader;

$this->title = T::t('Roles & Permissions');

echo Html::beginTag('div', ['class' => 'admin-roles-index']);

    echo AdminIndexHeader::widget([
        'description' => 'Manage user roles and system permissions.',
        'createUrl' => ['create'],
        'createLabel' => 'Create Role',
        'actions' => [
            ['label' => 'Create Permission', 'url' => ['create-permission'], 'icon' => 'fas fa-key', 'class' => 'btn-outline-primary'],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row g-4']);

        // Roles Card
        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo Html::beginTag('div', ['class' => 'card h-100']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-user-shield me-2']) . T::t('Roles'), ['class' => 'mb-0']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body p-0']);
                    if (!empty($roles)) {
                        echo Html::beginTag('div', ['class' => 'table-responsive']);
                            echo Html::beginTag('table', ['class' => 'table table-hover mb-0']);
                                echo Html::beginTag('thead');
                                    echo Html::beginTag('tr');
                                        echo Html::tag('th', T::t('Role'));
                                        echo Html::tag('th', T::t('Permissions'), ['class' => 'text-center']);
                                        echo Html::tag('th', T::t('Users'), ['class' => 'text-center']);
                                        echo Html::tag('th', T::t('Actions'), ['class' => 'text-end']);
                                    echo Html::endTag('tr');
                                echo Html::endTag('thead');
                                echo Html::beginTag('tbody');
                                foreach ($roles as $role) {
                                    echo Html::beginTag('tr');
                                        echo Html::beginTag('td');
                                            echo Html::tag('strong', Html::encode($role['name']));
                                            if ($role['description']) {
                                                echo Html::tag('br');
                                                echo Html::tag('small', Html::encode($role['description']), ['class' => 'text-muted']);
                                            }
                                        echo Html::endTag('td');
                                        echo Html::tag('td', Html::tag('span', $role['permissionCount'], ['class' => 'badge bg-primary']), ['class' => 'text-center']);
                                        echo Html::tag('td', Html::tag('span', $role['userCount'], ['class' => 'badge bg-secondary']), ['class' => 'text-center']);
                                        echo Html::beginTag('td', ['class' => 'text-end']);
                                            echo Html::a(
                                                Html::tag('i', '', ['class' => 'fas fa-eye']),
                                                ['view', 'name' => $role['name']],
                                                ['class' => 'btn btn-sm btn-outline-primary', 'title' => T::t('View')]
                                            );
                                            echo ' ';
                                            echo Html::a(
                                                Html::tag('i', '', ['class' => 'fas fa-edit']),
                                                ['update', 'name' => $role['name']],
                                                ['class' => 'btn btn-sm btn-outline-secondary', 'title' => T::t('Edit')]
                                            );
                                        echo Html::endTag('td');
                                    echo Html::endTag('tr');
                                }
                                echo Html::endTag('tbody');
                            echo Html::endTag('table');
                        echo Html::endTag('div');
                    } else {
                        echo Html::beginTag('div', ['class' => 'text-center text-muted py-5']);
                            echo Html::tag('i', '', ['class' => 'fas fa-user-shield fa-3x mb-3']);
                            echo Html::tag('p', T::t('No roles defined.'), ['class' => 'mb-0']);
                        echo Html::endTag('div');
                    }
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Permissions Card
        echo Html::beginTag('div', ['class' => 'col-lg-6']);
            echo Html::beginTag('div', ['class' => 'card h-100']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('h5', Html::tag('i', '', ['class' => 'fas fa-key me-2']) . T::t('Permissions'), ['class' => 'mb-0']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body p-0']);
                    if (!empty($permissions)) {
                        echo Html::beginTag('div', ['class' => 'table-responsive', 'style' => 'max-height: 500px; overflow-y: auto;']);
                            echo Html::beginTag('table', ['class' => 'table table-hover mb-0']);
                                echo Html::beginTag('thead', ['class' => 'sticky-top bg-body']);
                                    echo Html::beginTag('tr');
                                        echo Html::tag('th', T::t('Permission'));
                                        echo Html::tag('th', T::t('Actions'), ['class' => 'text-end']);
                                    echo Html::endTag('tr');
                                echo Html::endTag('thead');
                                echo Html::beginTag('tbody');
                                foreach ($permissions as $permission) {
                                    echo Html::beginTag('tr');
                                        echo Html::beginTag('td');
                                            echo Html::tag('code', Html::encode($permission['name']));
                                            if ($permission['description']) {
                                                echo Html::tag('br');
                                                echo Html::tag('small', Html::encode($permission['description']), ['class' => 'text-muted']);
                                            }
                                        echo Html::endTag('td');
                                        echo Html::beginTag('td', ['class' => 'text-end']);
                                            echo Html::a(
                                                Html::tag('i', '', ['class' => 'fas fa-trash']),
                                                ['delete-permission', 'name' => $permission['name']],
                                                [
                                                    'class' => 'btn btn-sm btn-outline-danger',
                                                    'title' => T::t('Delete'),
                                                    'data-confirm' => T::t('Are you sure you want to delete this permission?'),
                                                    'data-method' => 'post',
                                                ]
                                            );
                                        echo Html::endTag('td');
                                    echo Html::endTag('tr');
                                }
                                echo Html::endTag('tbody');
                            echo Html::endTag('table');
                        echo Html::endTag('div');
                    } else {
                        echo Html::beginTag('div', ['class' => 'text-center text-muted py-5']);
                            echo Html::tag('i', '', ['class' => 'fas fa-key fa-3x mb-3']);
                            echo Html::tag('p', T::t('No permissions defined.'), ['class' => 'mb-0']);
                        echo Html::endTag('div');
                    }
                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');
