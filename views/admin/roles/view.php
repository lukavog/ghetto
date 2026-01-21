<?php

/**
 * View Role
 *
 * @var yii\web\View $this
 * @var yii\rbac\Role $role
 * @var array $assignedPermissions
 * @var array $availablePermissions
 * @var array $users
 */

use yii\bootstrap5\Html;
use yii\helpers\Url;
use app\helpers\T;
use app\widgets\admin\AdminViewHeader;
use app\widgets\admin\AdminCard;

$this->title = T::t('Role') . ': ' . $role->name;

echo Html::beginTag('div', ['class' => 'admin-roles-view']);

    // Header with actions
    echo AdminViewHeader::widget([
        'backUrl' => ['index'],
        'backLabel' => T::t('Roles'),
        'actions' => [
            [
                'label' => 'Edit',
                'url' => ['update', 'name' => $role->name],
                'icon' => 'fas fa-edit',
                'class' => 'btn-primary',
            ],
            [
                'label' => 'Delete',
                'url' => ['delete', 'name' => $role->name],
                'icon' => 'fas fa-trash',
                'class' => 'btn-danger',
                'visible' => empty($users),
                'options' => [
                    'data-confirm' => T::t('Are you sure you want to delete this role?'),
                    'data-method' => 'post',
                ],
            ],
        ],
    ]);

    echo Html::beginTag('div', ['class' => 'row g-4']);

        // Role Details
        $roleDetailsContent = Html::beginTag('dl', ['class' => 'mb-0']);
        $roleDetailsContent .= Html::tag('dt', T::t('Name'));
        $roleDetailsContent .= Html::tag('dd', Html::tag('strong', Html::encode($role->name)));
        $roleDetailsContent .= Html::tag('dt', T::t('Description'));
        $roleDetailsContent .= Html::tag('dd', $role->description ?: Html::tag('em', T::t('No description'), ['class' => 'text-muted']));
        $roleDetailsContent .= Html::tag('dt', T::t('Created At'));
        $roleDetailsContent .= Html::tag('dd', $role->createdAt ? Yii::$app->formatter->asDatetime($role->createdAt) : '-');
        $roleDetailsContent .= Html::endTag('dl');

        echo Html::beginTag('div', ['class' => 'col-lg-4']);
            echo AdminCard::widget([
                'title' => T::t('Role Details'),
                'icon' => 'fas fa-info-circle',
                'content' => $roleDetailsContent,
            ]);
        echo Html::endTag('div');

        // Assigned Permissions
        $permissionsHeaderActions = '';
        if (!empty($availablePermissions)) {
            $permissionsHeaderActions .= Html::beginTag('div', ['class' => 'dropdown']);
            $permissionsHeaderActions .= Html::button(
                Html::tag('i', '', ['class' => 'fas fa-plus me-1']) . T::t('Assign'),
                [
                    'class' => 'btn btn-primary btn-sm dropdown-toggle',
                    'data-bs-toggle' => 'dropdown',
                ]
            );
            $permissionsHeaderActions .= Html::beginTag('div', ['class' => 'dropdown-menu dropdown-menu-end', 'style' => 'max-height: 300px; overflow-y: auto;']);
            foreach ($availablePermissions as $name => $label) {
                $permissionsHeaderActions .= Html::a(
                    Html::tag('code', $name),
                    '#',
                    [
                        'class' => 'dropdown-item btn-assign-permission',
                        'data-permission' => $name,
                    ]
                );
            }
            $permissionsHeaderActions .= Html::endTag('div');
            $permissionsHeaderActions .= Html::endTag('div');
        }

        $permissionsContent = '';
        if (!empty($assignedPermissions)) {
            $permissionsContent .= Html::beginTag('div', ['class' => 'table-responsive']);
            $permissionsContent .= Html::beginTag('table', ['class' => 'table table-hover mb-0']);
            $permissionsContent .= Html::beginTag('tbody');
            foreach ($assignedPermissions as $permission) {
                $permissionsContent .= Html::beginTag('tr');
                $permissionsContent .= Html::beginTag('td');
                $permissionsContent .= Html::tag('code', Html::encode($permission->name));
                if ($permission->description) {
                    $permissionsContent .= ' - ';
                    $permissionsContent .= Html::tag('small', Html::encode($permission->description), ['class' => 'text-muted']);
                }
                $permissionsContent .= Html::endTag('td');
                $permissionsContent .= Html::beginTag('td', ['class' => 'text-end']);
                $permissionsContent .= Html::a(
                    Html::tag('i', '', ['class' => 'fas fa-times']),
                    '#',
                    [
                        'class' => 'btn btn-sm btn-outline-danger btn-revoke-permission',
                        'title' => T::t('Revoke'),
                        'data-permission' => $permission->name,
                    ]
                );
                $permissionsContent .= Html::endTag('td');
                $permissionsContent .= Html::endTag('tr');
            }
            $permissionsContent .= Html::endTag('tbody');
            $permissionsContent .= Html::endTag('table');
            $permissionsContent .= Html::endTag('div');
        } else {
            $permissionsContent .= Html::beginTag('div', ['class' => 'text-center text-muted py-4']);
            $permissionsContent .= Html::tag('i', '', ['class' => 'fas fa-key fa-2x mb-2']);
            $permissionsContent .= Html::tag('p', T::t('No permissions assigned.'), ['class' => 'mb-0']);
            $permissionsContent .= Html::endTag('div');
        }

        echo Html::beginTag('div', ['class' => 'col-lg-8']);
            echo AdminCard::widget([
                'title' => T::t('Assigned Permissions'),
                'icon' => 'fas fa-key',
                'headerActions' => $permissionsHeaderActions,
                'bodyOptions' => ['class' => 'card-body p-0'],
                'content' => $permissionsContent,
            ]);
        echo Html::endTag('div');

        // Users with this role
        $usersContent = '';
        if (!empty($users)) {
            $usersContent .= Html::beginTag('div', ['class' => 'table-responsive']);
            $usersContent .= Html::beginTag('table', ['class' => 'table table-hover mb-0']);
            $usersContent .= Html::beginTag('thead');
            $usersContent .= Html::beginTag('tr');
            $usersContent .= Html::tag('th', T::t('ID'));
            $usersContent .= Html::tag('th', T::t('Username'));
            $usersContent .= Html::tag('th', T::t('Email'));
            $usersContent .= Html::tag('th', T::t('Actions'), ['class' => 'text-end']);
            $usersContent .= Html::endTag('tr');
            $usersContent .= Html::endTag('thead');
            $usersContent .= Html::beginTag('tbody');
            foreach ($users as $user) {
                $usersContent .= Html::beginTag('tr');
                $usersContent .= Html::tag('td', $user['id']);
                $usersContent .= Html::tag('td', Html::encode($user['username']));
                $usersContent .= Html::tag('td', Html::encode($user['email']));
                $usersContent .= Html::beginTag('td', ['class' => 'text-end']);
                $usersContent .= Html::a(
                    Html::tag('i', '', ['class' => 'fas fa-eye']),
                    ['/admin/users/view', 'id' => $user['id']],
                    ['class' => 'btn btn-sm btn-outline-primary', 'title' => T::t('View User')]
                );
                $usersContent .= Html::endTag('td');
                $usersContent .= Html::endTag('tr');
            }
            $usersContent .= Html::endTag('tbody');
            $usersContent .= Html::endTag('table');
            $usersContent .= Html::endTag('div');
        } else {
            $usersContent .= Html::beginTag('div', ['class' => 'text-center text-muted py-4']);
            $usersContent .= Html::tag('i', '', ['class' => 'fas fa-users fa-2x mb-2']);
            $usersContent .= Html::tag('p', T::t('No users have this role.'), ['class' => 'mb-0']);
            $usersContent .= Html::endTag('div');
        }

        echo Html::beginTag('div', ['class' => 'col-12']);
            echo AdminCard::widget([
                'title' => T::t('Users with this Role') . ' (' . count($users) . ')',
                'icon' => 'fas fa-users',
                'bodyOptions' => ['class' => 'card-body p-0'],
                'content' => $usersContent,
            ]);
        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript for assign/revoke permissions
$roleName = $role->name;
$assignUrl = Url::to(['assign-permission', 'role' => $roleName]);
$revokeUrl = Url::to(['revoke-permission', 'role' => $roleName]);
$csrfToken = Yii::$app->request->csrfToken;

$js = <<<JS
$(document).on('click', '.btn-assign-permission', function(e) {
    e.preventDefault();
    var permission = $(this).data('permission');

    $.ajax({
        url: '{$assignUrl}',
        type: 'POST',
        data: {
            permission: permission,
            _csrf: '{$csrfToken}'
        },
        success: function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('An error occurred');
        }
    });
});

$(document).on('click', '.btn-revoke-permission', function(e) {
    e.preventDefault();
    var permission = $(this).data('permission');

    if (!confirm('Are you sure you want to revoke this permission?')) {
        return;
    }

    $.ajax({
        url: '{$revokeUrl}&permission=' + encodeURIComponent(permission),
        type: 'POST',
        data: {
            _csrf: '{$csrfToken}'
        },
        success: function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('An error occurred');
        }
    });
});
JS;
$this->registerJs($js);
