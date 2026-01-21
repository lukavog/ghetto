<?php

/**
 * Pixel Form View
 *
 * @var yii\web\View $this
 * @var app\models\Pixel $model
 */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\models\Pixel;
use app\widgets\admin\AdminFormSubmit;
use app\widgets\admin\FormSectionCard;

echo Html::beginTag('div', ['class' => 'pixel-form']);

    $form = ActiveForm::begin();

    echo Html::beginTag('div', ['class' => 'row']);

        // Main content
        echo Html::beginTag('div', ['class' => 'col-lg-8']);

            // Provider & Identification
            FormSectionCard::begin(['title' => 'Pixel Configuration']);

                echo $form->field($model, 'name')->textInput([
                    'maxlength' => true,
                    'placeholder' => PlaceholderHelper::get('name'),
                ])->hint(T::t('A descriptive name for this pixel configuration.'));

                echo $form->field($model, 'provider')->dropDownList(
                    Pixel::getProvidersByCategory(),
                    [
                        'id' => 'pixel-provider',
                        'prompt' => PlaceholderHelper::forDropdown('provider'),
                    ]
                )->hint(T::t('Select the tracking provider or choose Custom for your own script.'));

                echo Html::beginTag('div', ['id' => 'pixel-id-container']);
                    echo $form->field($model, 'pixel_id')->textInput([
                        'maxlength' => true,
                        'id' => 'pixel-pixel_id',
                    ])->hint(Html::tag('span', '', ['id' => 'pixel-id-help']));
                echo Html::endTag('div');

            FormSectionCard::end();

            // Custom Scripts (shown only for custom provider)
            FormSectionCard::begin([
                'title' => 'Custom Scripts',
                'options' => ['class' => 'card mb-4', 'id' => 'custom-scripts-card', 'style' => $model->provider !== Pixel::PROVIDER_CUSTOM ? 'display:none;' : ''],
            ]);

                echo $form->field($model, 'script_head')->textarea([
                    'rows' => 8,
                    'placeholder' => PlaceholderHelper::get('script_head'),
                    'style' => 'font-family: monospace; font-size: 12px;',
                ])->hint(Html::encode(T::t('Script to inject in the <head> section. Include complete <script> tags.')));

                echo $form->field($model, 'script_body')->textarea([
                    'rows' => 5,
                    'placeholder' => PlaceholderHelper::get('script_body'),
                    'style' => 'font-family: monospace; font-size: 12px;',
                ])->hint(Html::encode(T::t('Optional: Script to inject before </body>. Used for noscript fallbacks.')));

            FormSectionCard::end();

            // Consent & Environment
            FormSectionCard::begin(['title' => 'Consent & Environment']);

                echo Html::beginTag('div', ['class' => 'row']);
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'consent_category')->dropDownList(
                            Pixel::getConsentCategoryLabels()
                        )->hint(T::t('Which cookie consent category is required to load this pixel.'));
                    echo Html::endTag('div');
                    echo Html::beginTag('div', ['class' => 'col-md-6']);
                        echo $form->field($model, 'environment')->dropDownList(
                            Pixel::getEnvironmentLabels()
                        )->hint(T::t('In which environment(s) should this pixel be loaded.'));
                    echo Html::endTag('div');
                echo Html::endTag('div');

                echo Html::beginTag('div', ['class' => 'alert alert-info mb-0']);
                    echo Html::tag('i', '', ['class' => 'fas fa-info-circle me-2']);
                    echo T::t('Consent categories integrate with the Cookie Consent feature. If Cookie Consent is disabled, all pixels will load regardless of their category setting.');
                echo Html::endTag('div');

            FormSectionCard::end();

        echo Html::endTag('div');

        // Sidebar
        echo Html::beginTag('div', ['class' => 'col-lg-4']);

            // Status & Settings
            FormSectionCard::begin(['title' => 'Settings']);

                echo $form->field($model, 'status')->dropDownList(
                    array_filter(Pixel::getStatusLabels(), function ($key) {
                        return $key !== Pixel::STATUS_DELETED;
                    }, ARRAY_FILTER_USE_KEY)
                );

                echo $form->field($model, 'is_active')->checkbox();

                echo $form->field($model, 'sort_order')->textInput([
                    'type' => 'number',
                    'min' => 0,
                ])->hint(T::t('Lower numbers appear first. Used for admin display order.'));

            FormSectionCard::end();

            // Provider Help
            FormSectionCard::begin([
                'title' => 'Provider Info',
                'options' => ['class' => 'card mb-4', 'id' => 'provider-help-card', 'style' => 'display:none;'],
            ]);
                echo Html::tag('div', '', ['id' => 'provider-help-content']);
            FormSectionCard::end();

            // Submit
            echo AdminFormSubmit::widget([
                'isNewRecord' => $model->isNewRecord,
                'entityName' => 'Pixel',
                'showCancel' => true,
                'cancelUrl' => ['index'],
            ]);

        echo Html::endTag('div');

    echo Html::endTag('div');

    ActiveForm::end();

echo Html::endTag('div');

// JavaScript for dynamic form behavior
$helpTexts = json_encode([
    Pixel::PROVIDER_FACEBOOK => T::t('Facebook Pixel tracks conversions and builds audiences for ad targeting. Get your Pixel ID from Facebook Events Manager.'),
    Pixel::PROVIDER_GA4 => T::t('Google Analytics 4 provides comprehensive website analytics. Find your Measurement ID in GA4 Admin > Data Streams.'),
    Pixel::PROVIDER_GTM => T::t('Google Tag Manager is a container for managing multiple tags. Get your Container ID from GTM workspace.'),
    Pixel::PROVIDER_TIKTOK => T::t('TikTok Pixel tracks ad performance and conversions. Find your Pixel ID in TikTok Ads Manager.'),
    Pixel::PROVIDER_LINKEDIN => T::t('LinkedIn Insight Tag tracks conversions and website demographics. Get your Partner ID from LinkedIn Campaign Manager.'),
    Pixel::PROVIDER_PINTEREST => T::t('Pinterest Tag tracks conversions and builds audiences. Get your Tag ID from Pinterest Ads Manager.'),
    Pixel::PROVIDER_TWITTER => T::t('Twitter/X Pixel tracks ad performance. Get your Pixel ID from Twitter Ads Manager.'),
    Pixel::PROVIDER_SNAPCHAT => T::t('Snapchat Pixel tracks conversions. Get your Pixel ID from Snapchat Ads Manager.'),
    Pixel::PROVIDER_KLAVIYO => T::t('Klaviyo provides email marketing integration. Find your Company ID in Klaviyo account settings.'),
    Pixel::PROVIDER_CRITEO => T::t('Criteo enables retargeting campaigns. Get your Account ID from Criteo Management Center.'),
    Pixel::PROVIDER_BING => T::t('Microsoft/Bing UET Tag tracks conversions across Microsoft Advertising. Get your Tag ID from Microsoft Advertising.'),
    Pixel::PROVIDER_REDDIT => T::t('Reddit Pixel tracks conversions from Reddit ads. Get your Pixel ID from Reddit Ads.'),
    Pixel::PROVIDER_CUSTOM => T::t('Use custom scripts to add any tracking code not supported by the built-in providers. You are responsible for the script content.'),
]);

$pixelIdHelps = json_encode([
    Pixel::PROVIDER_FACEBOOK => Pixel::getPixelIdHelp(Pixel::PROVIDER_FACEBOOK),
    Pixel::PROVIDER_GA4 => Pixel::getPixelIdHelp(Pixel::PROVIDER_GA4),
    Pixel::PROVIDER_GTM => Pixel::getPixelIdHelp(Pixel::PROVIDER_GTM),
    Pixel::PROVIDER_TIKTOK => Pixel::getPixelIdHelp(Pixel::PROVIDER_TIKTOK),
    Pixel::PROVIDER_LINKEDIN => Pixel::getPixelIdHelp(Pixel::PROVIDER_LINKEDIN),
    Pixel::PROVIDER_PINTEREST => Pixel::getPixelIdHelp(Pixel::PROVIDER_PINTEREST),
    Pixel::PROVIDER_TWITTER => Pixel::getPixelIdHelp(Pixel::PROVIDER_TWITTER),
    Pixel::PROVIDER_SNAPCHAT => Pixel::getPixelIdHelp(Pixel::PROVIDER_SNAPCHAT),
    Pixel::PROVIDER_KLAVIYO => Pixel::getPixelIdHelp(Pixel::PROVIDER_KLAVIYO),
    Pixel::PROVIDER_CRITEO => Pixel::getPixelIdHelp(Pixel::PROVIDER_CRITEO),
    Pixel::PROVIDER_BING => Pixel::getPixelIdHelp(Pixel::PROVIDER_BING),
    Pixel::PROVIDER_REDDIT => Pixel::getPixelIdHelp(Pixel::PROVIDER_REDDIT),
]);

$customProvider = Pixel::PROVIDER_CUSTOM;

$js = <<<JS
(function() {
    var helpTexts = {$helpTexts};
    var pixelIdHelps = {$pixelIdHelps};
    var customProvider = '{$customProvider}';

    var providerSelect = document.getElementById('pixel-provider');
    var pixelIdContainer = document.getElementById('pixel-id-container');
    var customScriptsCard = document.getElementById('custom-scripts-card');
    var providerHelpCard = document.getElementById('provider-help-card');
    var providerHelpContent = document.getElementById('provider-help-content');
    var pixelIdHelp = document.getElementById('pixel-id-help');

    function updateForm() {
        var provider = providerSelect.value;

        // Show/hide custom scripts card
        if (provider === customProvider) {
            customScriptsCard.style.display = 'block';
            pixelIdContainer.style.display = 'none';
        } else {
            customScriptsCard.style.display = 'none';
            pixelIdContainer.style.display = 'block';
        }

        // Update pixel ID help text
        if (pixelIdHelps[provider]) {
            pixelIdHelp.textContent = pixelIdHelps[provider];
        } else {
            pixelIdHelp.textContent = '';
        }

        // Show/hide provider help card
        if (helpTexts[provider]) {
            providerHelpCard.style.display = 'block';
            providerHelpContent.textContent = helpTexts[provider];
        } else {
            providerHelpCard.style.display = 'none';
        }
    }

    providerSelect.addEventListener('change', updateForm);

    // Initialize on page load
    updateForm();
})();
JS;

$this->registerJs($js);
