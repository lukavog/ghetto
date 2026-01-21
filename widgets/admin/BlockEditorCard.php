<?php

namespace app\widgets\admin;

use Yii;
use yii\base\Widget;
use yii\bootstrap5\Html;
use yii\helpers\Json;
use app\helpers\T;
use app\assets\ContentEditorAsset;

/**
 * BlockEditorCard Widget
 *
 * Admin widget for block-based content editing using Editor.js.
 * Provides a rich text editor with headers, lists, quotes, images, etc.
 *
 * Configuration is centralized in config/params/blockEditor.php
 * Individual widget instances can override global config.
 *
 * Usage:
 * ```php
 * // Basic usage - uses global config from params/blockEditor.php
 * echo BlockEditorCard::widget([
 *     'model' => $model,
 *     'attribute' => 'blocks',
 * ]);
 *
 * // Per-editor config override
 * echo BlockEditorCard::widget([
 *     'model' => $model,
 *     'attribute' => 'description',
 *     'inputName' => 'Organization[description]',
 *     'title' => 'Description',
 *     'allowedBlocks' => [           // Override global config
 *         'heading' => true,
 *         'paragraph' => true,
 *         'list' => false,            // Disable lists for this editor
 *         'image' => false,           // No images allowed
 *     ],
 *     'debug' => true,                // Enable console logging
 * ]);
 *
 * // Minimal editor (only text)
 * echo BlockEditorCard::widget([
 *     'model' => $model,
 *     'attribute' => 'bio',
 *     'title' => 'Bio',
 *     'allowedBlocks' => [
 *         'paragraph' => true,        // Only paragraphs
 *     ],
 *     'showCard' => false,            // No card wrapper
 * ]);
 * ```
 */
class BlockEditorCard extends Widget
{
    /**
     * @var \yii\db\ActiveRecord The model instance
     */
    public $model;

    /**
     * @var string The attribute name that stores blocks data
     */
    public $attribute = 'blocks';

    /**
     * @var string|null Custom input name. If null, auto-generated from model
     */
    public $inputName;

    /**
     * @var string Card title
     */
    public $title = 'Content';

    /**
     * @var string Card icon class
     */
    public $icon = 'fas fa-edit';

    /**
     * @var string Placeholder text
     */
    public $placeholder = 'Start writing...';

    /**
     * @var string Hint text below editor
     */
    public $hint = 'Click the + button to add blocks. Drag to reorder.';

    /**
     * @var bool Whether to wrap in a card
     */
    public $showCard = true;

    /**
     * @var array Additional card options
     */
    public $options = ['class' => 'card mb-4'];

    /**
     * @var string|null Image upload URL for the editor
     */
    public $imageUploadUrl;

    /**
     * @var bool Enable autofocus
     */
    public $autofocus = false;

    /**
     * @var array|null Per-instance allowed blocks override
     * Example: ['heading' => true, 'paragraph' => true, 'list' => false]
     * If null, uses global config from params['blockEditor']['allowedBlocks']
     */
    public $allowedBlocks;

    /**
     * @var bool Enable debug logging
     */
    public $debug;

    /**
     * @var string Unique editor instance ID
     */
    private $_editorId;

    /**
     * @var string Unique hidden input ID
     */
    private $_inputId;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if (!$this->model) {
            throw new \yii\base\InvalidConfigException('model is required');
        }

        // Load centralized config from params.php
        $config = \Yii::$app->params['blockEditor'] ?? [];

        // Apply defaults from config (widget properties can override)
        if ($this->placeholder === 'Start writing...' && isset($config['placeholder'])) {
            $this->placeholder = $config['placeholder'];
        }
        if ($this->imageUploadUrl === null && isset($config['imageUploadUrl'])) {
            $this->imageUploadUrl = $config['imageUploadUrl'];
        }
        if ($this->autofocus === false && isset($config['autofocus'])) {
            $this->autofocus = $config['autofocus'];
        }

        // Generate unique IDs for this instance
        $this->_editorId = 'block-editor-' . $this->getId();
        $this->_inputId = 'block-editor-data-' . $this->getId();

        // Generate input name if not provided
        if ($this->inputName === null) {
            $formName = $this->model->formName();
            $this->inputName = $formName ? "{$formName}[{$this->attribute}]" : $this->attribute;
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Register Editor.js assets
        ContentEditorAsset::register($this->getView());

        // Get current blocks data
        $blocksData = $this->getBlocksData();

        // Build the editor HTML
        $editorHtml = $this->renderEditor($blocksData);

        // Register initialization JS
        $this->registerJs($blocksData);

        // Wrap in card if needed
        if ($this->showCard) {
            return $this->renderCard($editorHtml);
        }

        return $editorHtml;
    }

    /**
     * Get blocks data from model
     */
    protected function getBlocksData()
    {
        $value = $this->model->{$this->attribute};

        if (empty($value)) {
            return '';
        }

        if (is_string($value)) {
            return $value;
        }

        return Json::encode($value);
    }

    /**
     * Render the editor container
     */
    protected function renderEditor($blocksData)
    {
        $html = '';

        $html .= Html::beginTag('div', ['class' => 'block-editor-wrapper']);

            // Editor container
            $html .= Html::beginTag('div', [
                'id' => $this->_editorId,
                'class' => 'content-editor-container',
            ]);
            $html .= Html::endTag('div');

            // Hidden input for form submission
            $html .= Html::hiddenInput($this->inputName, $blocksData, [
                'id' => $this->_inputId,
            ]);

        $html .= Html::endTag('div');

        // Hint
        if ($this->hint) {
            $html .= Html::tag('div', T::t($this->hint), ['class' => 'form-text text-muted mt-2']);
        }

        return $html;
    }

    /**
     * Render card wrapper
     */
    protected function renderCard($content)
    {
        $html = '';

        $html .= Html::beginTag('div', $this->options);

            // Header
            $html .= Html::beginTag('div', ['class' => 'card-header']);
                $html .= Html::tag('h5',
                    Html::tag('i', '', ['class' => $this->icon . ' me-2']) . T::t($this->title),
                    ['class' => 'mb-0']
                );
            $html .= Html::endTag('div');

            // Body
            $html .= Html::beginTag('div', ['class' => 'card-body']);
                $html .= $content;
            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Register JavaScript initialization
     */
    protected function registerJs($blocksData)
    {
        // Get global config
        $globalConfig = \Yii::$app->params['blockEditor'] ?? [];

        // Use per-instance allowedBlocks if provided, otherwise use global config
        if ($this->allowedBlocks !== null) {
            // Per-instance override
            $allowedBlocks = $this->allowedBlocks;
        } else {
            // Use global config with fallback defaults
            $allowedBlocks = $globalConfig['allowedBlocks'] ?? [
                // Basic blocks (enabled by default)
                'heading' => true,
                'paragraph' => true,
                'list' => true,
                'quote' => true,
                'image' => true,
                'delimiter' => true,
                'callout' => true,
                // Advanced blocks (disabled by default)
                'table' => false,
                'code' => false,
                'embed' => false,
                'checklist' => false,
                'link' => false,
                'raw' => false,
                'nestedList' => false,
                'attaches' => false,
                // Inline tools (disabled by default)
                'marker' => false,
                'inlineCode' => false,
                'underline' => false,
            ];
        }

        // Use per-instance debug if set, otherwise global
        $debug = $this->debug !== null ? $this->debug : ($globalConfig['debug'] ?? false);

        $config = Json::encode([
            'holder' => $this->_editorId,
            'hiddenInput' => $this->_inputId,
            'placeholder' => T::t($this->placeholder),
            'imageUploadUrl' => $this->imageUploadUrl,
            'autofocus' => $this->autofocus,
            'allowedBlocks' => $allowedBlocks,
            'debug' => $debug,
        ]);

        $js = <<<JS
(function() {
    function initBlockEditor_{$this->getId()}() {
        if (typeof ContentEditor !== 'undefined' && typeof EditorJS !== 'undefined') {
            ContentEditor.init({$config});
        } else {
            console.error('[BlockEditorCard] ContentEditor or EditorJS not available');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBlockEditor_{$this->getId()});
    } else {
        // Small delay to ensure ContentEditor is loaded
        setTimeout(initBlockEditor_{$this->getId()}, 100);
    }
})();
JS;

        $this->getView()->registerJs($js);
    }
}
