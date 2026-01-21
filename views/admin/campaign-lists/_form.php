<?php

/**
 * Campaign List Form
 *
 * @var yii\web\View $this
 * @var app\models\EmailCampaignList $model
 * @var array $organizations
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

$criteria = $model->getCriteriaArray();
$sources = $criteria['sources'] ?? [];
$filters = $criteria['filters'] ?? [];

echo Html::beginTag('div', ['class' => 'campaign-list-form']);

    $form = ActiveForm::begin([
        'id' => 'campaign-list-form',
        'options' => ['class' => 'needs-validation'],
    ]);

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-md-8']);

            // Basic Info Card
            FormSectionCard::begin(['title' => 'Basic Information']);

                echo $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => PlaceholderHelper::get('name')]);

                echo $form->field($model, 'description')->textarea(['rows' => 3, 'placeholder' => PlaceholderHelper::get('description')]);

            FormSectionCard::end();

            // Audience Sources Card
            FormSectionCard::begin(['title' => 'Audience Sources']);

                echo Html::tag('p', T::t('Select which sources to include in this list:'), ['class' => 'text-muted']);

                // Subscribers
                echo Html::beginTag('div', ['class' => 'form-check mb-3']);
                    echo Html::checkbox('sources[subscribers]', !empty($sources['subscribers']), [
                        'class' => 'form-check-input',
                        'id' => 'source-subscribers',
                    ]);
                    echo Html::label(
                        Html::tag('i', '', ['class' => 'fas fa-envelope me-2 text-info']) . T::t('Newsletter Subscribers'),
                        'source-subscribers',
                        ['class' => 'form-check-label']
                    );
                    echo Html::tag('div', T::t('People who subscribed to your newsletter.'), ['class' => 'form-text']);
                echo Html::endTag('div');

                // CRM Contacts
                echo Html::beginTag('div', ['class' => 'form-check mb-3']);
                    echo Html::checkbox('sources[contacts]', !empty($sources['contacts']), [
                        'class' => 'form-check-input',
                        'id' => 'source-contacts',
                    ]);
                    echo Html::label(
                        Html::tag('i', '', ['class' => 'fas fa-address-book me-2 text-success']) . T::t('CRM Contacts'),
                        'source-contacts',
                        ['class' => 'form-check-label']
                    );
                    echo Html::tag('div', T::t('Contacts from your CRM with marketing consent.'), ['class' => 'form-text']);
                echo Html::endTag('div');

                // Registered Users
                echo Html::beginTag('div', ['class' => 'form-check mb-3']);
                    echo Html::checkbox('sources[users]', !empty($sources['users']), [
                        'class' => 'form-check-input',
                        'id' => 'source-users',
                    ]);
                    echo Html::label(
                        Html::tag('i', '', ['class' => 'fas fa-users me-2 text-primary']) . T::t('Registered Users'),
                        'source-users',
                        ['class' => 'form-check-label']
                    );
                    echo Html::tag('div', T::t('Users who have registered on the site.'), ['class' => 'form-text']);
                echo Html::endTag('div');

            FormSectionCard::end();

            // Filters Card
            FormSectionCard::begin(['title' => 'Filters (Optional)']);

                echo Html::tag('p', T::t('Optionally filter recipients based on criteria:'), ['class' => 'text-muted']);

                echo Html::beginTag('div', ['class' => 'row']);

                    // Contact type filter
                    echo Html::beginTag('div', ['class' => 'col-md-6 mb-3']);
                        echo Html::label(T::t('Contact Type'), 'filter-contact-type', ['class' => 'form-label']);
                        echo Html::dropDownList('filters[contact_type]', $filters['contact_type'] ?? '', [
                            '' => T::t('All types'),
                            'lead' => T::t('Lead'),
                            'customer' => T::t('Customer'),
                            'partner' => T::t('Partner'),
                        ], ['class' => 'form-select', 'id' => 'filter-contact-type']);
                    echo Html::endTag('div');

                    // User role filter
                    echo Html::beginTag('div', ['class' => 'col-md-6 mb-3']);
                        echo Html::label(T::t('User Role'), 'filter-user-role', ['class' => 'form-label']);
                        echo Html::dropDownList('filters[user_role]', $filters['user_role'] ?? '', [
                            '' => T::t('All roles'),
                            'user' => T::t('User'),
                            'moderator' => T::t('Moderator'),
                            'admin' => T::t('Admin'),
                        ], ['class' => 'form-select', 'id' => 'filter-user-role']);
                    echo Html::endTag('div');

                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'row']);

                    // Subscribed after
                    echo Html::beginTag('div', ['class' => 'col-md-6 mb-3']);
                        echo Html::label(T::t('Subscribed After'), 'filter-subscribed-after', ['class' => 'form-label']);
                        echo Html::input('date', 'filters[subscribed_after]', $filters['subscribed_after'] ?? '', [
                            'class' => 'form-control',
                            'id' => 'filter-subscribed-after',
                        ]);
                    echo Html::endTag('div');

                    // Tag filter
                    echo Html::beginTag('div', ['class' => 'col-md-6 mb-3']);
                        echo Html::label(T::t('Has Tag'), 'filter-tag', ['class' => 'form-label']);
                        echo Html::textInput('filters[tag]', $filters['tag'] ?? '', [
                            'class' => 'form-control',
                            'id' => 'filter-tag',
                            'placeholder' => PlaceholderHelper::get('tag'),
                        ]);
                    echo Html::endTag('div');

                echo Html::endTag('div');

            FormSectionCard::end();

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-md-4']);

            // Organization Card (if multi-tenant)
            if (!empty($organizations)) {
                FormSectionCard::begin(['title' => 'Organization']);

                    $orgOptions = ['' => T::t('Site-wide list')] + $organizations;
                    echo $form->field($model, 'organization_id')->dropDownList($orgOptions)
                        ->hint(T::t('Organization lists can only be used by that organization\'s campaigns.'));

                FormSectionCard::end();
            }

            // Recipient Preview Card
            FormSectionCard::begin(['title' => 'Recipient Preview']);

                echo Html::beginTag('div', ['class' => 'text-center py-3', 'id' => 'recipient-preview']);
                    echo Html::tag('h3', $model->recipient_count, ['class' => 'mb-0', 'id' => 'recipient-count']);
                    echo Html::tag('small', T::t('estimated recipients'), ['class' => 'text-muted']);
                echo Html::endTag('div');

                echo Html::button(
                    Html::tag('i', '', ['class' => 'fas fa-sync me-1']) . T::t('Refresh Count'),
                    ['class' => 'btn btn-sm btn-outline-secondary w-100', 'id' => 'refresh-count-btn', 'type' => 'button']
                );

            FormSectionCard::end();

            // Help Card
            FormSectionCard::begin(['title' => 'About Lists']);

                echo Html::tag('p', T::t('Lists are reusable audience segments. When you create a campaign, you can select one or more lists as recipients.'), ['class' => 'small text-muted mb-2']);
                echo Html::tag('p', T::t('Lists are dynamic - the recipient count is recalculated when you sync the list or use it in a campaign.'), ['class' => 'small text-muted mb-0']);

            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'List',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');

// JavaScript for count refresh
$js = <<<JS
$(document).ready(function() {
    $('#refresh-count-btn').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true);

        var sources = {};
        $('input[name^="sources"]').each(function() {
            var name = $(this).attr('name').match(/\[([^\]]+)\]/)[1];
            sources[name] = $(this).is(':checked');
        });

        var filters = {};
        $('input[name^="filters"], select[name^="filters"]').each(function() {
            var name = $(this).attr('name').match(/\[([^\]]+)\]/)[1];
            filters[name] = $(this).val();
        });

        // For now, just show a placeholder
        $('#recipient-count').text('...');

        setTimeout(function() {
            // This would normally be an AJAX call
            btn.prop('disabled', false);
            $('#recipient-count').text('0');
        }, 500);
    });
});
JS;
$this->registerJs($js);
