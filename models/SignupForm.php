<?php

namespace app\models;

use Yii;
use yii\base\Model;
use app\helpers\EmailHelper;
use app\helpers\RbacHelper;
use app\helpers\ConfigHelper;
use app\helpers\T;

/**
 * Signup form
 */
class SignupForm extends Model
{
    public $username;
    public $email;
    public $password;
    public $password_repeat;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $minLength = ConfigHelper::getPasswordMinLength();

        $rules = [
            ['username', 'trim'],
            ['username', 'required'],
            ['username', 'unique', 'targetClass' => '\app\models\User', 'message' => T::t('This username has already been taken.')],
            ['username', 'string', 'min' => 3, 'max' => 255],
            ['username', 'match', 'pattern' => '/^[a-zA-Z0-9_-]+$/', 'message' => T::t('Username can only contain letters, numbers, underscores and hyphens.')],

            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'email'],
            ['email', 'string', 'max' => 255],
            ['email', 'unique', 'targetClass' => '\app\models\User', 'message' => T::t('This email address has already been taken.')],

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
            'username' => T::t('Username'),
            'email' => T::t('Email'),
            'password' => T::t('Password'),
            'password_repeat' => T::t('Repeat Password'),
        ];
    }

    /**
     * Signs user up.
     *
     * @return User|null the saved model or null if saving fails
     */
    public function signup()
    {
        if (!$this->validate()) {
            return null;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $user = new User();
            $user->scenario = User::SCENARIO_REGISTER;
            $user->username = $this->username;
            $user->email = $this->email;
            $user->password = $this->password;

            // Set status based on email verification requirement
            $requireVerification = Yii::$app->params['features']['emailVerification'] ?? false;
            $verificationRequired = ConfigHelper::isEmailVerificationRequired();

            if ($requireVerification && $verificationRequired) {
                $user->status = User::STATUS_INACTIVE;
                $user->generateEmailVerificationToken();
            } else {
                $user->status = User::STATUS_ACTIVE;
            }

            if (!$user->save()) {
                throw new \Exception('Failed to save user: ' . json_encode($user->errors));
            }

            // Assign default role
            $defaultRole = Yii::$app->params['rbac']['defaultRole'] ?? 'user';
            if (RbacHelper::isEnabled()) {
                RbacHelper::assignRole($defaultRole, $user->id);
            }

            $transaction->commit();

            // Send emails (after commit to ensure user exists)
            if ($requireVerification && $verificationRequired) {
                EmailHelper::sendEmailVerification($user);
                Yii::$app->session->setFlash('success', T::t('Please check your email to verify your account.'));
            } else {
                if (ConfigHelper::shouldSendWelcomeEmail()) {
                    EmailHelper::sendWelcome($user);
                }
                Yii::$app->session->setFlash('success', T::t('Registration successful! You can now log in.'));
            }

            Yii::info("New user registered: {$user->username} ({$user->email})", __METHOD__);
            return $user;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Signup failed: ' . $e->getMessage(), __METHOD__);
            $this->addError('username', T::t('An error occurred during registration. Please try again.'));
            return null;
        }
    }

    /**
     * Check if feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['userRegistration'] ?? false;
    }
}
