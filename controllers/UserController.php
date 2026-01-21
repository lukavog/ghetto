<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\User;
use app\models\ChangePasswordForm;
use app\models\ActivityLog;
use app\helpers\T;
use app\helpers\ConfigHelper;
use app\helpers\FlashHelper;
use app\helpers\FileHelper;
use app\helpers\VariableHelper;
use app\models\Variable;
use yii\web\UploadedFile;

/**
 * UserController handles user profile and settings pages.
 *
 * These pages are available to all authenticated users and use the main site layout.
 */
class UserController extends Controller
{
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
                        'roles' => ['@'], // Only authenticated users
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'update-profile' => ['post'],
                    'change-password' => ['post'],
                    'update-preferences' => ['post'],
                    'update-variables' => ['post'],
                    'delete-account' => ['post'],
                    'upload-avatar' => ['post'],
                    'remove-avatar' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Displays and handles user profile page.
     *
     * @return string|\yii\web\Response
     */
    public function actionProfile()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        if (Yii::$app->request->isPost) {
            return $this->handleProfileUpdate($user);
        }

        return $this->render('profile', [
            'model' => $user,
        ]);
    }

    /**
     * Handles profile update via AJAX.
     *
     * @param User $user
     * @return \yii\web\Response
     */
    protected function handleProfileUpdate($user)
    {
        $user->scenario = User::SCENARIO_UPDATE;

        $oldEmail = $user->email;
        $oldUsername = $user->username;

        if ($user->load(Yii::$app->request->post())) {
            // Check if username change is allowed
            $allowUsernameChange = ConfigHelper::getBool('allow_username_change', false);
            if (!$allowUsernameChange && $user->username !== $oldUsername) {
                $user->username = $oldUsername;
                FlashHelper::warning(T::t('Username change is not allowed.'));
            }

            // Check if email change requires verification
            $emailChanged = $user->email !== $oldEmail;
            $emailChangeRequiresVerification = ConfigHelper::getBool('email_change_requires_verification', true);

            if ($emailChanged && $emailChangeRequiresVerification) {
                // For now, just save the email. Full verification flow can be implemented later.
                // TODO: Implement email change verification workflow
            }

            if ($user->save()) {
                ActivityLog::log('user.profile.update', [
                    'entity_type' => 'User',
                    'entity_id' => $user->id,
                    'old_value' => ['username' => $oldUsername, 'email' => $oldEmail],
                    'new_value' => ['username' => $user->username, 'email' => $user->email],
                ]);

                FlashHelper::success(T::t('Profile updated successfully.'));
            } else {
                FlashHelper::error(T::t('Failed to update profile.'));
            }
        }

        return $this->redirect(['profile']);
    }

    /**
     * Displays and handles user settings page.
     *
     * @param string $tab Active tab (account, preferences, privacy)
     * @return string
     */
    public function actionSettings($tab = 'account')
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $passwordForm = new ChangePasswordForm($user);

        // Get user preferences (theme, language)
        $preferences = [
            'theme' => Yii::$app->request->cookies->getValue('theme-preference', 'system'),
            'language' => Yii::$app->language,
        ];

        return $this->render('settings', [
            'model' => $user,
            'passwordForm' => $passwordForm,
            'preferences' => $preferences,
            'activeTab' => $tab,
        ]);
    }

    /**
     * Handles password change via POST.
     *
     * @return \yii\web\Response
     */
    public function actionChangePassword()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $form = new ChangePasswordForm($user);

        if ($form->load(Yii::$app->request->post()) && $form->changePassword()) {
            ActivityLog::log('user.password.change', [
                'entity_type' => 'User',
                'entity_id' => $user->id,
            ]);
            // Flash message is set in changePassword() method
        } else {
            $errors = $form->getFirstErrors();
            if (!empty($errors)) {
                FlashHelper::error(array_values($errors)[0]);
            }
        }

        return $this->redirect(['settings', 'tab' => 'account']);
    }

    /**
     * Handles preferences update via POST.
     *
     * @return \yii\web\Response
     */
    public function actionUpdatePreferences()
    {
        $theme = Yii::$app->request->post('theme', 'system');
        $language = Yii::$app->request->post('language', 'en');

        // Theme is handled via JavaScript/cookies
        // Language preference can be stored in session or user profile
        // Note: We don't log activity for ephemeral preferences (cookies/session)
        // as they are not persisted to the database

        FlashHelper::success(T::t('Preferences updated successfully.'));

        return $this->redirect(['settings', 'tab' => 'preferences']);
    }

    /**
     * Handles account deletion via POST.
     *
     * @return \yii\web\Response
     * @throws ForbiddenHttpException
     */
    public function actionDeleteAccount()
    {
        // Check if account deletion is allowed
        if (!ConfigHelper::getBool('allow_account_deletion', true)) {
            throw new ForbiddenHttpException(T::t('Account deletion is not allowed.'));
        }

        /** @var User $user */
        $user = Yii::$app->user->identity;

        // Verify password if required
        $deletionRequiresPassword = ConfigHelper::getBool('deletion_requires_password', true);
        if ($deletionRequiresPassword) {
            $password = Yii::$app->request->post('password');
            if (!$user->validatePassword($password)) {
                FlashHelper::error(T::t('Incorrect password.'));
                return $this->redirect(['settings', 'tab' => 'privacy']);
            }
        }

        // Soft delete - set status to deleted
        $user->status = User::STATUS_DELETED;

        if ($user->save(false)) {
            ActivityLog::log('user.account.delete', [
                'entity_type' => 'User',
                'entity_id' => $user->id,
            ]);

            Yii::$app->user->logout();
            FlashHelper::success(T::t('Your account has been deleted.'));

            return $this->goHome();
        }

        FlashHelper::error(T::t('Failed to delete account.'));
        return $this->redirect(['settings', 'tab' => 'privacy']);
    }

    /**
     * Updates user's custom variables via POST.
     *
     * @return \yii\web\Response
     * @throws ForbiddenHttpException
     */
    public function actionUpdateVariables()
    {
        if (!VariableHelper::isEnabled()) {
            throw new ForbiddenHttpException(T::t('Custom fields are not enabled.'));
        }

        $userId = Yii::$app->user->id;
        $postData = Yii::$app->request->post();

        // Get editable variables for the user
        $editableVariables = VariableHelper::getEditableVariables(Variable::ENTITY_USER, null, true);

        $updated = 0;
        $oldValues = [];
        $newValues = [];

        foreach ($editableVariables as $variable) {
            $key = 'var_' . $variable->variable_key;
            $oldValue = VariableHelper::getUser($variable->variable_key);

            // Determine the new value based on data type
            if ($variable->data_type === Variable::TYPE_BOOLEAN) {
                // Checkbox not sent if unchecked
                $value = isset($postData[$key]) && $postData[$key] ? true : false;
            } elseif ($variable->data_type === Variable::TYPE_MULTISELECT) {
                // Array of values
                $value = $postData[$key] ?? [];
            } else {
                // Only process if the key exists in post data
                if (!array_key_exists($key, $postData)) {
                    continue;
                }
                $value = $postData[$key];
            }

            // Skip if value hasn't changed
            if ($value === $oldValue) {
                continue;
            }

            if (VariableHelper::setUser($variable->variable_key, $value)) {
                $updated++;
                $oldValues[$variable->variable_key] = $oldValue;
                $newValues[$variable->variable_key] = $value;
            }
        }

        if ($updated > 0) {
            ActivityLog::log('user.variables.update', [
                'entity_type' => 'User',
                'entity_id' => $userId,
                'old_value' => $oldValues,
                'new_value' => $newValues,
            ]);
            FlashHelper::success(T::t('Custom fields updated successfully.'));
        } else {
            FlashHelper::info(T::t('No changes were made.'));
        }

        return $this->redirect(['settings', 'tab' => 'custom']);
    }

    /**
     * Handles avatar upload via POST.
     *
     * @return \yii\web\Response
     */
    public function actionUploadAvatar()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $uploadedFile = UploadedFile::getInstanceByName('avatar');

        if (!$uploadedFile) {
            FlashHelper::error(T::t('No file was uploaded.'));
            return $this->redirect(['settings', 'tab' => 'account']);
        }

        // Validate image
        $validation = FileHelper::validateImage($uploadedFile, [
            'minWidth' => 50,
            'minHeight' => 50,
            'maxWidth' => 2000,
            'maxHeight' => 2000,
        ]);

        if ($validation !== true) {
            FlashHelper::error($validation);
            return $this->redirect(['settings', 'tab' => 'account']);
        }

        if ($user->setAvatar($uploadedFile)) {
            ActivityLog::log('user.avatar.upload', [
                'entity_type' => 'User',
                'entity_id' => $user->id,
            ]);
            FlashHelper::success(T::t('Avatar updated successfully.'));
        } else {
            FlashHelper::error(T::t('Failed to upload avatar.'));
        }

        return $this->redirect(['settings', 'tab' => 'account']);
    }

    /**
     * Handles avatar removal via POST.
     *
     * @return \yii\web\Response
     */
    public function actionRemoveAvatar()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        if ($user->removeAvatar()) {
            ActivityLog::log('user.avatar.remove', [
                'entity_type' => 'User',
                'entity_id' => $user->id,
            ]);
            FlashHelper::success(T::t('Avatar removed successfully.'));
        } else {
            FlashHelper::error(T::t('Failed to remove avatar.'));
        }

        return $this->redirect(['settings', 'tab' => 'account']);
    }
}
