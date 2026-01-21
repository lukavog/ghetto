<?php

/**
 * Campaign Form
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaign $model
 * @var array $organizations
 * @var array $lists
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\helpers\ConfigHelper;
use app\models\EmailCampaign;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\BlockEditorCard;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'campaign-form']);

    $form = ActiveForm::begin([
        'id' => 'campaign-form',
        'options' => ['class' => 'needs-validation'],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-md-8']);

            // Basic Info Card
            FormSectionCard::begin(['title' => 'Basic Information']);

                echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);

                echo $form->field($model, 'subject')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('subject')]);

                echo $form->field($model, 'preview_text')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('preview_text')]);

            FormSectionCard::end();

            // Sender Info Card
            FormSectionCard::begin(['title' => 'Sender Information']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'from_name')->textInput([
                            'maxlength' => true,
                            'placeholder' => ConfigHelper::getSenderName(),
                        ])->hint(T::t('Leave empty to use default: {name}', ['name' => ConfigHelper::getSenderName()]));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'from_email')->textInput([
                            'maxlength' => true,
                            'placeholder' => ConfigHelper::getSenderEmail(),
                        ])->hint(T::t('Leave empty to use default: {email}', ['email' => ConfigHelper::getSenderEmail()]));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'reply_to')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('email')]);

            FormSectionCard::end();

            // Email Content Card
            echo BlockEditorCard::widget([
                'model' => $model,
                'attribute' => 'content_blocks',
                'inputName' => 'EmailCampaign[content_blocks]',
                'title' => 'Email Content',
                'icon' => 'fas fa-envelope',
                'placeholder' => 'Write your email content...',
                'autofocus' => false,
            ]);

            // Plain Text Version Card
            FormSectionCard::begin(['title' => 'Plain Text Version']);

                echo $form->field($model, 'content_text')->textarea([
                    'rows' => 6,
                    'placeholder' => PlaceholderHelper::get('content_text'),
                ])->hint(T::t('If left empty, plain text will be auto-generated from the HTML content.'));

            FormSectionCard::end();

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-md-4']);

            // Organization Card (if multi-tenant)
            if (!empty($organizations)) {
                FormSectionCard::begin(['title' => 'Organization']);

                    $orgOptions = ['' => T::t('Site-wide campaign')] + $organizations;
                    echo $form->field($model, 'organization_id')->dropDownList($orgOptions)
                        ->hint(T::t('Organization campaigns use the organization\'s SMTP settings.'));

                FormSectionCard::end();
            }

            // Audience Card
            FormSectionCard::begin(['title' => 'Audience']);

                // Saved lists
                if (!empty($lists)) {
                    echo Html::tag('label', T::t('Saved Lists'), ['class' => 'form-label']);
                    echo Html::beginTag('div', ['class' => 'mb-3']);
                        foreach ($lists as $listId => $listName) {
                            $checked = in_array($listId, $model->getListIds());
                            echo Html::beginTag('div', ['class' => 'form-check']);
                                echo Html::checkbox("lists[{$listId}]", $checked, [
                                    'class' => 'form-check-input list-checkbox',
                                    'value' => $listId,
                                    'id' => 'list-' . $listId,
                                ]);
                                echo Html::label($listName, 'list-' . $listId, ['class' => 'form-check-label']);
                            echo Html::endTag('div');
                        }
                    echo Html::endTag('div');

                    echo Html::tag('hr');
                }

                // Or build from sources
                echo Html::tag('label', T::t('Or select sources'), ['class' => 'form-label']);
                echo Html::beginTag('div', ['class' => 'mb-3']);
                    echo Html::beginTag('div', ['class' => 'form-check']);
                        echo Html::checkbox('sources[subscribers]', false, [
                            'class' => 'form-check-input source-checkbox',
                            'id' => 'source-subscribers',
                        ]);
                        echo Html::label(T::t('Newsletter Subscribers'), 'source-subscribers', ['class' => 'form-check-label']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'form-check']);
                        echo Html::checkbox('sources[contacts]', false, [
                            'class' => 'form-check-input source-checkbox',
                            'id' => 'source-contacts',
                        ]);
                        echo Html::label(T::t('CRM Contacts'), 'source-contacts', ['class' => 'form-check-label']);
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'form-check']);
                        echo Html::checkbox('sources[users]', false, [
                            'class' => 'form-check-input source-checkbox',
                            'id' => 'source-users',
                        ]);
                        echo Html::label(T::t('Registered Users'), 'source-users', ['class' => 'form-check-label']);
                    echo Html::endTag('div');
                echo Html::endTag('div');

                // Recipient count
                echo Html::beginTag('div', ['class' => 'alert alert-info py-2', 'id' => 'recipient-count']);
                    echo Html::tag('i', '', ['class' => 'fas fa-users me-2']);
                    echo Html::tag('span', T::t('{count} recipients', ['count' => $model->total_recipients]), ['id' => 'recipient-count-text']);
                echo Html::endTag('div');

                echo Html::button(
                    Html::tag('i', '', ['class' => 'fas fa-sync me-1']) . T::t('Recalculate'),
                    ['class' => 'btn btn-sm btn-outline-secondary', 'id' => 'recalculate-btn', 'type' => 'button']
                );

            FormSectionCard::end();

            // Linked Entity Card
            FormSectionCard::begin(['title' => 'Link to Content']);

                echo $form->field($model, 'linked_entity_type')->dropDownList([
                    '' => T::t('None'),
                    'content' => T::t('Blog/Content'),
                    'event' => T::t('Event'),
                    'product' => T::t('Product'),
                ], ['id' => 'linked-entity-type']);

                echo Html::beginTag('div', ['id' => 'linked-entity-id-wrapper', 'style' => $model->linked_entity_type ? '' : 'display: none']);
                    echo $form->field($model, 'linked_entity_id')->textInput(['type' => 'number', 'min' => 1])
                        ->hint(T::t('Enter the ID of the content to link'));
                echo Html::endTag('div');

                echo Html::tag('small', T::t('Linked content can auto-populate the email with title, description, and image.'), ['class' => 'text-muted']);

            FormSectionCard::end();

            // Campaign Type Card
            FormSectionCard::begin(['title' => 'Campaign Type']);

                echo $form->field($model, 'type')->dropDownList([
                    EmailCampaign::TYPE_MANUAL => T::t('Manual'),
                    EmailCampaign::TYPE_SCHEDULED => T::t('Scheduled'),
                ], ['id' => 'campaign-type']);

                echo Html::beginTag('div', ['id' => 'scheduled-at-wrapper', 'style' => $model->type === EmailCampaign::TYPE_SCHEDULED ? '' : 'display: none']);
                    echo $form->field($model, 'scheduled_at')->input('datetime-local', [
                        'value' => $model->scheduled_at ? date('Y-m-d\TH:i', strtotime($model->scheduled_at)) : '',
                    ]);
                echo Html::endTag('div');

            FormSectionCard::end();

            // Merge Tags Reference
            FormSectionCard::begin(['title' => 'Merge Tags']);

                echo Html::tag('small', T::t('Use these tags in your content:'), ['class' => 'd-block mb-2 text-muted']);
                $mergeTags = [
                    '{{email}}' => T::t('Recipient email'),
                    '{{name}}' => T::t('Recipient name'),
                    '{{first_name}}' => T::t('First name'),
                    '{{site_name}}' => T::t('Site name'),
                ];
                echo Html::beginTag('ul', ['class' => 'list-unstyled small mb-0']);
                    foreach ($mergeTags as $tag => $desc) {
                        echo Html::tag('li', Html::tag('code', $tag) . ' - ' . $desc);
                    }
                echo Html::endTag('ul');

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Campaign',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');

// JavaScript
$recalculateUrl = \yii\helpers\Url::to(['get-recipient-count']);
$js = <<<JS
$(document).ready(function() {
    // Toggle linked entity ID field
    $('#linked-entity-type').on('change', function() {
        if ($(this).val()) {
            $('#linked-entity-id-wrapper').show();
        } else {
            $('#linked-entity-id-wrapper').hide();
        }
    });

    // Toggle scheduled_at field
    $('#campaign-type').on('change', function() {
        if ($(this).val() === 'scheduled') {
            $('#scheduled-at-wrapper').show();
        } else {
            $('#scheduled-at-wrapper').hide();
        }
    });

    // Recalculate recipient count
    $('#recalculate-btn').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true);

        var lists = [];
        $('.list-checkbox:checked').each(function() {
            lists.push($(this).val());
        });

        var sources = [];
        $('.source-checkbox:checked').each(function() {
            sources.push($(this).attr('id').replace('source-', ''));
        });

        $.ajax({
            url: '{$recalculateUrl}',
            type: 'POST',
            data: {
                lists: lists,
                sources: sources,
                _csrf: yii.getCsrfToken()
            },
            success: function(response) {
                if (response.count !== undefined) {
                    $('#recipient-count-text').text(response.count + ' recipients');
                }
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
});
JS;
$this->registerJs($js);
