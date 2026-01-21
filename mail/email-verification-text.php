<?php
/**
 * Email Verification - Plain Text Version
 */

use app\helpers\T;

/** @var app\models\User $user */
/** @var string $verifyLink */

$expireHours = Yii::$app->params['auth']['tokens']['emailVerification'] / 3600;
?>
<?php echo T::t('Verify Your Email Address'); ?>

============================================================

<?php echo T::t('Welcome, {username}!', ['username' => $user->username]); ?>


<?php echo T::t('Thank you for signing up. Please verify your email address to activate your account.'); ?>


<?php echo T::t('Click the link below to verify your email:'); ?>

<?php echo $verifyLink; ?>


<?php echo T::t('This link will expire in {hours} hours.', ['hours' => $expireHours]); ?>


------------------------------------------------------------
<?php echo T::t('If you did not create an account, please ignore this email.'); ?>

