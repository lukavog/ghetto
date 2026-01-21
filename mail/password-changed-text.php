<?php
/**
 * Password Changed - Plain Text Version
 */

use app\helpers\T;

/** @var app\models\User $user */
?>
<?php echo T::t('Password Changed Successfully'); ?>

============================================================

<?php echo T::t('Hello {username}!', ['username' => $user->username]); ?>


<?php echo T::t('This is a confirmation that your password has been changed successfully.'); ?>


SECURITY NOTICE: <?php echo T::t('If you did not make this change, please contact us immediately and secure your account.'); ?>


<?php echo T::t('Change Details:'); ?>

- <?php echo T::t('Date: {date}', ['date' => date('F j, Y, g:i a')]); ?>

- <?php echo T::t('IP Address: {ip}', ['ip' => Yii::$app->request->userIP]); ?>


------------------------------------------------------------
<?php echo T::t('If you have any concerns about your account security, please contact us immediately.'); ?>

