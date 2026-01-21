<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\base\InvalidArgumentException;
use app\helpers\EmailHelper;
use app\helpers\ConfigHelper;
use app\helpers\T;

/**
 * Password reset form
 */
class ResetPasswordForm extends Model
{
    public $password;
    public $password_repeat;

    /**
     * @var \app\models\User
     */
    private $_user;

    /**
     * Creates a form model given a token.
     *
     * @param string $token
     * @param array $config name-value pairs that will be used to initialize the object properties
     * @throws \yii\base\InvalidArgumentException if token is empty or not valid
     */
    public function __construct($token, $config = [])
    {
        if (empty($token) || !is_string($token)) {
            throw new InvalidArgumentException(T::t('Password reset token cannot be blank.'));
        }

        $this->_user = User::findByPasswordResetToken($token);
        if (!$this->_user) {
            throw new InvalidArgumentException(T::t('Invalid or expired password reset token.'));
        }

        parent::__construct($config);
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $minLength = ConfigHelper::getPasswordMinLength();

        $rules = [
            ['password', 'required'],
            ['password', 'string', 'min' => $minLength],

            ['password_repeat', 'required'],
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'message' => T::t('Passwords don\'t match.')],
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

        return ['password', 'match', 'pattern' => $pattern, 'message' => $message];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'password' => T::t('New Password'),
            'password_repeat' => T::t('Repeat Password'),
        ];
    }

    /**
     * Resets password.
     *
     * @return bool if password was reset.
     */
    public function resetPassword()
    {
        if (!$this->validate()) {
            return false;
        }

        $user = $this->_user;
        $user->scenario = User::SCENARIO_CHANGE_PASSWORD;
        $user->password = $this->password;
        $user->removePasswordResetToken();

        if ($user->save(false)) {
            // Send notification email about password change
            EmailHelper::sendPasswordChanged($user);

            Yii::$app->session->setFlash('success', T::t('Your password has been reset successfully. You can now log in with your new password.'));
            Yii::info("Password reset for user: {$user->email}", __METHOD__);
            return true;
        }

        Yii::error('Failed to reset password for user: ' . $user->email, __METHOD__);
        return false;
    }
}
