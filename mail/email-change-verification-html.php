<?php
/**
 * Email Change Verification Email Template
 *
 * Sent when a user requests to change their email address.
 * Contains verification link to confirm the new email.
 *
 * Variables:
 *   - $user: User model
 *   - $newEmail: New email address to verify
 *   - $verifyLink: Verification URL
 */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\EmailStyleHelper;
use app\helpers\CssVariablesHelper;

/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var string $newEmail */
/** @var string $verifyLink */

$this->title = T::t('Verify Your New Email Address');
$colors = CssVariablesHelper::getEmailColors();
?>

<?php echo EmailStyleHelper::heading(T::t('Verify Your New Email Address'), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Hello {username}!', ['username' => $user->username])); ?>

<?php echo EmailStyleHelper::text(T::t('You requested to change your email address. To verify your new email address, please click the button below:')); ?>

<?php echo Html::beginTag('div', ['style' => 'background: ' . $colors['backgroundAlt'] . '; padding: 20px; border-radius: 6px; margin: 20px 0;']); ?>
    <?php echo Html::tag('p', Html::encode(T::t('New email address:')), ['style' => 'margin: 0 0 5px 0; color: ' . $colors['textSecondary'] . ';']); ?>
    <?php echo Html::tag('p', Html::tag('strong', Html::encode($newEmail)), ['style' => 'margin: 0; font-size: 18px; color: ' . $colors['text'] . ';']); ?>
<?php echo Html::endTag('div'); ?>

<?php echo EmailStyleHelper::centeredButton(T::t('Verify Email Address'), $verifyLink); ?>

<?php echo EmailStyleHelper::muted(T::t('If the button above does not work, copy and paste the following link into your browser:')); ?>

<?php echo EmailStyleHelper::paragraph(EmailStyleHelper::link($verifyLink, $verifyLink), ['style' => 'word-break: break-all;']); ?>

<?php echo EmailStyleHelper::alert(T::t('Security Notice: If you did not request this email change, please ignore this email. Your email address will remain unchanged.'), 'warning'); ?>
