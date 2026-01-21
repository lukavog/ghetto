<?php

/**
 * Update Ticket View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 * @var app\models\ContentEventTicket $ticket
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\models\ContentEventTicket;
use app\models\EventSeatCategory;

$this->title = T::t('Edit Ticket: {name}', ['name' => $ticket->name]);

echo Html::beginTag('div', ['class' => 'admin-events-update-ticket']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Tickets'),
            ['tickets', 'id' => $event->id],
            ['class' => 'btn btn-outline-secondary']
        );
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-md-6']);
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::tag('div', Html::tag('h5', T::t('Edit Ticket'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    $form = ActiveForm::begin();

                    echo $form->field($ticket, 'name')->textInput(['maxlength' => true]);

                    echo $form->field($ticket, 'type')->dropDownList([
                        ContentEventTicket::TYPE_FREE => T::t('Free'),
                        ContentEventTicket::TYPE_FIXED => T::t('Fixed Price'),
                        ContentEventTicket::TYPE_DONATION => T::t('Donation (Pay What You Wish)'),
                        ContentEventTicket::TYPE_EXCHANGE => T::t('Energy Exchange'),
                    ]);

                    echo Html::beginTag('div', ['id' => 'price-fields', 'style' => in_array($ticket->type, [ContentEventTicket::TYPE_FIXED, ContentEventTicket::TYPE_DONATION]) ? '' : 'display: none;']);
                        echo $form->field($ticket, 'price')->input('number', ['step' => '0.01', 'min' => '0']);
                        echo $form->field($ticket, 'currency')->textInput(['maxlength' => 3]);
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['id' => 'donation-fields', 'style' => $ticket->type === ContentEventTicket::TYPE_DONATION ? '' : 'display: none;']);
                        echo $form->field($ticket, 'min_donation')->input('number', ['step' => '0.01', 'min' => '0']);
                        // Note: suggested_donation not in schema
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['id' => 'exchange-fields', 'style' => $ticket->type === ContentEventTicket::TYPE_EXCHANGE ? '' : 'display: none;']);
                        echo $form->field($ticket, 'exchange_description')->textarea(['rows' => 2]);
                    echo Html::endTag('div');

                    echo $form->field($ticket, 'quantity_total')->input('number', ['min' => '0']);
                    echo Html::tag('small', T::t('Leave empty for unlimited. Current sold: {count}', ['count' => $ticket->quantity_sold]), ['class' => 'text-muted d-block mb-3']);

                    echo $form->field($ticket, 'per_order_max')->input('number', ['min' => '1']);

                    echo $form->field($ticket, 'description')->textarea(['rows' => 2]);

                    // Seat category dropdown (only if event has seat layout)
                    if ($event->seat_layout_id && $event->seatLayout) {
                        $categories = EventSeatCategory::find()
                            ->where(['layout_id' => $event->seat_layout_id, 'status' => EventSeatCategory::STATUS_ACTIVE])
                            ->orderBy(['sort_order' => SORT_ASC])
                            ->all();

                        if (!empty($categories)) {
                            $categoryOptions = ['' => T::t('-- No restriction (any seat) --')];
                            foreach ($categories as $cat) {
                                $categoryOptions[$cat->id] = Html::encode($cat->name);
                            }
                            echo $form->field($ticket, 'seat_category_id')->dropDownList($categoryOptions, [
                                'encode' => false,
                            ])->hint(T::t('Optionally restrict this ticket to a specific seat category.'));
                        }
                    }

                    echo $form->field($ticket, 'requires_approval')->checkbox();

                    echo $form->field($ticket, 'status')->dropDownList([
                        ContentEventTicket::STATUS_ACTIVE => T::t('Active'),
                        ContentEventTicket::STATUS_INACTIVE => T::t('Inactive'),
                    ]);

                    echo Html::beginTag('div', ['class' => 'd-grid']);
                        echo Html::submitButton(T::t('Update Ticket'), ['class' => 'btn btn-primary']);
                    echo Html::endTag('div');

                    ActiveForm::end();

                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript for toggling fields
$js = <<<JS
$(document).ready(function() {
    function updateTicketFields() {
        var type = $('#contenteventticket-type').val();
        $('#price-fields').hide();
        $('#donation-fields').hide();
        $('#exchange-fields').hide();

        if (type === 'fixed') {
            $('#price-fields').show();
        } else if (type === 'donation') {
            $('#donation-fields').show();
            $('#price-fields').show();
        } else if (type === 'exchange') {
            $('#exchange-fields').show();
        }
    }

    $('#contenteventticket-type').on('change', updateTicketFields);
    updateTicketFields();
});
JS;
$this->registerJs($js);
