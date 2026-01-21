<?php

namespace app\models;

use Yii;
use yii\base\Model;
use app\helpers\ConfigHelper;
use app\helpers\T;
use app\helpers\FlashHelper;

/**
 * ContactForm is the model behind the contact form.
 */
class ContactForm extends Model
{
    public $name;
    public $email;
    public $subject;
    public $body;
    public $verifyCode;


    /**
     * @return array the validation rules.
     */
    public function rules()
    {
        return [
            // name, email, subject and body are required
            [['name', 'email', 'subject', 'body'], 'required'],
            // email has to be a valid email address
            ['email', 'email'],
            // verifyCode needs to be entered correctly
            ['verifyCode', 'captcha'],
        ];
    }

    /**
     * @return array customized attribute labels
     */
    public function attributeLabels()
    {
        return [
            'name' => T::t('Name'),
            'email' => T::t('Email'),
            'subject' => T::t('Subject'),
            'body' => T::t('Body'),
            'verifyCode' => T::t('Verification Code'),
        ];
    }

    /**
     * Sends an email to the specified email address using the information collected by this model.
     * @param string $email the target email address
     * @return bool whether the model passes validation
     */
    public function contact($email)
    {
        if ($this->validate()) {
            try {
                $sent = Yii::$app->mailer->compose()
                    ->setTo($email)
                    ->setFrom([ConfigHelper::getEmailFromAddress() => ConfigHelper::getEmailFromName()])
                    ->setReplyTo([$this->email => $this->name])
                    ->setSubject($this->subject)
                    ->setTextBody($this->body)
                    ->send();

                if ($sent) {
                    FlashHelper::success(T::t('Thank you for contacting us. We will respond to you as soon as possible.'));
                    return true;
                } else {
                    Yii::error('Failed to send contact form email to: ' . $email, __METHOD__);
                    FlashHelper::error(T::t('There was an error sending your message. Please try again later.'));
                    return false;
                }
            } catch (\Exception $e) {
                Yii::error('Exception sending contact form email: ' . $e->getMessage(), __METHOD__);
                FlashHelper::error(T::t('There was an error sending your message. Please try again later.'));
                return false;
            }
        }
        return false;
    }
}
