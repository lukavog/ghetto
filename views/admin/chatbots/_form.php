<?php

/**
 * Admin chatbot form partial
 *
 * @var \yii\web\View $this
 * @var \app\models\ChatBot $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\models\ChatBot;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\AttachmentsCard;
use app\widgets\admin\FormSectionCard;

// Get current JSON values as arrays for form
$urlPatternsText = implode("\n", $model->getUrlPatternsArray());
$allowedRolesArray = $model->getAllowedRolesArray();
$contentAwarenessArray = array_keys(array_filter($model->getContentAwarenessArray()));
$positionArray = $model->getPositionArray();

echo Html::beginTag('div', ['class' => 'chatbot-form']);

    $form = ActiveForm::begin(['options' => ['class' => 'row g-4']]);

        // Basic Info Card
        echo Html::beginTag('div', ['class' => 'col-lg-8']);
            FormSectionCard::begin(['title' => 'Basic Information']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'name')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('name'),
                        ])->hint(T::t('Internal identifier, not shown to users.'));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'title')->textInput([
                            'maxlength' => true,
                            'placeholder' => PlaceholderHelper::get('title'),
                        ])->hint(T::t('Title shown to users in the chat header.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo $form->field($model, 'description')->textarea([
                    'rows' => 2,
                    'placeholder' => PlaceholderHelper::get('description'),
                ])->hint(T::t('Internal description for admin reference.'));

                echo $form->field($model, 'system_prompt')->textarea([
                    'rows' => 6,
                    'placeholder' => PlaceholderHelper::get('system_prompt'),
                ])->hint(T::t('Instructions that define the chatbot\'s personality and behavior. This is the "system message" sent to the AI.'));

                echo $form->field($model, 'welcome_message')->textarea([
                    'rows' => 2,
                    'placeholder' => PlaceholderHelper::get('welcome_message'),
                ])->hint(T::t('Initial message shown when chat opens.'));

            FormSectionCard::end();

            // AI Settings Card
            FormSectionCard::begin(['title' => 'AI Settings']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'provider')->dropDownList(
                            ChatBot::getProviderOptions(),
                            ['class' => 'form-select']
                        );
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'model')->textInput([
                            'placeholder' => PlaceholderHelper::get('model'),
                        ])->hint(T::t('e.g., gpt-4o-mini or claude-haiku-3-5-20250219. Empty = use default from config.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'temperature')->textInput([
                            'type' => 'number',
                            'step' => '0.1',
                            'min' => '0',
                            'max' => '2',
                        ])->hint(T::t('0 = deterministic, 2 = creative. Default: 0.7'));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'max_tokens_response')->textInput([
                            'type' => 'number',
                            'min' => '50',
                            'max' => '4000',
                        ])->hint(T::t('Max tokens per response. Default: 500'));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-4']);
                        echo $form->field($model, 'max_tokens_conversation')->textInput([
                            'type' => 'number',
                            'min' => '500',
                            'max' => '16000',
                        ])->hint(T::t('Max context window. Default: 4000'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

            FormSectionCard::end();

            // URL Patterns Card
            FormSectionCard::begin(['title' => 'URL Patterns']);

                echo Html::beginTag('div', ['class' => 'mb-3']);
                    echo Html::label(T::t('URL Patterns'), 'chatbot-url_patterns_text', ['class' => 'form-label']);
                    echo Html::textarea('ChatBot[url_patterns_text]', $urlPatternsText, [
                        'class' => 'form-control font-monospace',
                        'id' => 'chatbot-url_patterns_text',
                        'rows' => 4,
                        'placeholder' => "/events/*\n/blog/*\n/shop/*",
                    ]);
                    echo Html::tag('div', T::t('One pattern per line. Use * as wildcard. Empty = default chatbot for all pages without specific patterns.'), ['class' => 'form-text']);
                echo Html::endTag('div');

            FormSectionCard::end();

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Display Settings Card
            FormSectionCard::begin(['title' => 'Display Settings']);

                echo $form->field($model, 'display_type')->dropDownList(
                    ChatBot::getDisplayTypeOptions(),
                    ['class' => 'form-select']
                );

                echo Html::beginTag('div', ['class' => 'mb-3']);
                    echo Html::label(T::t('Widget Position'), 'chatbot-widget_position', ['class' => 'form-label']);
                    echo Html::dropDownList('ChatBot[widget_position]', $positionArray['position'] ?? 'bottom-right', [
                        'bottom-right' => T::t('Bottom Right'),
                        'bottom-left' => T::t('Bottom Left'),
                        'top-right' => T::t('Top Right'),
                        'top-left' => T::t('Top Left'),
                    ], ['class' => 'form-select', 'id' => 'chatbot-widget_position']);
                    echo Html::tag('div', T::t('Position for floating widget.'), ['class' => 'form-text']);
                echo Html::endTag('div');

                echo $form->field($model, 'sort_order')->textInput([
                    'type' => 'number',
                    'min' => '0',
                ])->hint(T::t('Lower = higher priority for URL matching.'));

                echo $form->field($model, 'status')->dropDownList([
                    ChatBot::STATUS_ACTIVE => T::t('Active'),
                    ChatBot::STATUS_INACTIVE => T::t('Inactive'),
                ], ['class' => 'form-select']);

            FormSectionCard::end();

            // Rate Limits Card
            FormSectionCard::begin(['title' => 'Rate Limits']);

                echo $form->field($model, 'rate_limit_hour')->textInput([
                    'type' => 'number',
                    'min' => '1',
                ])->hint(T::t('Max messages per user per hour.'));

                echo $form->field($model, 'rate_limit_day')->textInput([
                    'type' => 'number',
                    'min' => '1',
                ])->hint(T::t('Max messages per user per day.'));

            FormSectionCard::end();

            // Access Control Card
            FormSectionCard::begin(['title' => 'Access Control']);

                echo Html::beginTag('div', ['class' => 'mb-3']);
                    echo Html::label(T::t('Allowed Roles'), null, ['class' => 'form-label']);
                    echo Html::tag('div', T::t('Leave empty for public access.'), ['class' => 'form-text mb-2']);
                    foreach (ChatBot::getAvailableRoles() as $role => $label) {
                        echo Html::beginTag('div', ['class' => 'form-check']);
                            echo Html::checkbox('ChatBot[allowed_roles_array][]', in_array($role, $allowedRolesArray), [
                                'value' => $role,
                                'class' => 'form-check-input',
                                'id' => 'role-' . $role,
                            ]);
                            echo Html::label($label, 'role-' . $role, ['class' => 'form-check-label']);
                        echo Html::endTag('div');
                    }
                echo Html::endTag('div');

            FormSectionCard::end();

            // Content Awareness Card
            FormSectionCard::begin(['title' => 'Content Awareness']);

                echo Html::tag('div', T::t('Select content types the bot can reference in conversations.'), ['class' => 'form-text mb-2']);
                foreach (ChatBot::getContentTypeOptions() as $type => $label) {
                    echo Html::beginTag('div', ['class' => 'form-check']);
                        echo Html::checkbox('ChatBot[content_awareness_array][]', in_array($type, $contentAwarenessArray), [
                            'value' => $type,
                            'class' => 'form-check-input',
                            'id' => 'content-' . $type,
                        ]);
                        echo Html::label($label, 'content-' . $type, ['class' => 'form-check-label']);
                    echo Html::endTag('div');
                }

            FormSectionCard::end();

            // Attachments (instructions, schema, context files)
            echo AttachmentsCard::widget([
                'entityType' => 'ChatBot',
                'entityId' => $model->isNewRecord ? null : $model->id,
                'title' => T::t('Knowledge Files'),
            ]);

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'ChatBot',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');
