<?php
/**
 * Email Change Verification - Plain Text Version
 */

use app\helpers\T;

/** @var app\models\User $user */
/** @var string $newEmail */
/** @var string $verifyLink */
?>
<?php echo T::t('Verify Your New Email Address'); ?>

============================================================

<?php echo T::t('Hello {username}!', ['username' => $user->username]); ?>


<?php echo T::t('You requested to change your email address. To verify your new email address, please click the link below:'); ?>


<?php echo T::t('New email address: {email}', ['email' => $newEmail]); ?>


<?php echo T::t('Verification link:'); ?>

<?php echo $verifyLink; ?>


------------------------------------------------------------
SECURITY NOTICE: <?php echo T::t('If you did not request this email change, please ignore this email. Your email address will remain unchanged.'); ?>

