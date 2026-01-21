<?php
/**
 * Event Registration Confirmation Email Template
 *
 * Sent when a user registers for an event and needs to confirm their registration.
 * Contains event details and confirmation link.
 *
 * Variables:
 *   - $registration: ContentEventRegistration model
 *   - $event: ContentEvent model
 *   - $content: Content model (event content)
 *   - $ticket: ContentEventTicket model
 *   - $confirmUrl: Confirmation URL
 *   - $attendeeName: Attendee name
 *   - $attendeeEmail: Attendee email
 */

use yii\helpers\Html;
use app\helpers\T;
use app\helpers\EmailStyleHelper;
use app\helpers\CssVariablesHelper;

/** @var yii\web\View $this */
/** @var app\models\ContentEventRegistration $registration */
/** @var app\models\ContentEvent $event */
/** @var app\models\Content $content */
/** @var app\models\ContentEventTicket $ticket */
/** @var string $confirmUrl */
/** @var string $attendeeName */
/** @var string $attendeeEmail */

$this->title = T::t('Confirm Your Registration');
$colors = CssVariablesHelper::getEmailColors();
?>

<?php echo EmailStyleHelper::heading(T::t('Confirm Your Registration'), 2); ?>

<?php echo EmailStyleHelper::text(T::t('Hello {name}!', ['name' => $attendeeName])); ?>

<?php echo EmailStyleHelper::text(T::t('Thank you for registering for our event. Please confirm your registration by clicking the button below.')); ?>

<!-- Event Details Box -->
<?php echo Html::beginTag('div', ['style' => 'background: ' . $colors['backgroundAlt'] . '; padding: 25px; border-radius: 8px; margin: 20px 0; border-left: 4px solid ' . $colors['primary'] . ';']); ?>

    <?php echo Html::tag('h3', Html::encode($content->title), ['style' => 'margin: 0 0 15px 0; color: ' . $colors['primary'] . '; font-size: 20px;']); ?>

    <?php echo EmailStyleHelper::beginDetails(); ?>

        <?php echo EmailStyleHelper::detailRow(T::t('Date:'), $event->getFormattedDateRange()); ?>
        <?php echo EmailStyleHelper::detailRow(T::t('Location:'), $event->getFormattedLocation()); ?>
        <?php echo EmailStyleHelper::detailRow(T::t('Ticket:'), $ticket->name . ' x ' . $registration->quantity); ?>
        <?php if ($registration->amount_paid > 0): ?>
            <?php echo EmailStyleHelper::detailRow(T::t('Amount:'), Yii::$app->formatter->asCurrency($registration->amount_paid, $registration->currency)); ?>
        <?php endif; ?>

    <?php echo EmailStyleHelper::endDetails(); ?>

<?php echo Html::endTag('div'); ?>

<?php echo EmailStyleHelper::centeredButton(T::t('Confirm Registration'), $confirmUrl); ?>

<?php echo EmailStyleHelper::muted(T::t('If the button above does not work, copy and paste the following link into your browser:')); ?>

<?php echo EmailStyleHelper::paragraph(EmailStyleHelper::link($confirmUrl, $confirmUrl), ['style' => 'word-break: break-all;']); ?>

<?php echo EmailStyleHelper::alert(T::t('Important: This confirmation link will expire in 24 hours. Please confirm your registration as soon as possible.'), 'info'); ?>

<?php echo EmailStyleHelper::muted(T::t('If you did not register for this event, please ignore this email.')); ?>
