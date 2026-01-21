<?php

namespace app\models;

use Yii;
use yii\base\Model;
use app\helpers\EmailHelper;
use app\helpers\ConfigHelper;
use app\helpers\T;

/**
 * Password reset request form
 */
class PasswordResetRequestForm extends Model
{
    public $email;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'email'],
            ['email', 'exist',
                'targetClass' => '\app\models\User',
                'filter' => ['status' => User::STATUS_ACTIVE],
                'message' => T::t('There is no user with this email address.')
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'email' => T::t('Email'),
        ];
    }

    /**
     * Sends an email with a link, for resetting the password.
     *
     * @return bool whether the email was send
     */
    public function sendEmail()
    {
        if (!$this->validate()) {
            return false;
        }

        // Check rate limit
        if (!EmailHelper::checkRateLimit('password_reset', $this->email)) {
            $maxRequests = ConfigHelper::getMaxPasswordResetRequests();
            $this->addError('email', strtr(T::t('You have reached the maximum number of password reset requests ({max}) for today. Please try again tomorrow.'), ['{max}' => $maxRequests]));
            return false;
        }

        $user = User::findOne([
            'status' => User::STATUS_ACTIVE,
            'email' => $this->email,
        ]);

        if (!$user) {
            // For security reasons, don't reveal whether the user exists
            // But still return true to prevent user enumeration
            Yii::$app->session->setFlash('success', T::t('If an account with that email exists, a password reset link has been sent.'));
            return true;
        }

        // Check if user has OAuth-only account (no password)
        if (empty($user->password_hash)) {
            $this->addError('email', T::t('This account uses social login. Please use your social account to sign in.'));
            return false;
        }

        // Generate password reset token
        try {
            $user->generatePasswordResetToken();
            if (!$user->save(false)) {
                throw new \Exception('Failed to save password reset token');
            }

            // Send password reset email
            if (EmailHelper::sendPasswordReset($user)) {
                EmailHelper::markAsSent('password_reset', $this->email);
                Yii::$app->session->setFlash('success', T::t('A password reset link has been sent to your email address.'));
                Yii::info("Password reset requested for: {$user->email}", __METHOD__);
                return true;
            } else {
                throw new \Exception('Failed to send password reset email');
            }
        } catch (\Exception $e) {
            Yii::error('Password reset request failed: ' . $e->getMessage(), __METHOD__);
            $this->addError('email', T::t('Unable to send password reset email. Please try again later.'));
            return false;
        }
    }

    /**
     * Check if feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['passwordReset'] ?? false;
    }
}
