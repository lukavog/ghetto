<?php

namespace app\controllers\admin;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\User;
use app\models\search\UserSearch;
use app\models\ActivityLog;
use app\helpers\AdminHelper;
use app\helpers\RbacHelper;
use app\helpers\LoginSecurityHelper;
use app\helpers\FlashHelper;
use app\helpers\T;

/**
 * UsersController implements CRUD for User model.
 */
class UsersController extends Controller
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
                            if (!RbacHelper::checkAccess('manageUsers')) {
                                throw new ForbiddenHttpException(T::t('You do not have permission to manage users.'));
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
                    'toggle-status' => ['post'],
                    'clear-lockout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all User models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Get roles for filter dropdown
        $roles = RbacHelper::getRolesForDropdown(false);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'roles' => $roles,
        ]);
    }

    /**
     * Displays a single User model.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        // Get user's roles
        $roles = (new \yii\db\Query())
            ->select(['item_name'])
            ->from('{{%auth_assignment}}')
            ->where(['user_id' => $id])
            ->column();

        // Get recent activity
        $recentActivity = ActivityLog::find()
            ->where(['user_id' => $id])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(20)
            ->all();

        return $this->render('view', [
            'model' => $model,
            'roles' => $roles,
            'recentActivity' => $recentActivity,
        ]);
    }

    /**
     * Creates a new User model.
     *
     * @return string|Response
     */
    public function actionCreate()
    {
        $model = new User(['scenario' => 'register']);

        // Get all available roles
        $roles = RbacHelper::getRolesForDropdown(true);

        $selectedRole = Yii::$app->request->post('role', 'user');

        if ($model->load(Yii::$app->request->post())) {
            $model->setPassword($model->password);
            $model->generateAuthKey();
            $model->status = User::STATUS_ACTIVE;

            if ($model->save()) {
                // Assign role
                $auth = Yii::$app->authManager;
                $role = $auth->getRole($selectedRole);
                if ($role) {
                    $auth->assign($role, $model->id);
                }

                // Log activity
                ActivityLog::log('admin.user.create', [
                    'entity_type' => 'User',
                    'entity_id' => $model->id,
                    'new_value' => ['username' => $model->username, 'email' => $model->email, 'role' => $selectedRole],
                ]);

                FlashHelper::success(T::t('User created successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'roles' => $roles,
            'selectedRole' => $selectedRole,
        ]);
    }

    /**
     * Updates an existing User model.
     *
     * @param int $id
     * @return string|Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $model->scenario = 'update';

        // Get all available roles
        $roles = RbacHelper::getRolesForDropdown(true);

        // Get current role
        $userRoles = RbacHelper::getUserRoles($id);
        $currentRole = !empty($userRoles) ? $userRoles[0] : null;

        $selectedRole = Yii::$app->request->post('role', $currentRole ?: 'user');
        $oldData = $model->attributes;

        if ($model->load(Yii::$app->request->post())) {
            // Handle password change
            if (!empty($model->password)) {
                $model->setPassword($model->password);
            }

            if ($model->save()) {
                // Update role if changed
                if ($selectedRole !== $currentRole) {
                    $auth = Yii::$app->authManager;

                    // Revoke old role
                    if ($currentRole) {
                        $oldRole = $auth->getRole($currentRole);
                        if ($oldRole) {
                            $auth->revoke($oldRole, $model->id);
                        }
                    }

                    // Assign new role
                    $newRole = $auth->getRole($selectedRole);
                    if ($newRole) {
                        $auth->assign($newRole, $model->id);
                    }
                }

                // Log activity
                ActivityLog::log('admin.user.update', [
                    'entity_type' => 'User',
                    'entity_id' => $model->id,
                    'old_value' => ['username' => $oldData['username'], 'email' => $oldData['email'], 'role' => $currentRole],
                    'new_value' => ['username' => $model->username, 'email' => $model->email, 'role' => $selectedRole],
                ]);

                FlashHelper::success(T::t('User updated successfully.'));
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'roles' => $roles,
            'selectedRole' => $selectedRole,
        ]);
    }

    /**
     * Deletes (soft delete) an existing User model.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        // Prevent self-deletion
        if ($model->id === (int)Yii::$app->user->id) {
            FlashHelper::error(T::t('You cannot delete your own account from here.'));
            return $this->redirect(['index']);
        }

        // Soft delete
        $model->status = User::STATUS_DELETED;
        $model->save(false);

        // Log activity
        ActivityLog::log('admin.user.delete', [
            'entity_type' => 'User',
            'entity_id' => $model->id,
            'old_value' => ['username' => $model->username, 'email' => $model->email],
        ]);

        FlashHelper::success(T::t('User deleted successfully.'));
        return $this->redirect(['index']);
    }

    /**
     * Toggles user status (active/inactive).
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);

        // Prevent self-deactivation
        if ($model->id === (int)Yii::$app->user->id) {
            return [
                'success' => false,
                'message' => T::t('You cannot change your own status.'),
            ];
        }

        $oldStatus = $model->status;
        $model->status = ($model->status == User::STATUS_ACTIVE) ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;
        $model->save(false);

        // Log activity
        ActivityLog::log('admin.user.toggle-status', [
            'entity_type' => 'User',
            'entity_id' => $model->id,
            'old_value' => ['status' => $oldStatus],
            'new_value' => ['status' => $model->status],
        ]);

        return [
            'success' => true,
            'message' => T::t('User status updated.'),
            'newStatus' => $model->status,
            'newStatusLabel' => $model->getStatusLabel(),
        ];
    }

    /**
     * Clears login lockout for a user.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionClearLockout($id)
    {
        $model = $this->findModel($id);

        $deletedCount = LoginSecurityHelper::clearLockout($model->username);
        $deletedByEmail = LoginSecurityHelper::clearLockout($model->email);

        // Log activity
        ActivityLog::log('admin.user.clear-lockout', [
            'entity_type' => 'User',
            'entity_id' => $model->id,
            'new_value' => [
                'username' => $model->username,
                'cleared_attempts' => $deletedCount + $deletedByEmail,
            ],
        ]);

        FlashHelper::success(T::t('Login lockout cleared for user.'));
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Get lockout status for a user (AJAX).
     *
     * @param int $id
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionLockoutStatus($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);

        $usernameStatus = LoginSecurityHelper::getLockoutStatus($model->username);
        $emailStatus = LoginSecurityHelper::getLockoutStatus($model->email);

        // Use the one with more attempts
        $status = $usernameStatus['attempts'] >= $emailStatus['attempts'] ? $usernameStatus : $emailStatus;

        return [
            'success' => true,
            'isLocked' => $status['is_locked'],
            'attempts' => $status['attempts'],
            'maxAttempts' => $status['max_attempts'],
            'remainingSeconds' => $status['remaining_seconds'],
            'remainingFormatted' => $status['remaining_formatted'],
        ];
    }

    /**
     * Finds the User model based on its primary key value.
     *
     * @param int $id
     * @return User
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = User::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(T::t('The requested user does not exist.'));
    }
}
