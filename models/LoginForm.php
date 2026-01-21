<?php

namespace app\models;

use Yii;
use yii\base\Model;
use app\helpers\ActivityLogHelper;
use app\helpers\ConfigHelper;
use app\helpers\LoginSecurityHelper;
use app\helpers\T;

/**
 * LoginForm is the model behind the login form.
 *
 * @property-read User|null $user
 *
 */
class LoginForm extends Model
{
    public $username;
    public $password;
    public $rememberMe = true;

    private $_user = false;


    /**
     * @return array the attribute labels.
     */
    public function attributeLabels()
    {
        return [
            'username' => T::t('Username'),
            'password' => T::t('Password'),
            'rememberMe' => T::t('Remember Me'),
        ];
    }

    /**
     * @return array the validation rules.
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            // Check lockout status first (before any validation)
            if (LoginSecurityHelper::isEnabled() && LoginSecurityHelper::isLockedOut($this->username)) {
                $remainingTime = LoginSecurityHelper::getRemainingLockoutTimeFormatted($this->username);
                $this->addError($attribute, strtr(T::t('Too many failed login attempts. Please try again in {time}.'), [
                    '{time}' => $remainingTime,
                ]));
                return;
            }

            $user = $this->getUser();

            if (!$user) {
                // Log failed attempt for non-existent user
                ActivityLogHelper::logLogin(null, false, $this->username);
                $this->_checkAndLogLockout();
                $this->addError($attribute, T::t('Incorrect username or password.'));
                return;
            }

            // Check if user account is active
            if ($user->status !== User::STATUS_ACTIVE) {
                if ($user->status === User::STATUS_INACTIVE) {
                    $this->addError($attribute, T::t('Your account is inactive. Please verify your email address.'));
                } else {
                    $this->addError($attribute, T::t('Your account has been disabled.'));
                }
                return;
            }

            // Check if user has a password (OAuth-only users don't have passwords)
            if (empty($user->password_hash)) {
                $this->addError($attribute, T::t('This account uses social login. Please use your social account to sign in.'));
                return;
            }

            // Validate password
            if (!$user->validatePassword($this->password)) {
                // Log failed login attempt
                ActivityLogHelper::logLogin(null, false, $this->username);
                $this->_checkAndLogLockout();
                $this->addError($attribute, T::t('Incorrect username or password.'));
            }
        }
    }

    /**
     * Check if lockout threshold reached and log it
     */
    private function _checkAndLogLockout()
    {
        if (LoginSecurityHelper::isEnabled() && LoginSecurityHelper::isLockedOut($this->username)) {
            LoginSecurityHelper::logLockout($this->username);
        }
    }

    /**
     * Logs in a user using the provided username and password.
     * @return bool whether the user is logged in successfully
     */
    public function login()
    {
        if ($this->validate()) {
            $user = $this->getUser();

            // Get remember me duration from config
            $rememberMeDuration = $this->rememberMe
                ? ConfigHelper::getRememberMeDuration()
                : 0;

            if (Yii::$app->user->login($user, $rememberMeDuration)) {
                // Update last login timestamp and IP
                $user->updateLastLogin();

                // Log successful login
                ActivityLogHelper::logLogin($user->id, true);

                Yii::info("User logged in: {$user->username}", __METHOD__);
                return true;
            }
        }
        return false;
    }

    /**
     * Finds user by username or email
     *
     * @return User|null
     */
    public function getUser()
    {
        if ($this->_user === false) {
            // Support login with username OR email
            $this->_user = User::findByUsernameOrEmail($this->username);
        }

        return $this->_user;
    }
}
