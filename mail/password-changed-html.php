<?php
/**
 * Password Changed Template
 *
 * Sent as confirmation when a user changes their password.
 * Uses branded layout: mail/layouts/branded.php
 *
 * Variables:
 *   - $user: User model
 */

use app\helpers\T;
use app\helpers\EmailStyleHelper;

/** @var yii\web\View $this */
/** @var app\models\User $user */

$this->title = T::t('Password Changed Successfully');
?>

<?php echo EmailStyleHelper::heading(T::t('Password Changed Successfully'), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Hello {username}!', ['username' => $user->username])); ?>

<?php echo EmailStyleHelper::text(T::t('This is a confirmation that your password has been changed successfully.')); ?>

<?php echo EmailStyleHelper::alert(T::t('Security Notice: If you did not make this change, please contact us immediately and secure your account.'), 'info'); ?>

<?php echo EmailStyleHelper::heading(T::t('Change Details:'), 4); ?>

<?php echo EmailStyleHelper::bulletList([
    T::t('Date: {date}', ['date' => date('F j, Y, g:i a')]),
    T::t('IP Address: {ip}', ['ip' => Yii::$app->request->userIP]),
]); ?>

<?php echo EmailStyleHelper::muted(T::t('If you have any concerns about your account security, please contact us immediately.')); ?>
