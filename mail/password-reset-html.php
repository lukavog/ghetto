<?php
/**
 * Password Reset Template
 *
 * Sent when a user requests to reset their password.
 * Uses branded layout: mail/layouts/branded.php
 *
 * Variables:
 *   - $user: User model
 *   - $resetLink: Password reset URL
 *   - $expireMinutes: Link expiration time in minutes
 */

use app\helpers\T;
use app\helpers\EmailStyleHelper;

/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var string $resetLink */
/** @var int $expireMinutes */

$this->title = T::t('Reset Your Password');
?>

<?php echo EmailStyleHelper::heading(T::t('Reset Your Password'), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Hello {username}!', ['username' => $user->username])); ?>

<?php echo EmailStyleHelper::text(T::t('We received a request to reset your password. Click the button below to create a new password:')); ?>

<?php echo EmailStyleHelper::centeredButton(T::t('Reset Password'), $resetLink, 'danger'); ?>

<?php echo EmailStyleHelper::muted(T::t('If the button above does not work, copy and paste the following link into your browser:')); ?>

<?php echo EmailStyleHelper::paragraph(EmailStyleHelper::link($resetLink, $resetLink), ['style' => 'word-break: break-all;']); ?>

<?php echo EmailStyleHelper::alert(T::t('Important: This link will expire in {minutes} minutes for security reasons.', ['minutes' => $expireMinutes]), 'warning'); ?>

<?php echo EmailStyleHelper::muted(T::t('If you did not request a password reset, please ignore this email. Your password will remain unchanged.')); ?>
