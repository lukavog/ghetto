<?php

/**
 * Event Form
 *
 * @var yii\web\View $this
 * @var app\models\Content $content
 * @var app\models\ContentEvent $event
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Content;
use app\models\ContentEvent;
use app\models\EventSeatLayout;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\BlockEditorCard;
use app\widgets\admin\FormSectionCard;
use app\widgets\admin\FormRowTwo;
use app\widgets\admin\SeoSettingsCard;

echo Html::beginTag('div', ['class' => 'event-form']);

    $form = ActiveForm::begin([
        'id' => 'event-form',
        'options' => ['class' => 'needs-validation', 'enctype' => 'multipart/form-data'],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-md-8']);

            // Basic Info Card
            echo FormSectionCard::widget([
                'title' => 'Basic Information',
                'content' => $form->field($content, 'title')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('title')]) .
                             $form->field($content, 'slug')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('slug')]) .
                             $form->field($content, 'excerpt')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('excerpt')]),
            ]);

            // Description Block Editor
            echo BlockEditorCard::widget([
                'model' => $content,
                'attribute' => 'blocks',
                'inputName' => 'Content[blocks]',
                'title' => 'Description',
                'icon' => 'fas fa-align-left',
                'placeholder' => 'Write your event description...',
                'autofocus' => false,
            ]);

            // Date & Time Card
            echo FormSectionCard::widget([
                'title' => 'Date & Time',
                'body' => function() use ($form, $event) {
                    echo FormRowTwo::widget([
                        'left' => $form->field($event, 'start_datetime')->input('datetime-local', [
                            'value' => $event->start_datetime ? date('Y-m-d\TH:i', strtotime($event->start_datetime)) : '',
                        ]),
                        'right' => $form->field($event, 'end_datetime')->input('datetime-local', [
                            'value' => $event->end_datetime ? date('Y-m-d\TH:i', strtotime($event->end_datetime)) : '',
                        ]),
                    ]);

                    echo $form->field($event, 'timezone')->dropDownList(
                        array_combine(timezone_identifiers_list(), timezone_identifiers_list()),
                        ['prompt' => PlaceholderHelper::forDropdown('timezone')]
                    );
                },
            ]);

            // Location Card
            echo FormSectionCard::widget([
                'title' => 'Location',
                'body' => function() use ($form, $event) {
                    echo $form->field($event, 'is_online')->checkbox();

                    echo Html::beginTag('div', ['id' => 'online-fields', 'style' => $event->is_online ? '' : 'display: none;']);
                        echo $form->field($event, 'online_url')->textInput(['maxlength' => true, 'placeholder' => 'https://zoom.us/j/...']);
                        echo $form->field($event, 'online_platform')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('online_platform')]);
                    echo Html::endTag('div');

                    echo Html::beginTag('div', ['id' => 'venue-fields', 'style' => $event->is_online ? 'display: none;' : '']);
                        echo $form->field($event, 'location_name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('location_name')]);
                        echo $form->field($event, 'location_address')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('address')]);
                        echo FormRowTwo::widget([
                            'left' => $form->field($event, 'location_city')->textInput(['maxlength' => true]),
                            'right' => $form->field($event, 'location_country')->textInput(['maxlength' => true]),
                        ]);
                    echo Html::endTag('div');
                },
            ]);

            // Instructions Card
            echo FormSectionCard::widget([
                'title' => 'Attendee Instructions',
                'content' => $form->field($event, 'attendee_instructions')->textarea([
                        'rows' => 4,
                        'placeholder' => PlaceholderHelper::get('attendee_instructions'),
                    ]) .
                    $form->field($event, 'instructions_reveal')->dropDownList([
                        ContentEvent::REVEAL_IMMEDIATELY => T::t('Immediately after registration'),
                        ContentEvent::REVEAL_24H_BEFORE => T::t('24 hours before event'),
                        ContentEvent::REVEAL_1H_BEFORE => T::t('1 hour before event'),
                        ContentEvent::REVEAL_ON_CHECKIN => T::t('At check-in'),
                    ]),
            ]);

            // SEO Card
            echo SeoSettingsCard::widget([
                'form' => $form,
                'model' => $content,
                'titleSourceId' => 'content-title',
            ]);

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-md-4']);

            // Status Card
            echo FormSectionCard::widget([
                'title' => 'Status',
                'content' => $form->field($content, 'status')->dropDownList(Content::getStatusOptions()) .
                    $form->field($event, 'event_status')->dropDownList([
                        ContentEvent::EVENT_STATUS_SCHEDULED => T::t('Scheduled'),
                        ContentEvent::EVENT_STATUS_POSTPONED => T::t('Postponed'),
                        ContentEvent::EVENT_STATUS_COMPLETED => T::t('Completed'),
                        ContentEvent::EVENT_STATUS_CANCELLED => T::t('Cancelled'),
                    ]) .
                    $form->field($content, 'is_featured')->checkbox(),
            ]);

            // Featured Image Card
            echo FormSectionCard::widget([
                'title' => 'Featured Image',
                'body' => function() use ($form, $content) {
                    if (!empty($content->featured_image)) {
                        echo Html::beginTag('div', ['class' => 'current-featured-image mb-3']);
                            echo Html::img($content->getFeaturedImageThumbUrl(), [
                                'class' => 'img-fluid rounded',
                                'style' => 'max-height: 200px',
                            ]);
                            echo Html::beginTag('div', ['class' => 'mt-2']);
                                echo Html::button(
                                    Html::tag('i', '', ['class' => 'fas fa-trash me-1']) . T::t('Remove'),
                                    [
                                        'class' => 'btn btn-sm btn-outline-danger',
                                        'type' => 'button',
                                        'id' => 'remove-featured-image-btn',
                                    ]
                                );
                            echo Html::endTag('div');
                        echo Html::endTag('div');
                        echo Html::hiddenInput('remove_featured_image', '0', ['id' => 'remove-featured-image']);
                    }

                    echo $form->field($content, 'featuredImageFile')->fileInput([
                        'accept' => 'image/*',
                        'class' => 'form-control',
                    ])->hint(T::t('Upload JPG, PNG, GIF or WebP. Max 5MB.'));
                },
            ]);

            // Registration Settings Card
            echo FormSectionCard::widget([
                'title' => 'Registration',
                'body' => function() use ($form, $event) {
                    echo $form->field($event, 'visibility')->dropDownList([
                        ContentEvent::VISIBILITY_PUBLIC => T::t('Public'),
                        ContentEvent::VISIBILITY_UNLISTED => T::t('Unlisted'),
                        ContentEvent::VISIBILITY_PRIVATE => T::t('Private (password protected)'),
                    ]);

                    echo Html::beginTag('div', ['id' => 'password-field', 'style' => $event->visibility === ContentEvent::VISIBILITY_PRIVATE ? '' : 'display: none;']);
                        echo $form->field($event, 'password')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('password')]);
                    echo Html::endTag('div');

                    echo $form->field($event, 'registration_type')->dropDownList([
                        ContentEvent::REGISTRATION_OPEN => T::t('Open (instant confirmation)'),
                        ContentEvent::REGISTRATION_APPROVAL => T::t('Requires approval'),
                        ContentEvent::REGISTRATION_INVITE_ONLY => T::t('Invite only'),
                        ContentEvent::REGISTRATION_DISABLED => T::t('Disabled'),
                    ]);

                    echo $form->field($event, 'capacity')->input('number', ['min' => 0, 'placeholder' => PlaceholderHelper::get('capacity')]);

                    echo $form->field($event, 'waitlist_enabled')->checkbox();

                    echo $form->field($event, 'registration_deadline')->input('datetime-local', [
                        'value' => $event->registration_deadline ? date('Y-m-d\TH:i', strtotime($event->registration_deadline)) : '',
                    ]);
                },
            ]);

            // Seat Layout Card
            echo FormSectionCard::widget([
                'title' => 'Seat Selection',
                'body' => function() use ($form, $event) {
                    $layoutOptions = ['' => T::t('No seat selection')];
                    $layouts = EventSeatLayout::templates()->all();
                    foreach ($layouts as $layout) {
                        $layoutOptions[$layout->id] = $layout->name . ' (' . $layout->total_seats . ' ' . T::t('seats') . ')';
                    }

                    echo $form->field($event, 'seat_layout_id')->dropDownList($layoutOptions)
                        ->hint(T::t('Select a seat layout to enable seat selection during registration.'));

                    if (!empty($layouts)) {
                        echo Html::a(
                            Html::tag('i', '', ['class' => 'fas fa-external-link-alt me-1']) . T::t('Manage Layouts'),
                            ['/admin/seat-layouts'],
                            ['class' => 'btn btn-sm btn-outline-secondary', 'target' => '_blank']
                        );
                    } else {
                        echo Html::tag('div',
                            Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']) .
                            T::t('No seat layouts available.') . ' ' .
                            Html::a(T::t('Create one'), ['/admin/seat-layouts/create'], ['target' => '_blank']),
                            ['class' => 'alert alert-info py-2 mb-0']
                        );
                    }
                },
            ]);

            // Attachments
            echo AttachmentsCard::widget([
                'entityType' => 'ContentEvent',
                'entityId' => $event->isNewRecord ? null : $event->id,
            ]);

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $event->isNewRecord,
                'entityName' => 'Event',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');

// JavaScript for toggling fields
$js = <<<JS
$(document).ready(function() {
    // Toggle online/venue fields
    $('#contentevent-is_online').on('change', function() {
        if ($(this).is(':checked')) {
            $('#online-fields').show();
            $('#venue-fields').hide();
        } else {
            $('#online-fields').hide();
            $('#venue-fields').show();
        }
    });

    // Toggle password field
    $('#contentevent-visibility').on('change', function() {
        if ($(this).val() === 'private') {
            $('#password-field').show();
        } else {
            $('#password-field').hide();
        }
    });

    // Remove featured image handler
    $('#remove-featured-image-btn').on('click', function() {
        if (confirm('Are you sure you want to remove the featured image?')) {
            $('#remove-featured-image').val('1');
            $('.current-featured-image').fadeOut();
        }
    });
});
JS;
$this->registerJs($js);
