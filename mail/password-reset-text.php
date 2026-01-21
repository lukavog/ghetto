<?php
/**
 * Password Reset - Plain Text Version
 */

use app\helpers\T;

/** @var app\models\User $user */
/** @var string $resetLink */
/** @var int $expireMinutes */
?>
<?php echo T::t('Reset Your Password'); ?>

============================================================

<?php echo T::t('Hello {username}!', ['username' => $user->username]); ?>


<?php echo T::t('We received a request to reset your password. Click the link below to create a new password:'); ?>


<?php echo $resetLink; ?>


IMPORTANT: <?php echo T::t('This link will expire in {minutes} minutes for security reasons.', ['minutes' => $expireMinutes]); ?>


------------------------------------------------------------
<?php echo T::t('If you did not request a password reset, please ignore this email. Your password will remain unchanged.'); ?>

