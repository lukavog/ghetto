<?php

/**
 * Event Registration Form
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 * @var app\models\Content $content
 * @var app\models\ContentEventTicket[] $tickets
 * @var app\models\ContentEventRegistration $registration
 * @var array $questions
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\models\ContentEventTicket;

$this->title = T::t('Register for {event}', ['event' => $content->title]);

echo Html::beginTag('div', ['class' => 'event-register']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Header
            echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                echo Html::tag('h1', T::t('Register for Event'), ['class' => 'h2']);
                echo Html::tag('p', Html::encode($content->title), ['class' => 'lead text-muted']);
            echo Html::endTag('div');

            // Event summary card
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::beginTag('div', ['class' => 'card-body']);
                    echo Html::beginTag('div', ['class' => 'row']);
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            echo Html::tag('i', '', ['class' => 'far fa-calendar me-2']);
                            echo Html::tag('strong', Yii::$app->formatter->asDate($event->start_datetime));
                            echo ' ' . Yii::$app->formatter->asTime($event->start_datetime, 'short');
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            if ($event->is_online) {
                                echo Html::tag('i', '', ['class' => 'fas fa-video me-2']);
                                echo T::t('Online Event');
                            } elseif ($event->location_name) {
                                echo Html::tag('i', '', ['class' => 'fas fa-map-marker-alt me-2']);
                                echo Html::encode($event->location_name);
                            }
                        echo Html::endTag('div');
                    echo Html::endTag('div');
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Registration form
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::tag('div', Html::tag('h5', T::t('Registration Details'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    $form = ActiveForm::begin([
                        'id' => 'registration-form',
                    ]);

                    // Ticket selection
                    echo Html::beginTag('div', ['class' => 'mb-4']);
                        echo Html::tag('label', T::t('Select Ticket'), ['class' => 'form-label fw-bold']);
                        echo Html::beginTag('div', ['class' => 'list-group']);
                        foreach ($tickets as $ticket) {
                            $isDisabled = !$ticket->isAvailable();
                            $inputId = 'ticket-' . $ticket->id;

                            echo Html::beginTag('label', [
                                'class' => 'list-group-item d-flex gap-3' . ($isDisabled ? ' disabled' : ''),
                                'for' => $inputId,
                            ]);
                                echo Html::radio('ContentEventRegistration[ticket_id]', false, [
                                    'value' => $ticket->id,
                                    'id' => $inputId,
                                    'class' => 'form-check-input flex-shrink-0',
                                    'disabled' => $isDisabled,
                                    'data-type' => $ticket->type,
                                    'data-min-donation' => $ticket->min_donation,
                                ]);
                                echo Html::beginTag('span', ['class' => 'd-block flex-grow-1']);
                                    echo Html::tag('strong', Html::encode($ticket->name));
                                    if ($ticket->description) {
                                        echo Html::tag('br');
                                        echo Html::tag('small', Html::encode($ticket->description), ['class' => 'text-muted']);
                                    }
                                    if ($ticket->isSoldOut()) {
                                        echo Html::tag('span', T::t('Sold Out'), ['class' => 'badge bg-danger ms-2']);
                                    }
                                echo Html::endTag('span');
                                echo Html::tag('span', $ticket->getFormattedPrice(), ['class' => 'badge bg-primary rounded-pill align-self-center']);
                            echo Html::endTag('label');
                        }
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                    // Donation amount (shown only for donation tickets)
                    echo Html::beginTag('div', ['id' => 'donation-amount-field', 'class' => 'mb-4', 'style' => 'display: none;']);
                        echo Html::tag('label', T::t('Donation Amount'), ['class' => 'form-label']);
                        echo Html::beginTag('div', ['class' => 'input-group']);
                            echo Html::textInput('donation_amount', '', ['class' => 'form-control', 'id' => 'donation-amount', 'placeholder' => '0.00']);
                            echo Html::tag('span', 'EUR', ['class' => 'input-group-text']);
                        echo Html::endTag('div');
                        echo Html::tag('small', '', ['id' => 'donation-hint', 'class' => 'text-muted']);
                    echo Html::endTag('div');

                    // Exchange description (shown only for exchange tickets)
                    echo Html::beginTag('div', ['id' => 'exchange-field', 'class' => 'mb-4', 'style' => 'display: none;']);
                        echo Html::tag('label', T::t('What will you exchange?'), ['class' => 'form-label']);
                        echo Html::textarea('exchange_offer', '', ['class' => 'form-control', 'rows' => 2, 'placeholder' => T::t('Describe what you can offer in exchange...')]);
                    echo Html::endTag('div');

                    // Quantity
                    echo $form->field($registration, 'quantity')->input('number', ['min' => 1, 'max' => 10, 'value' => 1]);

                    // Guest info (only if not logged in)
                    if (Yii::$app->user->isGuest) {
                        echo Html::tag('hr', '', ['class' => 'my-4']);
                        echo Html::tag('h6', T::t('Your Information'), ['class' => 'mb-3']);

                        echo $form->field($registration, 'guest_name')->textInput(['placeholder' => T::t('Full Name')]);
                        echo $form->field($registration, 'guest_email')->input('email', ['placeholder' => T::t('Email Address')]);

                        echo Html::beginTag('div', ['class' => 'alert alert-info mb-4']);
                            echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                            echo T::t('A confirmation email will be sent to verify your registration.');
                        echo Html::endTag('div');
                    }

                    // Custom questions
                    if (!empty($questions)) {
                        echo Html::tag('hr', '', ['class' => 'my-4']);
                        echo Html::tag('h6', T::t('Additional Information'), ['class' => 'mb-3']);

                        foreach ($questions as $question) {
                            $questionId = $question['id'] ?? '';
                            $questionLabel = $question['label'] ?? '';
                            $questionType = $question['type'] ?? 'text';
                            $required = $question['required'] ?? false;

                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::tag('label', Html::encode($questionLabel) . ($required ? ' *' : ''), ['class' => 'form-label']);

                                if ($questionType === 'textarea') {
                                    echo Html::textarea("custom_answers[{$questionId}]", '', ['class' => 'form-control', 'rows' => 2]);
                                } elseif ($questionType === 'select' && !empty($question['options'])) {
                                    echo Html::dropDownList("custom_answers[{$questionId}]", '', $question['options'], ['class' => 'form-select', 'prompt' => T::t('Select...')]);
                                } else {
                                    echo Html::textInput("custom_answers[{$questionId}]", '', ['class' => 'form-control']);
                                }
                            echo Html::endTag('div');
                        }
                    }

                    // Submit
                    echo Html::beginTag('div', ['class' => 'd-grid gap-2 mt-4']);
                        echo Html::submitButton(
                            Html::tag('i', '', ['class' => 'fas fa-check me-2']) . T::t('Complete Registration'),
                            ['class' => 'btn btn-primary btn-lg']
                        );
                        echo Html::a(T::t('Cancel'), ['event/view', 'slug' => $content->slug], ['class' => 'btn btn-outline-secondary']);
                    echo Html::endTag('div');

                    ActiveForm::end();

                echo Html::endTag('div');
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript for dynamic fields
$js = <<<JS
$(document).ready(function() {
    $('input[name="ContentEventRegistration[ticket_id]"]').on('change', function() {
        var type = $(this).data('type');
        var minDonation = $(this).data('min-donation');

        $('#donation-amount-field').hide();
        $('#exchange-field').hide();

        if (type === 'donation') {
            $('#donation-amount-field').show();
            if (minDonation) {
                $('#donation-amount').val(minDonation);
            }
            var hint = '';
            if (minDonation) {
                hint = 'Minimum: ' + minDonation + ' EUR';
            }
            $('#donation-hint').text(hint);
        } else if (type === 'exchange') {
            $('#exchange-field').show();
        }
    });
});
JS;
$this->registerJs($js);
