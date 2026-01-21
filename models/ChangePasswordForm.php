<?php

namespace app\models;

use Yii;
use yii\base\Model;
use app\helpers\EmailHelper;
use app\helpers\ConfigHelper;
use app\helpers\T;

/**
 * Change password form for authenticated users
 */
class ChangePasswordForm extends Model
{
    public $currentPassword;
    public $newPassword;
    public $newPasswordRepeat;

    /**
     * @var User
     */
    private $_user;

    /**
     * {@inheritdoc}
     */
    public function __construct($user, $config = [])
    {
        $this->_user = $user;
        parent::__construct($config);
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $minLength = ConfigHelper::getPasswordMinLength();

        $rules = [
            ['currentPassword', 'required'],
            ['currentPassword', 'validateCurrentPassword'],

            ['newPassword', 'required'],
            ['newPassword', 'string', 'min' => $minLength],
            ['newPassword', 'compare', 'compareAttribute' => 'currentPassword', 'operator' => '!=', 'message' => T::t('New password must be different from current password.')],

            ['newPasswordRepeat', 'required'],
            ['newPasswordRepeat', 'compare', 'compareAttribute' => 'newPassword', 'message' => T::t('Passwords don\'t match.')],
        ];

        // Add password validation rule only if configured
        $passwordValidationRule = $this->getPasswordValidationRules();
        if ($passwordValidationRule !== null) {
            $rules[] = $passwordValidationRule;
        }

        return $rules;
    }

    /**
     * Get password validation rules based on configuration
     *
     * @return array|null Validation rule or null
     */
    protected function getPasswordValidationRules()
    {
        $passwordConfig = Yii::$app->params['auth']['password'] ?? [];
        $patterns = [];
        $messages = [];

        if ($passwordConfig['requireUppercase'] ?? false) {
            $patterns[] = '(?=.*[A-Z])';
            $messages[] = T::t('at least one uppercase letter');
        }

        if ($passwordConfig['requireLowercase'] ?? false) {
            $patterns[] = '(?=.*[a-z])';
            $messages[] = T::t('at least one lowercase letter');
        }

        if ($passwordConfig['requireNumbers'] ?? false) {
            $patterns[] = '(?=.*\d)';
            $messages[] = T::t('at least one number');
        }

        if ($passwordConfig['requireSpecialChars'] ?? false) {
            $patterns[] = '(?=.*[@$!%*?&])';
            $messages[] = T::t('at least one special character (@$!%*?&)');
        }

        if (empty($patterns)) {
            return null;
        }

        $pattern = '/^' . implode('', $patterns) . '.+$/';
        $message = strtr(T::t('Password must contain {requirements}.'), ['{requirements}' => implode(', ', $messages)]);

        return ['newPassword', 'match', 'pattern' => $pattern, 'message' => $message];
    }

    /**
     * Validates the current password
     */
    public function validateCurrentPassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            // Check if user has a password (OAuth-only accounts don't have passwords)
            if (empty($this->_user->password_hash)) {
                $this->addError($attribute, T::t('Your account uses social login and doesn\'t have a password.'));
                return;
            }

            if (!$this->_user->validatePassword($this->currentPassword)) {
                $this->addError($attribute, T::t('Current password is incorrect.'));
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'currentPassword' => T::t('Current Password'),
            'newPassword' => T::t('New Password'),
            'newPasswordRepeat' => T::t('Repeat New Password'),
        ];
    }

    /**
     * Changes user's password.
     *
     * @return bool if password was changed.
     */
    public function changePassword()
    {
        if (!$this->validate()) {
            return false;
        }

        $this->_user->scenario = User::SCENARIO_CHANGE_PASSWORD;
        $this->_user->password = $this->newPassword;

        if ($this->_user->save(false)) {
            // Send notification email about password change
            EmailHelper::sendPasswordChanged($this->_user);

            Yii::$app->session->setFlash('success', T::t('Your password has been changed successfully.'));
            Yii::info("Password changed for user: {$this->_user->email}", __METHOD__);
            return true;
        }

        Yii::error('Failed to change password for user: ' . $this->_user->email, __METHOD__);
        $this->addError('newPassword', T::t('Failed to change password. Please try again.'));
        return false;
    }

    /**
     * Get the user model
     *
     * @return User
     */
    public function getUser()
    {
        return $this->_user;
    }
}
