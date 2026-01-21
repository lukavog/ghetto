<?php
/**
 * Welcome Email Template
 *
 * Sent to new users after successful registration.
 * Uses branded layout: mail/layouts/branded.php
 *
 * Variables:
 *   - $user: User model
 */

use app\helpers\T;
use app\helpers\EmailStyleHelper;

/** @var yii\web\View $this */
/** @var app\models\User $user */

$this->title = T::t('Welcome to {siteName}!', ['siteName' => Yii::$app->name]);
$loginUrl = Yii::$app->urlManager->createAbsoluteUrl(['site/login']);
?>

<?php echo EmailStyleHelper::heading(T::t('Welcome to {siteName}!', ['siteName' => Yii::$app->name]), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Hello {username}!', ['username' => $user->username])); ?>

<?php echo EmailStyleHelper::text(T::t('Thank you for creating an account with us. We are excited to have you on board!')); ?>

<?php echo EmailStyleHelper::text(T::t('Your account has been successfully created and you can now login to access all features.')); ?>

<?php echo EmailStyleHelper::centeredButton(T::t('Login to Your Account'), $loginUrl); ?>

<?php echo EmailStyleHelper::muted(T::t('If you have any questions or need assistance, please do not hesitate to contact us.')); ?>
