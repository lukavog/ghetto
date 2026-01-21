<?php

namespace app\widgets\admin;

use Yii;
use yii\base\Widget;
use yii\bootstrap5\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use app\helpers\T;
use app\helpers\PlaceholderHelper;
use app\helpers\ConfigHelper;

/**
 * SeoSettingsCard Widget
 *
 * Admin widget for managing SEO meta fields with real-time validation,
 * character counters, and Google SERP preview.
 *
 * Features:
 * - Character counters with color coding (green/yellow/red)
 * - Google SERP preview (live updating)
 * - Optimal length indicators based on SEO best practices
 * - AI auto-generation button (optional)
 *
 * Usage:
 * ```php
 * // Basic usage
 * echo SeoSettingsCard::widget([
 *     'form' => $form,
 *     'model' => $model,
 * ]);
 *
 * // With custom source fields for AI generation
 * echo SeoSettingsCard::widget([
 *     'form' => $form,
 *     'model' => $model,
 *     'titleSourceId' => 'content-title',
 *     'contentSourceId' => 'content-blocks',
 * ]);
 *
 * // Without AI generation button
 * echo SeoSettingsCard::widget([
 *     'form' => $form,
 *     'model' => $model,
 *     'showAutoGenerate' => false,
 * ]);
 *
 * // Custom preview URL
 * echo SeoSettingsCard::widget([
 *     'form' => $form,
 *     'model' => $model,
 *     'previewUrl' => 'mysite.com/products/example-product',
 * ]);
 * ```
 */
class SeoSettingsCard extends Widget
{
    /**
     * @var \yii\widgets\ActiveForm The form instance (required)
     */
    public $form;

    /**
     * @var \yii\db\ActiveRecord The model with SEO fields (required)
     */
    public $model;

    /**
     * @var string|array URL for SEO generation API
     */
    public $generateUrl = ['/admin/content/generate-seo'];

    /**
     * @var string|null Source field ID to read title from for AI generation
     * If null, will try to auto-detect based on model class
     */
    public $titleSourceId = null;

    /**
     * @var string|null Source field ID to read content from for AI generation
     */
    public $contentSourceId = null;

    /**
     * @var bool Whether to show the AI auto-generate button
     */
    public $showAutoGenerate = true;

    /**
     * @var bool Whether to show the Google SERP preview
     */
    public $showPreview = true;

    /**
     * @var bool Whether to show character counters
     */
    public $showCounters = true;

    /**
     * @var int Max length for meta_description field
     */
    public $descriptionMaxlength = 255;

    /**
     * @var int Number of rows for meta_description textarea
     */
    public $descriptionRows = 2;

    /**
     * @var string Preview URL shown in SERP preview
     * If null, uses site URL
     */
    public $previewUrl = null;

    /**
     * @var string Card title
     */
    public $title = 'SEO Settings';

    /**
     * @var string Card icon class
     */
    public $icon = 'fas fa-search';

    /**
     * @var array Card container options
     */
    public $options = ['class' => 'card mb-4'];

    /**
     * @var bool Whether the card is collapsible
     */
    public $collapsible = false;

    /**
     * @var bool Whether to start collapsed (only if collapsible is true)
     */
    public $collapsed = false;

    // SEO optimal lengths (based on Google guidelines)
    /**
     * @var int Minimum optimal title length
     */
    public $titleOptimalMin = 50;

    /**
     * @var int Maximum optimal title length (Google truncates at ~60)
     */
    public $titleOptimalMax = 60;

    /**
     * @var int Minimum optimal description length
     */
    public $descriptionOptimalMin = 150;

    /**
     * @var int Maximum optimal description length (Google truncates at ~160)
     */
    public $descriptionOptimalMax = 160;

    /**
     * @var string Unique ID for this widget instance
     */
    private $_widgetId;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if (!$this->form) {
            throw new \yii\base\InvalidConfigException('form is required');
        }

        if (!$this->model) {
            throw new \yii\base\InvalidConfigException('model is required');
        }

        $this->_widgetId = $this->getId();

        // Auto-detect title source ID if not set
        if ($this->titleSourceId === null) {
            $this->titleSourceId = $this->getFieldId('title');
        }

        // Set preview URL if not provided
        if ($this->previewUrl === null) {
            $this->previewUrl = Yii::$app->request->hostInfo ?? 'example.com';
            $this->previewUrl = preg_replace('#^https?://#', '', $this->previewUrl);
        }

        // Check if AI generation should be available
        if ($this->showAutoGenerate) {
            $chatbotEnabled = ConfigHelper::get('features.chatbot', Yii::$app->params['features']['chatbot'] ?? false);
            if (!$chatbotEnabled) {
                $this->showAutoGenerate = false;
            }
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        $this->registerAssets();

        $html = '';

        // Card container
        $options = $this->options;
        $options['id'] = 'seo-card-' . $this->_widgetId;
        $html .= Html::beginTag('div', $options);

        // Header
        $html .= $this->renderHeader();

        // Collapsible wrapper
        if ($this->collapsible) {
            $collapseClass = 'collapse' . ($this->collapsed ? '' : ' show');
            $html .= Html::beginTag('div', ['class' => $collapseClass, 'id' => 'seo-collapse-' . $this->_widgetId]);
        }

        // Body
        $html .= Html::beginTag('div', ['class' => 'card-body']);

        // SERP Preview
        if ($this->showPreview) {
            $html .= $this->renderSerpPreview();
        }

        // Form fields
        $html .= $this->renderFields();

        $html .= Html::endTag('div'); // card-body

        // Close collapsible wrapper
        if ($this->collapsible) {
            $html .= Html::endTag('div');
        }

        $html .= Html::endTag('div'); // card

        return $html;
    }

    /**
     * Render card header with optional auto-generate button
     */
    protected function renderHeader()
    {
        $headerClass = 'card-header';
        $headerOptions = ['class' => $headerClass];

        if ($this->showAutoGenerate) {
            $headerOptions['class'] .= ' d-flex justify-content-between align-items-center';
        }

        if ($this->collapsible) {
            $headerOptions['style'] = 'cursor: pointer;';
            $headerOptions['data-bs-toggle'] = 'collapse';
            $headerOptions['data-bs-target'] = '#seo-collapse-' . $this->_widgetId;
        }

        $html = Html::beginTag('div', $headerOptions);

        // Title with icon
        $titleContent = '';
        if ($this->icon) {
            $titleContent .= Html::tag('i', '', ['class' => $this->icon . ' me-2']);
        }
        $titleContent .= T::t($this->title);
        $html .= Html::tag('h5', $titleContent, ['class' => 'mb-0']);

        // Auto-generate button
        if ($this->showAutoGenerate) {
            $html .= Html::button(
                Html::tag('i', '', ['class' => 'fas fa-magic me-1']) . T::t('Auto Generate'),
                [
                    'class' => 'btn btn-sm btn-outline-primary',
                    'id' => 'seo-auto-generate-' . $this->_widgetId,
                    'type' => 'button',
                    'title' => T::t('Generate SEO fields using AI'),
                ]
            );
        }

        // Collapse indicator
        if ($this->collapsible) {
            $iconClass = $this->collapsed ? 'fa-chevron-down' : 'fa-chevron-up';
            $html .= Html::tag('i', '', ['class' => 'fas ' . $iconClass . ' collapse-indicator ms-2']);
        }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Render Google SERP preview
     */
    protected function renderSerpPreview()
    {
        $html = '';

        $html .= Html::beginTag('div', [
            'class' => 'seo-serp-preview mb-4 p-3 bg-light rounded',
            'id' => 'seo-preview-' . $this->_widgetId,
        ]);

        $html .= Html::tag('small', T::t('Google Search Preview'), ['class' => 'text-muted d-block mb-2']);

        // Preview container (mimics Google search result)
        $html .= Html::beginTag('div', ['class' => 'serp-result']);

        // Title (blue link)
        $defaultTitle = $this->model->meta_title ?: T::t('Page Title');
        $html .= Html::tag('div', Html::encode($defaultTitle), [
            'class' => 'serp-title text-primary',
            'id' => 'serp-title-' . $this->_widgetId,
            'style' => 'font-size: 18px; font-weight: 400; line-height: 1.3; cursor: pointer;',
        ]);

        // URL (green)
        $html .= Html::tag('div', Html::encode($this->previewUrl), [
            'class' => 'serp-url text-success',
            'style' => 'font-size: 14px; line-height: 1.5;',
        ]);

        // Description (gray)
        $defaultDesc = $this->model->meta_description ?: T::t('Page description will appear here...');
        $html .= Html::tag('div', Html::encode($defaultDesc), [
            'class' => 'serp-description text-muted',
            'id' => 'serp-description-' . $this->_widgetId,
            'style' => 'font-size: 14px; line-height: 1.58;',
        ]);

        $html .= Html::endTag('div'); // serp-result
        $html .= Html::endTag('div'); // seo-serp-preview

        return $html;
    }

    /**
     * Render SEO form fields with counters
     */
    protected function renderFields()
    {
        $html = '';

        // Meta Title
        $html .= $this->renderFieldWithCounter(
            'meta_title',
            'textInput',
            [
                'maxlength' => true,
                'placeholder' => PlaceholderHelper::get('meta_title'),
                'id' => $this->getFieldId('meta_title'),
                'class' => 'form-control seo-field',
                'data-field' => 'title',
                'data-optimal-min' => $this->titleOptimalMin,
                'data-optimal-max' => $this->titleOptimalMax,
            ],
            $this->titleOptimalMin,
            $this->titleOptimalMax
        );

        // Meta Description
        $html .= $this->renderFieldWithCounter(
            'meta_description',
            'textarea',
            [
                'rows' => $this->descriptionRows,
                'maxlength' => $this->descriptionMaxlength,
                'placeholder' => PlaceholderHelper::get('meta_description'),
                'id' => $this->getFieldId('meta_description'),
                'class' => 'form-control seo-field',
                'data-field' => 'description',
                'data-optimal-min' => $this->descriptionOptimalMin,
                'data-optimal-max' => $this->descriptionOptimalMax,
            ],
            $this->descriptionOptimalMin,
            $this->descriptionOptimalMax
        );

        // Meta Keywords
        $html .= $this->form->field($this->model, 'meta_keywords')->textInput([
            'maxlength' => true,
            'placeholder' => PlaceholderHelper::get('meta_keywords'),
            'id' => $this->getFieldId('meta_keywords'),
        ])->hint(T::t('Comma-separated keywords (optional, less important for modern SEO)'));

        return $html;
    }

    /**
     * Render a field with character counter
     */
    protected function renderFieldWithCounter($attribute, $inputType, $inputOptions, $optimalMin, $optimalMax)
    {
        $html = '';
        $fieldId = $inputOptions['id'];
        $currentLength = mb_strlen($this->model->$attribute ?? '');

        // Determine initial status
        $status = $this->getLengthStatus($currentLength, $optimalMin, $optimalMax);

        $html .= Html::beginTag('div', ['class' => 'mb-3 seo-field-wrapper']);

        // Field
        $html .= $this->form->field($this->model, $attribute)->$inputType($inputOptions)->label(null, ['class' => 'form-label']);

        // Counter row
        $html .= Html::beginTag('div', ['class' => 'd-flex justify-content-between align-items-center mt-1']);

        // Status indicator with tip
        $html .= Html::beginTag('div', ['class' => 'seo-status', 'id' => 'seo-status-' . $fieldId]);
        $html .= $this->renderStatusIndicator($status, $currentLength, $optimalMin, $optimalMax);
        $html .= Html::endTag('div');

        // Character counter
        $counterClass = 'seo-counter badge bg-' . $this->getStatusColor($status);
        $html .= Html::tag('span', $currentLength . '/' . $optimalMax, [
            'class' => $counterClass,
            'id' => 'seo-counter-' . $fieldId,
        ]);

        $html .= Html::endTag('div'); // d-flex

        $html .= Html::endTag('div'); // seo-field-wrapper

        return $html;
    }

    /**
     * Render status indicator with message
     */
    protected function renderStatusIndicator($status, $length, $optimalMin, $optimalMax)
    {
        $icon = $this->getStatusIcon($status);
        $color = $this->getStatusColor($status);
        $message = $this->getStatusMessage($status, $length, $optimalMin, $optimalMax);

        return Html::tag('small',
            Html::tag('i', '', ['class' => $icon . ' me-1']) . $message,
            ['class' => 'text-' . $color]
        );
    }

    /**
     * Determine length status
     */
    protected function getLengthStatus($length, $optimalMin, $optimalMax)
    {
        if ($length === 0) {
            return 'empty';
        }
        if ($length >= $optimalMin && $length <= $optimalMax) {
            return 'optimal';
        }
        if ($length < $optimalMin * 0.6) {
            return 'too_short';
        }
        if ($length < $optimalMin) {
            return 'short';
        }
        if ($length > $optimalMax * 1.3) {
            return 'too_long';
        }
        return 'long';
    }

    /**
     * Get Bootstrap color for status
     */
    protected function getStatusColor($status)
    {
        switch ($status) {
            case 'optimal':
                return 'success';
            case 'short':
            case 'long':
                return 'warning';
            case 'too_short':
            case 'too_long':
            case 'empty':
                return 'danger';
            default:
                return 'secondary';
        }
    }

    /**
     * Get icon for status
     */
    protected function getStatusIcon($status)
    {
        switch ($status) {
            case 'optimal':
                return 'fas fa-check-circle';
            case 'short':
            case 'long':
                return 'fas fa-exclamation-circle';
            case 'too_short':
            case 'too_long':
            case 'empty':
                return 'fas fa-times-circle';
            default:
                return 'fas fa-info-circle';
        }
    }

    /**
     * Get status message
     */
    protected function getStatusMessage($status, $length, $optimalMin, $optimalMax)
    {
        switch ($status) {
            case 'empty':
                return T::t('Empty - add content for better SEO');
            case 'optimal':
                return T::t('Perfect length!');
            case 'too_short':
                return T::t('Too short - aim for {min}-{max} characters', ['min' => $optimalMin, 'max' => $optimalMax]);
            case 'short':
                return T::t('A bit short - {needed} more characters recommended', ['needed' => $optimalMin - $length]);
            case 'long':
                return T::t('Slightly long - may be truncated');
            case 'too_long':
                return T::t('Too long - will be truncated in search results');
            default:
                return '';
        }
    }

    /**
     * Get field ID based on model class name
     */
    protected function getFieldId($attribute)
    {
        $modelClass = (new \ReflectionClass($this->model))->getShortName();
        $prefix = strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $modelClass));
        return $prefix . '-' . str_replace('_', '-', $attribute);
    }

    /**
     * Register CSS and JavaScript
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // CSS
        $css = <<<CSS
.seo-serp-preview .serp-result {
    font-family: Arial, sans-serif;
}
.seo-serp-preview .serp-title {
    text-decoration: none;
}
.seo-serp-preview .serp-title:hover {
    text-decoration: underline;
}
.seo-field-wrapper .form-label {
    margin-bottom: 0.25rem;
}
.seo-counter {
    font-size: 0.75rem;
    font-weight: normal;
}
.seo-status small {
    font-size: 0.75rem;
}
CSS;
        $view->registerCss($css, [], 'seo-settings-card-css');

        // JavaScript configuration
        $config = Json::encode([
            'widgetId' => $this->_widgetId,
            'titleFieldId' => $this->getFieldId('meta_title'),
            'descriptionFieldId' => $this->getFieldId('meta_description'),
            'keywordsFieldId' => $this->getFieldId('meta_keywords'),
            'titleSourceId' => $this->titleSourceId,
            'contentSourceId' => $this->contentSourceId,
            'generateUrl' => Url::to($this->generateUrl),
            'showAutoGenerate' => $this->showAutoGenerate,
            'showPreview' => $this->showPreview,
            'titleOptimalMin' => $this->titleOptimalMin,
            'titleOptimalMax' => $this->titleOptimalMax,
            'descriptionOptimalMin' => $this->descriptionOptimalMin,
            'descriptionOptimalMax' => $this->descriptionOptimalMax,
            'translations' => [
                'empty' => T::t('Empty - add content for better SEO'),
                'optimal' => T::t('Perfect length!'),
                'too_short' => T::t('Too short - aim for {min}-{max} characters'),
                'short' => T::t('A bit short - {needed} more characters recommended'),
                'long' => T::t('Slightly long - may be truncated'),
                'too_long' => T::t('Too long - will be truncated in search results'),
                'generating' => T::t('Generating...'),
                'enterTitle' => T::t('Please enter a title first.'),
                'error' => T::t('An error occurred while generating SEO.'),
            ],
        ]);

        // JavaScript
        $js = <<<JS
(function() {
    var config = {$config};
    var widgetId = config.widgetId;

    // Field references
    var titleField = document.getElementById(config.titleFieldId);
    var descField = document.getElementById(config.descriptionFieldId);
    var keywordsField = document.getElementById(config.keywordsFieldId);
    var serpTitle = document.getElementById('serp-title-' + widgetId);
    var serpDesc = document.getElementById('serp-description-' + widgetId);

    // Get length status
    function getLengthStatus(length, optimalMin, optimalMax) {
        if (length === 0) return 'empty';
        if (length >= optimalMin && length <= optimalMax) return 'optimal';
        if (length < optimalMin * 0.6) return 'too_short';
        if (length < optimalMin) return 'short';
        if (length > optimalMax * 1.3) return 'too_long';
        return 'long';
    }

    // Get Bootstrap color class
    function getStatusColor(status) {
        switch (status) {
            case 'optimal': return 'success';
            case 'short':
            case 'long': return 'warning';
            default: return 'danger';
        }
    }

    // Get icon class
    function getStatusIcon(status) {
        switch (status) {
            case 'optimal': return 'fas fa-check-circle';
            case 'short':
            case 'long': return 'fas fa-exclamation-circle';
            default: return 'fas fa-times-circle';
        }
    }

    // Get status message
    function getStatusMessage(status, length, optimalMin, optimalMax) {
        switch (status) {
            case 'empty': return config.translations.empty;
            case 'optimal': return config.translations.optimal;
            case 'too_short': return config.translations.too_short.replace('{min}', optimalMin).replace('{max}', optimalMax);
            case 'short': return config.translations.short.replace('{needed}', optimalMin - length);
            case 'long': return config.translations.long;
            case 'too_long': return config.translations.too_long;
            default: return '';
        }
    }

    // Update counter and status
    function updateCounter(field, optimalMin, optimalMax) {
        var fieldId = field.id;
        var length = field.value.length;
        var status = getLengthStatus(length, optimalMin, optimalMax);
        var color = getStatusColor(status);

        // Update counter badge
        var counter = document.getElementById('seo-counter-' + fieldId);
        if (counter) {
            counter.textContent = length + '/' + optimalMax;
            counter.className = 'seo-counter badge bg-' + color;
        }

        // Update status indicator
        var statusEl = document.getElementById('seo-status-' + fieldId);
        if (statusEl) {
            var icon = getStatusIcon(status);
            var message = getStatusMessage(status, length, optimalMin, optimalMax);
            statusEl.innerHTML = '<small class="text-' + color + '"><i class="' + icon + ' me-1"></i>' + message + '</small>';
        }
    }

    // Update SERP preview
    function updatePreview() {
        if (!config.showPreview) return;

        if (serpTitle && titleField) {
            var title = titleField.value || 'Page Title';
            if (title.length > 60) {
                title = title.substring(0, 57) + '...';
            }
            serpTitle.textContent = title;
        }

        if (serpDesc && descField) {
            var desc = descField.value || 'Page description will appear here...';
            if (desc.length > 160) {
                desc = desc.substring(0, 157) + '...';
            }
            serpDesc.textContent = desc;
        }
    }

    // Bind events to title field
    if (titleField) {
        titleField.addEventListener('input', function() {
            updateCounter(this, config.titleOptimalMin, config.titleOptimalMax);
            updatePreview();
        });
    }

    // Bind events to description field
    if (descField) {
        descField.addEventListener('input', function() {
            updateCounter(this, config.descriptionOptimalMin, config.descriptionOptimalMax);
            updatePreview();
        });
    }

    // Auto-generate button handler
    if (config.showAutoGenerate) {
        var generateBtn = document.getElementById('seo-auto-generate-' + widgetId);
        if (generateBtn) {
            generateBtn.addEventListener('click', function() {
                var btn = this;
                var originalHtml = btn.innerHTML;

                // Get source title
                var sourceTitle = '';
                if (config.titleSourceId) {
                    var sourceField = document.getElementById(config.titleSourceId);
                    if (sourceField) {
                        sourceTitle = sourceField.value;
                    }
                }

                if (!sourceTitle || sourceTitle.trim() === '') {
                    alert(config.translations.enterTitle);
                    return;
                }

                // Get source content
                var sourceContent = '';
                if (config.contentSourceId) {
                    var contentField = document.getElementById(config.contentSourceId);
                    if (contentField) {
                        sourceContent = contentField.value;
                    }
                }

                // Disable button and show loading
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>' + config.translations.generating;

                // AJAX request
                fetch(config.generateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-Token': typeof yii !== 'undefined' ? yii.getCsrfToken() : ''
                    },
                    body: 'title=' + encodeURIComponent(sourceTitle) + '&content=' + encodeURIComponent(sourceContent)
                })
                .then(function(response) { return response.json(); })
                .then(function(data) {
                    if (data.error) {
                        alert(data.error);
                    } else {
                        if (data.meta_title && titleField) {
                            titleField.value = data.meta_title;
                            updateCounter(titleField, config.titleOptimalMin, config.titleOptimalMax);
                        }
                        if (data.meta_description && descField) {
                            descField.value = data.meta_description;
                            updateCounter(descField, config.descriptionOptimalMin, config.descriptionOptimalMax);
                        }
                        if (data.meta_keywords && keywordsField) {
                            keywordsField.value = data.meta_keywords;
                        }
                        updatePreview();
                    }
                })
                .catch(function(error) {
                    alert(config.translations.error);
                    console.error('SEO generation error:', error);
                })
                .finally(function() {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                });
            });
        }
    }

    // Initial update
    if (titleField) updateCounter(titleField, config.titleOptimalMin, config.titleOptimalMax);
    if (descField) updateCounter(descField, config.descriptionOptimalMin, config.descriptionOptimalMax);
    updatePreview();
})();
JS;
        $view->registerJs($js, \yii\web\View::POS_END, 'seo-settings-card-js-' . $this->_widgetId);
    }
}
