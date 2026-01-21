<?php
/**
 * OAuth Account Linked - Plain Text Version
 */

use app\helpers\T;

/** @var app\models\User $user */
/** @var string $provider */
/** @var string $providerLabel */
?>
<?php echo T::t('{provider} Account Linked', ['provider' => $providerLabel]); ?>

============================================================

<?php echo T::t('Hello {username}!', ['username' => $user->username]); ?>


<?php echo T::t('Your {provider} account has been successfully linked to your account.', ['provider' => $providerLabel]); ?>


<?php echo T::t('You can now sign in using {provider} for faster and more secure access.', ['provider' => $providerLabel]); ?>


<?php echo T::t('Benefits of using {provider} sign-in:', ['provider' => $providerLabel]); ?>

- <?php echo T::t('No need to remember another password'); ?>

- <?php echo T::t('Faster sign-in with one click'); ?>

- <?php echo T::t('Enhanced security with two-factor authentication (if enabled)'); ?>


<?php echo T::t('Linked on: {date}', ['date' => date('F j, Y \a\t g:i A')]); ?>


------------------------------------------------------------
SECURITY NOTICE: <?php echo T::t('If you did not link this account, please secure your account immediately by changing your password and reviewing your connected accounts.'); ?>

