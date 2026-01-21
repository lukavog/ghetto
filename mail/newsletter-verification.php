<?php
/**
 * Newsletter Subscription Verification Template
 *
 * Sent when someone subscribes to the newsletter (double opt-in).
 * Uses branded layout: mail/layouts/branded.php
 *
 * Variables:
 *   - $subscriber: Subscriber model
 *   - $verifyUrl: Verification URL
 */

use app\helpers\T;
use app\helpers\EmailStyleHelper;

/** @var yii\web\View $this */
/** @var app\models\Subscriber $subscriber */
/** @var string $verifyUrl */

$this->title = T::t('Confirm Your Newsletter Subscription');
?>

<?php echo EmailStyleHelper::heading(T::t('Confirm Your Newsletter Subscription'), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Thank you for subscribing to our newsletter!')); ?>

<?php echo EmailStyleHelper::text(T::t('To complete your subscription, please confirm your email address by clicking the button below:')); ?>

<?php echo EmailStyleHelper::centeredButton(T::t('Confirm Subscription'), $verifyUrl); ?>

<?php echo EmailStyleHelper::muted(T::t('If the button above does not work, copy and paste the following link into your browser:')); ?>

<?php echo EmailStyleHelper::paragraph(EmailStyleHelper::link($verifyUrl, $verifyUrl), ['style' => 'word-break: break-all;']); ?>

<?php echo EmailStyleHelper::muted(T::t('If you did not sign up for this newsletter, please ignore this email.')); ?>
