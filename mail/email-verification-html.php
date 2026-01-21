<?php
/**
 * Email Verification Template
 *
 * Sent to users who need to verify their email address.
 * Uses branded layout: mail/layouts/branded.php
 *
 * Variables:
 *   - $user: User model
 *   - $verifyLink: Verification URL
 */

use app\helpers\T;
use app\helpers\EmailStyleHelper;

/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var string $verifyLink */

$this->title = T::t('Verify Your Email Address');
$expireHours = Yii::$app->params['auth']['tokens']['emailVerification'] / 3600;
?>

<?php echo EmailStyleHelper::heading(T::t('Welcome, {username}!', ['username' => $user->username]), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Thank you for signing up. Please verify your email address to activate your account.')); ?>

<?php echo EmailStyleHelper::text(T::t('Click the button below to verify your email:')); ?>

<?php echo EmailStyleHelper::centeredButton(T::t('Verify Email Address'), $verifyLink); ?>

<?php echo EmailStyleHelper::muted(T::t('If the button above does not work, copy and paste the following link into your browser:')); ?>

<?php echo EmailStyleHelper::paragraph(EmailStyleHelper::link($verifyLink, $verifyLink), ['style' => 'word-break: break-all;']); ?>

<?php echo EmailStyleHelper::muted(T::t('This link will expire in {hours} hours.', ['hours' => $expireHours])); ?>

<?php echo EmailStyleHelper::muted(T::t('If you did not create an account, please ignore this email.')); ?>
