<?php
/**
 * Event Registration Confirmation - Plain Text Version
 */

use app\helpers\T;

/** @var app\models\ContentEventRegistration $registration */
/** @var app\models\ContentEvent $event */
/** @var app\models\Content $content */
/** @var app\models\ContentEventTicket $ticket */
/** @var string $confirmUrl */
/** @var string $attendeeName */
/** @var string $attendeeEmail */
?>
<?php echo T::t('Confirm Your Registration'); ?>

============================================================

<?php echo T::t('Hello {name}!', ['name' => $attendeeName]); ?>


<?php echo T::t('Thank you for registering for our event. Please confirm your registration by clicking the link below.'); ?>


EVENT DETAILS
------------------------------------------------------------
<?php echo $content->title; ?>


<?php echo T::t('Date: {date}', ['date' => $event->getFormattedDateRange()]); ?>

<?php echo T::t('Location: {location}', ['location' => $event->getFormattedLocation()]); ?>

<?php echo T::t('Ticket: {ticket} x {qty}', ['ticket' => $ticket->name, 'qty' => $registration->quantity]); ?>

<?php if ($registration->amount_paid > 0): ?>
<?php echo T::t('Amount: {amount}', ['amount' => Yii::$app->formatter->asCurrency($registration->amount_paid, $registration->currency)]); ?>

<?php endif; ?>

------------------------------------------------------------

<?php echo T::t('Confirm your registration:'); ?>

<?php echo $confirmUrl; ?>


IMPORTANT: <?php echo T::t('This confirmation link will expire in 24 hours. Please confirm your registration as soon as possible.'); ?>


------------------------------------------------------------
<?php echo T::t('If you did not register for this event, please ignore this email.'); ?>

