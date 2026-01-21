<?php

/**
 * Select Seat View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 * @var app\models\Content $content
 * @var app\models\ContentEventTicket $ticket
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\widgets\SeatMapWidget;

$this->title = T::t('Select Your Seat');

echo Html::beginTag('div', ['class' => 'event-select-seat']);

    echo Html::beginTag('div', ['class' => 'row justify-content-center']);
        echo Html::beginTag('div', ['class' => 'col-lg-10']);

            // Progress indicator
            echo Html::beginTag('div', ['class' => 'mb-4']);
                echo Html::beginTag('div', ['class' => 'd-flex justify-content-center']);
                    echo Html::tag('span', '1', ['class' => 'badge rounded-circle bg-success me-2', 'style' => 'width: 30px; height: 30px; line-height: 22px;']);
                    echo Html::tag('span', T::t('Registration Info'), ['class' => 'text-muted me-4']);
                    echo Html::tag('span', '2', ['class' => 'badge rounded-circle bg-primary me-2', 'style' => 'width: 30px; height: 30px; line-height: 22px;']);
                    echo Html::tag('span', T::t('Select Seat'), ['class' => 'fw-bold me-4']);
                    echo Html::tag('span', '3', ['class' => 'badge rounded-circle bg-secondary me-2', 'style' => 'width: 30px; height: 30px; line-height: 22px;']);
                    echo Html::tag('span', T::t('Confirmation'), ['class' => 'text-muted']);
                echo Html::endTag('div');
            echo Html::endTag('div');

            // Event header
            echo Html::beginTag('div', ['class' => 'text-center mb-4']);
                echo Html::tag('h1', Html::encode($content->title), ['class' => 'h3']);
                echo Html::tag('p', T::t('Ticket: {ticket}', ['ticket' => Html::encode($ticket->name)]), ['class' => 'text-muted mb-0']);
                if ($ticket->seatCategory) {
                    echo Html::tag('p',
                        Html::tag('span', '', [
                            'class' => 'd-inline-block rounded me-1',
                            'style' => 'width: 12px; height: 12px; background-color: ' . $ticket->seatCategory->color . ';'
                        ]) .
                        T::t('Category: {category}', ['category' => Html::encode($ticket->seatCategory->name)]),
                        ['class' => 'small text-muted']
                    );
                }
            echo Html::endTag('div');

            // Seat selection card
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::beginTag('div', ['class' => 'card-header']);
                    echo Html::tag('i', '', ['class' => 'fas fa-chair me-2']);
                    echo Html::tag('span', T::t('Choose Your Seat'), ['class' => 'fw-medium']);
                echo Html::endTag('div');
                echo Html::beginTag('div', ['class' => 'card-body']);

                    $form = ActiveForm::begin(['id' => 'seat-selection-form']);

                    // Seat Map Widget
                    echo SeatMapWidget::widget([
                        'event' => $event,
                        'inputName' => 'seat_id',
                        'ticket' => $ticket,
                    ]);

                    // Submit buttons
                    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between mt-4']);
                        echo Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back'),
                            ['event/register', 'slug' => $content->slug],
                            ['class' => 'btn btn-outline-secondary']
                        );
                        echo Html::submitButton(
                            T::t('Confirm Registration') . ' ' . Html::tag('i', '', ['class' => 'fas fa-arrow-right ms-2']),
                            ['class' => 'btn btn-primary btn-lg']
                        );
                    echo Html::endTag('div');

                    ActiveForm::end();

                echo Html::endTag('div');
            echo Html::endTag('div');

            // Help text
            echo Html::beginTag('div', ['class' => 'text-center mt-4']);
                echo Html::tag('p', T::t('Click on an available seat to select it. Selected seats will be highlighted in green.'), ['class' => 'text-muted small']);
            echo Html::endTag('div');

        echo Html::endTag('div');
    echo Html::endTag('div');

echo Html::endTag('div');
