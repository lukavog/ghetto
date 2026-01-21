<?php
/**
 * OAuth Account Linked Email Template
 *
 * Sent when a user links an OAuth provider (Google, GitHub, etc.) to their account.
 * Security notification to alert user of the new linked account.
 *
 * Variables:
 *   - $user: User model
 *   - $provider: OAuth provider key (google, github, etc.)
 *   - $providerLabel: Human-readable provider name
 */

use app\helpers\T;
use app\helpers\EmailStyleHelper;

/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var string $provider */
/** @var string $providerLabel */

$this->title = T::t('{provider} Account Linked', ['provider' => $providerLabel]);
?>

<?php echo EmailStyleHelper::heading(T::t('Account Linked Successfully'), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Hello {username}!', ['username' => $user->username])); ?>

<?php echo EmailStyleHelper::text(T::t('Your {provider} account has been successfully linked to your account.', ['provider' => $providerLabel])); ?>

<?php echo EmailStyleHelper::alert(T::t('You can now sign in using {provider} for faster and more secure access.', ['provider' => $providerLabel]), 'success'); ?>

<?php echo EmailStyleHelper::heading(T::t('Benefits of using {provider} sign-in:', ['provider' => $providerLabel]), 4); ?>

<?php echo EmailStyleHelper::bulletList([
    T::t('No need to remember another password'),
    T::t('Faster sign-in with one click'),
    T::t('Enhanced security with two-factor authentication (if enabled)'),
]); ?>

<?php echo EmailStyleHelper::alert(T::t('Security Notice: If you did not link this account, please secure your account immediately by changing your password and reviewing your connected accounts.'), 'warning'); ?>

<?php echo EmailStyleHelper::muted(T::t('Linked on: {date}', ['date' => date('F j, Y \a\t g:i A')])); ?>
