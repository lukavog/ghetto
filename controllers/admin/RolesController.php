<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\rbac\Item;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\T;
use app\behaviors\FeatureAccessBehavior;

/**
 * RolesController manages RBAC roles and permissions.
 */
class RolesController extends Controller
{
    /**
     * @var string Admin layout
     */
    public $layout = 'admin';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            // Feature access check - blocks if feature is disabled
            'featureAccess' => [
                'class' => FeatureAccessBehavior::class,
            ],
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (!AdminHelper::isEnabled()) {
                                throw new ForbiddenHttpException(T::t('Admin panel is currently disabled.'));
                            }
                            if (!RbacHelper::checkAccess('manageRoles')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage roles.'));
                            }
                            return true;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'assign-permission' => ['post'],
                    'revoke-permission' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all roles and permissions.
     *
     * @return string
     */
    public function actionIndex()
    {
        $auth = Yii::$app->authManager;

        // Get all roles with their permissions count
        $roles = [];
        foreach ($auth->getRoles() as $role) {
            $permissions = $auth->getPermissionsByRole($role->name);
            $userCount = (new \yii\db\Query())
                ->from('{{%auth_assignment}}')
                ->where(['item_name' => $role->name])
                ->count();

            $roles[] = [
                'name' => $role->name,
                'description' => $role->description,
                'permissionCount' => count($permissions),
                'userCount' => $userCount,
                'createdAt' => $role->createdAt,
            ];
        }

        // Get all permissions
        $permissions = [];
        foreach ($auth->getPermissions() as $permission) {
            $permissions[] = [
                'name' => $permission->name,
                'description' => $permission->description,
                'createdAt' => $permission->createdAt,
            ];
        }

        return $this->render('index', [
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Displays a single role with its permissions.
     *
     * @param string $name
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($name)
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($name);

        if (!$role) {
            throw new NotFoundHttpException(T::t('The requested role does not exist.'));
        }

        // Get assigned permissions
        $assignedPermissions = $auth->getPermissionsByRole($name);

        // Get all permissions for assignment dropdown
        $allPermissions = $auth->getPermissions();
        $availablePermissions = [];
        foreach ($allPermissions as $permission) {
            if (!isset($assignedPermissions[$permission->name])) {
                $availablePermissions[$permission->name] = $permission->name . ($permission->description ? ' - ' . $permission->description : '');
            }
        }

        // Get users with this role
        $users = (new \yii\db\Query())
            ->select(['u.id', 'u.username', 'u.email'])
            ->from('{{%auth_assignment}} aa')
            ->innerJoin('{{%user}} u', 'aa.user_id = u.id')
            ->where(['aa.item_name' => $name])
            ->all();

        return $this->render('view', [
            'role' => $role,
            'assignedPermissions' => $assignedPermissions,
            'availablePermissions' => $availablePermissions,
            'users' => $users,
        ]);
    }

    /**
     * Creates a new role.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $auth = Yii::$app->authManager;

        if (Yii::$app->request->isPost) {
            $name = Yii::$app->request->post('name');
            $description = Yii::$app->request->post('description', '');

            // Validate
            if (empty($name)) {
                Yii::$app->session->setFlash('error', T::t('Role name is required.'));
                return $this->render('create');
            }

            // Check if exists
            if ($auth->getRole($name)) {
                Yii::$app->session->setFlash('error', T::t('A role with this name already exists.'));
                return $this->render('create', ['name' => $name, 'description' => $description]);
            }

            // Create role
            $role = $auth->createRole($name);
            $role->description = $description;

            if ($auth->add($role)) {
                ActivityLog::log('admin.role.create', [
                    'entity_type' => 'Role',
                    'new_value' => ['name' => $name, 'description' => $description],
                ]);

                Yii::$app->session->setFlash('success', T::t('Role created successfully.'));
                return $this->redirect(['view', 'name' => $name]);
            }

            Yii::$app->session->setFlash('error', T::t('Failed to create role.'));
        }

        return $this->render('create');
    }

    /**
     * Updates an existing role.
     *
     * @param string $name
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($name)
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($name);

        if (!$role) {
            throw new NotFoundHttpException(T::t('The requested role does not exist.'));
        }

        if (Yii::$app->request->isPost) {
            $newDescription = Yii::$app->request->post('description', '');
            $oldDescription = $role->description;

            $role->description = $newDescription;

            if ($auth->update($name, $role)) {
                ActivityLog::log('admin.role.update', [
                    'entity_type' => 'Role',
                    'old_value' => ['name' => $name, 'description' => $oldDescription],
                    'new_value' => ['name' => $name, 'description' => $newDescription],
                ]);

                Yii::$app->session->setFlash('success', T::t('Role updated successfully.'));
                return $this->redirect(['view', 'name' => $name]);
            }

            Yii::$app->session->setFlash('error', T::t('Failed to update role.'));
        }

        return $this->render('update', [
            'role' => $role,
        ]);
    }

    /**
     * Deletes a role.
     *
     * @param string $name
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($name)
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($name);

        if (!$role) {
            throw new NotFoundHttpException(T::t('The requested role does not exist.'));
        }

        // Check if role has users
        $userCount = (new \yii\db\Query())
            ->from('{{%auth_assignment}}')
            ->where(['item_name' => $name])
            ->count();

        if ($userCount > 0) {
            Yii::$app->session->setFlash('error', T::t('Cannot delete role with assigned users. Remove users first.'));
            return $this->redirect(['view', 'name' => $name]);
        }

        if ($auth->remove($role)) {
            ActivityLog::log('admin.role.delete', [
                'entity_type' => 'Role',
                'old_value' => ['name' => $name, 'description' => $role->description],
            ]);

            Yii::$app->session->setFlash('success', T::t('Role deleted successfully.'));
        } else {
            Yii::$app->session->setFlash('error', T::t('Failed to delete role.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * Assigns a permission to a role.
     *
     * @param string $role
     * @return Response
     */
    public function actionAssignPermission($role)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $auth = Yii::$app->authManager;
        $roleItem = $auth->getRole($role);

        if (!$roleItem) {
            return ['success' => false, 'message' => T::t('Role not found.')];
        }

        $permissionName = Yii::$app->request->post('permission');
        $permission = $auth->getPermission($permissionName);

        if (!$permission) {
            return ['success' => false, 'message' => T::t('Permission not found.')];
        }

        try {
            $auth->addChild($roleItem, $permission);

            ActivityLog::log('admin.role.assign-permission', [
                'entity_type' => 'Role',
                'new_value' => ['role' => $role, 'permission' => $permissionName],
            ]);

            return ['success' => true, 'message' => T::t('Permission assigned successfully.')];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => T::t('Failed to assign permission.')];
        }
    }

    /**
     * Revokes a permission from a role.
     *
     * @param string $role
     * @param string $permission
     * @return Response
     */
    public function actionRevokePermission($role, $permission)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $auth = Yii::$app->authManager;
        $roleItem = $auth->getRole($role);

        if (!$roleItem) {
            return ['success' => false, 'message' => T::t('Role not found.')];
        }

        $permissionItem = $auth->getPermission($permission);

        if (!$permissionItem) {
            return ['success' => false, 'message' => T::t('Permission not found.')];
        }

        try {
            $auth->removeChild($roleItem, $permissionItem);

            ActivityLog::log('admin.role.revoke-permission', [
                'entity_type' => 'Role',
                'old_value' => ['role' => $role, 'permission' => $permission],
            ]);

            return ['success' => true, 'message' => T::t('Permission revoked successfully.')];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => T::t('Failed to revoke permission.')];
        }
    }

    /**
     * Creates a new permission.
     *
     * @return string|Response
     */
    public function actionCreatePermission()
    {
        $auth = Yii::$app->authManager;

        if (Yii::$app->request->isPost) {
            $name = Yii::$app->request->post('name');
            $description = Yii::$app->request->post('description', '');

            if (empty($name)) {
                Yii::$app->session->setFlash('error', T::t('Permission name is required.'));
                return $this->render('create-permission');
            }

            if ($auth->getPermission($name)) {
                Yii::$app->session->setFlash('error', T::t('A permission with this name already exists.'));
                return $this->render('create-permission', ['name' => $name, 'description' => $description]);
            }

            $permission = $auth->createPermission($name);
            $permission->description = $description;

            if ($auth->add($permission)) {
                ActivityLog::log('admin.permission.create', [
                    'entity_type' => 'Permission',
                    'new_value' => ['name' => $name, 'description' => $description],
                ]);

                Yii::$app->session->setFlash('success', T::t('Permission created successfully.'));
                return $this->redirect(['index']);
            }

            Yii::$app->session->setFlash('error', T::t('Failed to create permission.'));
        }

        return $this->render('create-permission');
    }

    /**
     * Deletes a permission.
     *
     * @param string $name
     * @return Response
     */
    public function actionDeletePermission($name)
    {
        $auth = Yii::$app->authManager;
        $permission = $auth->getPermission($name);

        if (!$permission) {
            Yii::$app->session->setFlash('error', T::t('Permission not found.'));
            return $this->redirect(['index']);
        }

        if ($auth->remove($permission)) {
            ActivityLog::log('admin.permission.delete', [
                'entity_type' => 'Permission',
                'old_value' => ['name' => $name, 'description' => $permission->description],
            ]);

            Yii::$app->session->setFlash('success', T::t('Permission deleted successfully.'));
        } else {
            Yii::$app->session->setFlash('error', T::t('Failed to delete permission.'));
        }

        return $this->redirect(['index']);
    }
}
