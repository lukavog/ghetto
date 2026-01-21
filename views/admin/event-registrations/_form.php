<?php

/**
 * Registration Form (Admin)
 *
 * @var yii\web\View $this
 * @var app\models\ContentEventRegistration $model
 * @var app\models\ContentEvent $event
 * @var array $ticketOptions
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\ContentEventRegistration;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;
use app\widgets\SeatMapWidget;

echo Html::beginTag('div', ['class' => 'registration-form']);

    $form = ActiveForm::begin(['id' => 'registration-form']);

    $hasSeatLayout = $event->hasSeatLayout();
    $questions = $event->getRegistrationQuestionsArray();

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            if ($hasSeatLayout) {
                // Seat Assignment Card (when event has seat layout)
                FormSectionCard::begin(['title' => 'Seat Assignment', 'icon' => 'fas fa-chair']);
                    echo SeatMapWidget::widget([
                        'event' => $event,
                        'inputName' => 'ContentEventRegistration[seat_id]',
                        'selectedSeatId' => $model->seat_id,
                    ]);
                FormSectionCard::end();
            } else {
                // Guest Information Card (when no seat layout - main content)
                FormSectionCard::begin(['title' => 'Guest Information', 'icon' => 'fas fa-user']);

                    echo $form->field($model, 'guest_name')->textInput([
                        'maxlength' => 100,
                        'placeholder' => PlaceholderHelper::get('name'),
                    ]);

                    echo Html::beginTag('div', ['class' => 'row']);
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            echo $form->field($model, 'guest_email')->textInput([
                                'type' => 'email',
                                'maxlength' => 255,
                                'placeholder' => PlaceholderHelper::get('email'),
                            ]);
                        echo Html::endTag('div');
                        echo Html::beginTag('div', ['class' => 'col-md-6']);
                            echo $form->field($model, 'guest_phone')->textInput([
                                'maxlength' => 50,
                                'placeholder' => PlaceholderHelper::get('phone'),
                            ]);
                        echo Html::endTag('div');
                    echo Html::endTag('div');

                    echo $form->field($model, 'notes')->textarea([
                        'rows' => 3,
                        'placeholder' => PlaceholderHelper::get('notes'),
                    ]);

                FormSectionCard::end();

                // Custom Answers Card (when no seat layout - main content)
                if (!empty($questions)) {
                    FormSectionCard::begin(['title' => 'Custom Questions', 'icon' => 'fas fa-clipboard-list']);

                        foreach ($questions as $index => $question) {
                            $fieldName = 'custom_answers[' . $index . ']';
                            $fieldId = 'custom-answer-' . $index;
                            $isRequired = !empty($question['required']);

                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::label(
                                    Html::encode($question['label']) . ($isRequired ? ' *' : ''),
                                    $fieldId,
                                    ['class' => 'form-label']
                                );

                                if (isset($question['type']) && $question['type'] === 'textarea') {
                                    echo Html::textarea($fieldName, '', [
                                        'id' => $fieldId,
                                        'class' => 'form-control',
                                        'rows' => 3,
                                    ]);
                                } elseif (isset($question['type']) && $question['type'] === 'select' && !empty($question['options'])) {
                                    echo Html::dropDownList($fieldName, '', array_combine($question['options'], $question['options']), [
                                        'id' => $fieldId,
                                        'class' => 'form-select',
                                        'prompt' => PlaceholderHelper::forDropdown(),
                                    ]);
                                } else {
                                    echo Html::textInput($fieldName, '', [
                                        'id' => $fieldId,
                                        'class' => 'form-control',
                                    ]);
                                }
                            echo Html::endTag('div');
                        }

                    FormSectionCard::end();
                }
            }

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            if ($hasSeatLayout) {
                // Guest Information Card (when has seat layout - in sidebar)
                FormSectionCard::begin(['title' => 'Guest Information', 'icon' => 'fas fa-user']);

                    echo $form->field($model, 'guest_name')->textInput([
                        'maxlength' => 100,
                        'placeholder' => PlaceholderHelper::get('name'),
                    ]);

                    echo $form->field($model, 'guest_email')->textInput([
                        'type' => 'email',
                        'maxlength' => 255,
                        'placeholder' => PlaceholderHelper::get('email'),
                    ]);

                    echo $form->field($model, 'guest_phone')->textInput([
                        'maxlength' => 50,
                        'placeholder' => PlaceholderHelper::get('phone'),
                    ]);

                    echo $form->field($model, 'notes')->textarea([
                        'rows' => 2,
                        'placeholder' => PlaceholderHelper::get('notes'),
                    ]);

                FormSectionCard::end();

                // Custom Answers Card (when has seat layout - in sidebar)
                if (!empty($questions)) {
                    FormSectionCard::begin(['title' => 'Custom Questions', 'icon' => 'fas fa-clipboard-list']);

                        foreach ($questions as $index => $question) {
                            $fieldName = 'custom_answers[' . $index . ']';
                            $fieldId = 'custom-answer-sidebar-' . $index;
                            $isRequired = !empty($question['required']);

                            echo Html::beginTag('div', ['class' => 'mb-3']);
                                echo Html::label(
                                    Html::encode($question['label']) . ($isRequired ? ' *' : ''),
                                    $fieldId,
                                    ['class' => 'form-label']
                                );

                                if (isset($question['type']) && $question['type'] === 'textarea') {
                                    echo Html::textarea($fieldName, '', [
                                        'id' => $fieldId,
                                        'class' => 'form-control',
                                        'rows' => 2,
                                    ]);
                                } elseif (isset($question['type']) && $question['type'] === 'select' && !empty($question['options'])) {
                                    echo Html::dropDownList($fieldName, '', array_combine($question['options'], $question['options']), [
                                        'id' => $fieldId,
                                        'class' => 'form-select',
                                        'prompt' => PlaceholderHelper::forDropdown(),
                                    ]);
                                } else {
                                    echo Html::textInput($fieldName, '', [
                                        'id' => $fieldId,
                                        'class' => 'form-control',
                                    ]);
                                }
                            echo Html::endTag('div');
                        }

                    FormSectionCard::end();
                }
            }

            // Ticket Selection Card
            FormSectionCard::begin(['title' => 'Ticket', 'icon' => 'fas fa-ticket-alt']);

                echo $form->field($model, 'ticket_id')->dropDownList($ticketOptions, [
                    'prompt' => PlaceholderHelper::forDropdown('ticket_id'),
                ]);

                echo $form->field($model, 'quantity')->textInput([
                    'type' => 'number',
                    'min' => 1,
                    'max' => 100,
                    'value' => $model->quantity ?: 1,
                ]);

            FormSectionCard::end();

            // Status Card
            FormSectionCard::begin(['title' => 'Status', 'icon' => 'fas fa-cog']);

                echo $form->field($model, 'status')->dropDownList([
                    ContentEventRegistration::STATUS_CONFIRMED => T::t('Confirmed'),
                    ContentEventRegistration::STATUS_PENDING => T::t('Pending'),
                    ContentEventRegistration::STATUS_WAITLIST => T::t('Waitlist'),
                ]);

                echo $form->field($model, 'payment_status')->dropDownList(
                    ContentEventRegistration::getPaymentStatusOptions()
                );

            FormSectionCard::end();

            // Submit Button
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => T::t('Registration'),
                'showCancel' => true,
                'cancelUrl' => ['event', 'event_id' => $event->id],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
