<?php

namespace app\models;

use Yii;
use yii\base\Model;
use app\helpers\ConfigHelper;
use app\helpers\T;
use app\helpers\FlashHelper;

/**
 * SubscribeForm is the model behind the newsletter subscription form.
 */
class SubscribeForm extends Model
{
    public $email;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            // Email is required
            ['email', 'required'],

            // Email validation
            ['email', 'email'],

            // String length
            ['email', 'string', 'max' => 255],

            // Trim whitespace
            ['email', 'trim'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'email' => T::t('Email Address'),
        ];
    }

    /**
     * Subscribes the user to the newsletter
     *
     * @return bool whether the subscription was successful
     */
    public function subscribe()
    {
        if (!$this->validate()) {
            return false;
        }

        // Check if subscriber already exists
        $existingSubscriber = Subscriber::findByEmail($this->email);

        if ($existingSubscriber) {
            // Handle existing subscriber based on status
            if ($existingSubscriber->status == Subscriber::STATUS_ACTIVE) {
                // Already subscribed and active
                $this->addError('email', T::t('This email address is already subscribed.'));
                FlashHelper::warning(T::t('This email address is already subscribed.'));
                return false;
            } elseif ($existingSubscriber->status == Subscriber::STATUS_PENDING) {
                // Resend verification email
                $existingSubscriber->generateVerificationToken();
                if ($existingSubscriber->save()) {
                    if ($this->sendVerificationEmail($existingSubscriber)) {
                        FlashHelper::success(T::t('Please check your email to verify your subscription.'));
                        return true;
                    } else {
                        Yii::error('Failed to resend verification email to: ' . $this->email, __METHOD__);
                        FlashHelper::error(T::t('There was an error sending the verification email. Please try again later.'));
                        return false;
                    }
                }
                Yii::error('Failed to save subscriber when resending verification: ' . $this->email, __METHOD__);
                FlashHelper::error(T::t('There was an error processing your subscription. Please try again later.'));
                return false;
            } elseif ($existingSubscriber->status == Subscriber::STATUS_UNSUBSCRIBED) {
                // Reactivate subscription
                if ($existingSubscriber->resubscribe() && $this->sendVerificationEmail($existingSubscriber)) {
                    FlashHelper::success(T::t('Please check your email to verify your subscription.'));
                    return true;
                } else {
                    Yii::error('Failed to reactivate subscription for: ' . $this->email, __METHOD__);
                    FlashHelper::error(T::t('There was an error processing your subscription. Please try again later.'));
                    return false;
                }
            }
        }

        // Create new subscriber
        $subscriber = new Subscriber();
        $subscriber->email = $this->email;
        $subscriber->status = Subscriber::STATUS_PENDING;
        $subscriber->generateVerificationToken();

        if ($subscriber->save()) {
            if ($this->sendVerificationEmail($subscriber)) {
                FlashHelper::success(T::t('Thank you for subscribing! Please check your email to verify your subscription.'));
                return true;
            } else {
                Yii::error('Failed to send verification email for new subscriber: ' . $this->email, __METHOD__);
                FlashHelper::error(T::t('There was an error sending the verification email. Please try again later.'));
                return false;
            }
        } else {
            // Transfer model errors to form
            foreach ($subscriber->errors as $attribute => $errors) {
                foreach ($errors as $error) {
                    $this->addError('email', $error);
                }
            }
            Yii::error('Failed to save new subscriber: ' . $this->email . ' - Errors: ' . json_encode($subscriber->errors), __METHOD__);
            FlashHelper::error(T::t('There was an error processing your subscription. Please try again later.'));
            return false;
        }
    }

    /**
     * Sends verification email to subscriber
     *
     * @param Subscriber $subscriber
     * @return bool whether the email was sent
     */
    protected function sendVerificationEmail($subscriber)
    {
        // Get email configuration
        $config = Yii::$app->params['newsletter']['email'] ?? [];
        $fromEmail = $config['fromEmail'] ?? ConfigHelper::getEmailFromAddress();
        $fromName = $config['fromName'] ?? ConfigHelper::getEmailFromName();
        $subject = $config['verificationSubject'] ?? T::t('Confirm your subscription');

        // Generate verification URL
        $verifyUrl = Yii::$app->urlManager->createAbsoluteUrl([
            'site/verify-subscription',
            'token' => $subscriber->verification_token
        ]);

        try {
            return Yii::$app->mailer->compose(
                ['html' => 'newsletter-verification', 'text' => 'newsletter-verification-text'],
                [
                    'subscriber' => $subscriber,
                    'verifyUrl' => $verifyUrl,
                ]
            )
            ->setFrom([$fromEmail => $fromName])
            ->setTo($subscriber->email)
            ->setSubject($subject)
            ->send();
        } catch (\Exception $e) {
            Yii::error('Failed to send verification email: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }
}
