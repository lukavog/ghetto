<?php
/**
 * Newsletter Welcome Template
 *
 * Sent after a subscriber confirms their subscription.
 * Uses branded layout: mail/layouts/branded.php
 *
 * Variables:
 *   - $subscriber: Subscriber model
 *   - $unsubscribeUrl: Unsubscribe URL
 */

use app\helpers\T;
use app\helpers\EmailStyleHelper;

/** @var yii\web\View $this */
/** @var app\models\Subscriber $subscriber */
/** @var string $unsubscribeUrl */

$this->title = T::t('Welcome to Our Newsletter!');
?>

<?php echo EmailStyleHelper::heading(T::t('Welcome to Our Newsletter!'), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Your subscription has been confirmed successfully.')); ?>

<?php echo EmailStyleHelper::alert(T::t('Thank you for joining us! You will now receive our latest updates, news, and exclusive content directly to your inbox.'), 'success'); ?>

<?php echo EmailStyleHelper::text(T::t('Stay tuned for our next newsletter!')); ?>

<?php echo EmailStyleHelper::paragraph(
    T::t('You can {link} at any time if you no longer wish to receive our emails.', [
        'link' => EmailStyleHelper::link(T::t('unsubscribe'), $unsubscribeUrl)
    ]),
    ['style' => 'margin-top: 30px; font-size: 13px;']
); ?>
