<?php

/**
 * Event Tickets Management View
 *
 * @var yii\web\View $this
 * @var app\models\ContentEvent $event
 * @var app\models\ContentEventTicket $newTicket
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\grid\GridView;
use yii\data\ArrayDataProvider;
use app\helpers\T;
use app\models\ContentEventTicket;
use app\models\EventSeatCategory;

$this->title = T::t('Manage Tickets: {event}', ['event' => $event->content->title]);

echo Html::beginTag('div', ['class' => 'admin-events-tickets']);

    // Header
    echo Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mb-4']);
        echo Html::beginTag('div');
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to Event'),
                ['view', 'id' => $event->id],
                ['class' => 'btn btn-outline-secondary']
            );
        echo Html::endTag('div');
    echo Html::endTag('div');

    echo Html::beginTag('div', ['class' => 'row']);

        // Existing Tickets
        echo Html::beginTag('div', ['class' => 'col-md-8']);
            echo Html::beginTag('div', ['class' => 'card mb-4']);
                echo Html::tag('div', Html::tag('h5', T::t('Tickets'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    $tickets = $event->tickets;
                    if (empty($tickets)) {
                        echo Html::tag('p', T::t('No tickets configured yet. Add your first ticket using the form.'), ['class' => 'text-muted']);
                    } else {
                        $dataProvider = new ArrayDataProvider([
                            'allModels' => $tickets,
                            'pagination' => false,
                        ]);

                        echo GridView::widget([
                            'dataProvider' => $dataProvider,
                            'tableOptions' => ['class' => 'table table-hover'],
                            'columns' => [
                                [
                                    'attribute' => 'name',
                                    'value' => function ($model) {
                                        $name = Html::encode($model->name);
                                        if ($model->status === ContentEventTicket::STATUS_INACTIVE) {
                                            $name .= ' ' . Html::tag('span', T::t('Inactive'), ['class' => 'badge bg-secondary']);
                                        }
                                        return $name;
                                    },
                                    'format' => 'raw',
                                ],
                                [
                                    'attribute' => 'type',
                                    'value' => function ($model) {
                                        $types = [
                                            ContentEventTicket::TYPE_FREE => ['label' => T::t('Free'), 'class' => 'bg-success'],
                                            ContentEventTicket::TYPE_FIXED => ['label' => T::t('Fixed'), 'class' => 'bg-primary'],
                                            ContentEventTicket::TYPE_DONATION => ['label' => T::t('Donation'), 'class' => 'bg-info'],
                                            ContentEventTicket::TYPE_EXCHANGE => ['label' => T::t('Exchange'), 'class' => 'bg-warning text-dark'],
                                        ];
                                        $type = $types[$model->type] ?? ['label' => $model->type, 'class' => 'bg-secondary'];
                                        return Html::tag('span', $type['label'], ['class' => 'badge ' . $type['class']]);
                                    },
                                    'format' => 'raw',
                                    'headerOptions' => ['style' => 'width: 100px'],
                                ],
                                [
                                    'label' => T::t('Price'),
                                    'value' => function ($model) {
                                        return $model->getFormattedPrice();
                                    },
                                    'headerOptions' => ['style' => 'width: 100px'],
                                ],
                                [
                                    'label' => T::t('Sold'),
                                    'value' => function ($model) {
                                        $sold = $model->quantity_sold;
                                        $total = $model->quantity_total ?: '&infin;';
                                        return "{$sold}/{$total}";
                                    },
                                    'format' => 'raw',
                                    'headerOptions' => ['style' => 'width: 80px'],
                                ],
                                [
                                    'class' => 'yii\grid\ActionColumn',
                                    'template' => '{update} {delete}',
                                    'headerOptions' => ['style' => 'width: 100px'],
                                    'buttons' => [
                                        'update' => function ($url, $model) {
                                            return Html::a(
                                                Html::tag('i', '', ['class' => 'fas fa-edit']),
                                                ['update-ticket', 'id' => $model->id],
                                                ['class' => 'btn btn-sm btn-outline-primary', 'title' => T::t('Edit')]
                                            );
                                        },
                                        'delete' => function ($url, $model) {
                                            if ($model->quantity_sold > 0) {
                                                return Html::tag('span',
                                                    Html::tag('i', '', ['class' => 'fas fa-lock']),
                                                    ['class' => 'btn btn-sm btn-outline-secondary disabled', 'title' => T::t('Cannot delete (has sales)')]
                                                );
                                            }
                                            return Html::a(
                                                Html::tag('i', '', ['class' => 'fas fa-trash']),
                                                ['delete-ticket', 'id' => $model->id],
                                                [
                                                    'class' => 'btn btn-sm btn-outline-danger',
                                                    'title' => T::t('Delete'),
                                                    'data-confirm' => T::t('Are you sure you want to delete this ticket?'),
                                                    'data-method' => 'post',
                                                ]
                                            );
                                        },
                                    ],
                                ],
                            ],
                        ]);
                    }

                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Add New Ticket Form
        echo Html::beginTag('div', ['class' => 'col-md-4']);
            echo Html::beginTag('div', ['class' => 'card']);
                echo Html::tag('div', Html::tag('h5', T::t('Add New Ticket'), ['class' => 'mb-0']), ['class' => 'card-header']);
                echo Html::beginTag('div', ['class' => 'card-body']);

                    $form = ActiveForm::begin([
                        'action' => ['tickets', 'id' => $event->id],
                    ]);

                    echo $form->field($newTicket, 'name')->textInput(['maxlength' => true, 'placeholder' => T::t('e.g., General Admission')]);

                    echo $form->field($newTicket, 'type')->dropDownList([
                        ContentEventTicket::TYPE_FREE => T::t('Free'),
                        ContentEventTicket::TYPE_FIXED => T::t('Fixed Price'),
                        ContentEventTicket::TYPE_DONATION => T::t('Donation (Pay What You Wish)'),
                        ContentEventTicket::TYPE_EXCHANGE => T::t('Energy Exchange'),
                    ]);

                    echo Html::beginTag('div', ['id' => 'price-fields']);
                        echo $form->field($newTicket, 'price')->input('number', ['step' => '0.01', 'min' => '0', 'placeholder' => '0.00']);
                        echo $form->field($newTicket, 'currency')->textInput(['maxlength' => 3, 'placeholder' => 'EUR']);
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['id' => 'donation-fields', 'style' => 'display: none;']);
                        echo $form->field($newTicket, 'min_donation')->input('number', ['step' => '0.01', 'min' => '0', 'placeholder' => T::t('Minimum donation')]);
                        // Note: suggested_donation is not in schema - using min_donation as suggestion hint
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['id' => 'exchange-fields', 'style' => 'display: none;']);
                        echo $form->field($newTicket, 'exchange_description')->textarea(['rows' => 2, 'placeholder' => T::t('What do you offer in exchange?')]);
                    echo Html::endTag('div');

                    echo $form->field($newTicket, 'quantity_total')->input('number', ['min' => '0', 'placeholder' => T::t('Leave empty for unlimited')]);

                    echo $form->field($newTicket, 'per_order_max')->input('number', ['min' => '1', 'value' => 10]);

                    echo $form->field($newTicket, 'description')->textarea(['rows' => 2, 'placeholder' => T::t('Optional description')]);

                    // Seat category dropdown (only if event has seat layout)
                    if ($event->seat_layout_id && $event->seatLayout) {
                        $categories = EventSeatCategory::find()
                            ->where(['layout_id' => $event->seat_layout_id, 'status' => EventSeatCategory::STATUS_ACTIVE])
                            ->orderBy(['sort_order' => SORT_ASC])
                            ->all();

                        if (!empty($categories)) {
                            $categoryOptions = ['' => T::t('-- No restriction --')];
                            foreach ($categories as $cat) {
                                $categoryOptions[$cat->id] = Html::encode($cat->name);
                            }
                            echo $form->field($newTicket, 'seat_category_id')->dropDownList($categoryOptions, [
                                'encode' => false,
                            ])->hint(T::t('Restrict to seat category'));
                        }
                    }

                    echo $form->field($newTicket, 'requires_approval')->checkbox();

                    echo Html::beginTag('div', ['class' => 'd-grid']);
                        echo Html::submitButton(T::t('Add Ticket'), ['class' => 'btn btn-primary']);
                    echo Html::endTag('div');

                    ActiveForm::end();

                echo Html::endTag('div');
            echo Html::endTag('div');
        echo Html::endTag('div');

    echo Html::endTag('div');

echo Html::endTag('div');

// JavaScript for toggling price/donation/exchange fields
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
