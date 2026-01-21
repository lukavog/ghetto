<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * FormSectionCard Widget
 *
 * Renders a card wrapper for form sections with a title header.
 *
 * Usage:
 * ```php
 * // Using begin/end pattern (recommended for forms)
 * echo FormSectionCard::begin(['title' => 'Basic Information']);
 *     echo $form->field($model, 'title')->textInput();
 *     echo $form->field($model, 'slug')->textInput();
 * echo FormSectionCard::end();
 *
 * // With icon
 * echo FormSectionCard::begin([
 *     'title' => 'Date & Time',
 *     'icon' => 'fas fa-calendar',
 * ]);
 *     echo $form->field($model, 'start_date')->input('date');
 *     echo $form->field($model, 'end_date')->input('date');
 * echo FormSectionCard::end();
 *
 * // Using content string (alternative)
 * echo FormSectionCard::widget([
 *     'title' => 'Basic Information',
 *     'content' => $form->field($model, 'title')->textInput() .
 *                  $form->field($model, 'slug')->textInput(),
 * ]);
 *
 * // Using closure for content (alternative)
 * echo FormSectionCard::widget([
 *     'title' => 'Date & Time',
 *     'icon' => 'fas fa-calendar',
 *     'body' => function() use ($form, $model) {
 *         echo $form->field($model, 'start_date')->input('date');
 *         echo $form->field($model, 'end_date')->input('date');
 *     },
 * ]);
 *
 * // With description
 * echo FormSectionCard::widget([
 *     'title' => 'SEO Settings',
 *     'description' => 'Optimize your content for search engines.',
 *     'content' => $form->field($model, 'meta_title')->textInput(),
 * ]);
 *
 * // Collapsible section
 * echo FormSectionCard::widget([
 *     'title' => 'Advanced Settings',
 *     'collapsible' => true,
 *     'collapsed' => true,  // Start collapsed
 *     'content' => '...',
 * ]);
 * ```
 */
class FormSectionCard extends Widget
{
    /**
     * @var string Section title
     */
    public $title = '';

    /**
     * @var string|null Icon class for the title (e.g., 'fas fa-info-circle')
     */
    public $icon = null;

    /**
     * @var string|null Description text shown below title
     */
    public $description = null;

    /**
     * @var string|callable Card body content (string or closure)
     */
    public $content = '';

    /**
     * @var callable|null Closure for rendering body content (alternative to $content)
     */
    public $body = null;

    /**
     * @var bool Whether the section is collapsible
     */
    public $collapsible = false;

    /**
     * @var bool Whether to start collapsed (only used if collapsible is true)
     */
    public $collapsed = false;

    /**
     * @var array HTML options for the card container
     */
    public $options = ['class' => 'card mb-4'];

    /**
     * @var array HTML options for the card header
     */
    public $headerOptions = ['class' => 'card-header'];

    /**
     * @var array HTML options for the card body
     */
    public $bodyOptions = ['class' => 'card-body'];

    /**
     * @var string|null Optional footer content
     */
    public $footer = null;

    /**
     * @inheritdoc
     * Initializes the widget - outputs opening tags and starts output buffering
     * for begin/end pattern support.
     */
    public function init()
    {
        parent::init();

        // Output the opening card structure
        echo Html::beginTag('div', $this->options);

        // Header
        if ($this->title) {
            echo $this->renderHeader();
        }

        // Body wrapper for collapsible
        if ($this->collapsible) {
            $collapseClass = 'collapse' . ($this->collapsed ? '' : ' show');
            echo Html::beginTag('div', ['class' => $collapseClass, 'id' => $this->getCollapseId()]);
        }

        // Body start
        echo Html::beginTag('div', $this->bodyOptions);

        // Description inside body (if collapsible)
        if ($this->description && $this->collapsible) {
            echo Html::tag('p', T::t($this->description), ['class' => 'text-muted mb-3']);
        }

        // Start output buffering for content between begin() and end()
        ob_start();
    }

    /**
     * @inheritdoc
     * Completes the widget - outputs closing tags.
     * Works with both begin/end pattern and widget() with content property.
     */
    public function run()
    {
        // Get buffered content (from begin/end pattern)
        $bufferedContent = ob_get_clean();

        // Determine content to use:
        // - If content/body property is set, use that (widget() pattern)
        // - Otherwise use buffered content (begin/end pattern)
        if ($this->body !== null && is_callable($this->body)) {
            ob_start();
            call_user_func($this->body);
            echo ob_get_clean();
        } elseif ($this->content !== '' && $this->content !== null) {
            if (is_callable($this->content)) {
                ob_start();
                call_user_func($this->content);
                echo ob_get_clean();
            } else {
                echo $this->content;
            }
        } else {
            // Use content from begin/end pattern
            echo $bufferedContent;
        }

        // Close body
        echo Html::endTag('div');

        // Close collapsible wrapper if applicable
        if ($this->collapsible) {
            echo Html::endTag('div');
        }

        // Footer
        if ($this->footer !== null) {
            echo Html::beginTag('div', ['class' => 'card-footer']);
                echo $this->footer;
            echo Html::endTag('div');
        }

        // Close card
        echo Html::endTag('div');
    }

    /**
     * Renders the card header
     * @return string
     */
    protected function renderHeader()
    {
        $headerOptions = $this->headerOptions;

        if ($this->collapsible) {
            $headerOptions['class'] = ($headerOptions['class'] ?? '') . ' d-flex justify-content-between align-items-center';
            $headerOptions['style'] = 'cursor: pointer;';
            $headerOptions['data-bs-toggle'] = 'collapse';
            $headerOptions['data-bs-target'] = '#' . $this->getCollapseId();
        }

        $html = Html::beginTag('div', $headerOptions);

            // Title with optional icon
            $titleContent = '';
            if ($this->icon) {
                $titleContent .= Html::tag('i', '', ['class' => $this->icon . ' me-2']);
            }
            $titleContent .= T::t($this->title);

            $html .= Html::tag('h5', $titleContent, ['class' => 'mb-0']);

            // Description (if not collapsible, show inline)
            if ($this->description && !$this->collapsible) {
                $html .= Html::tag('small', T::t($this->description), ['class' => 'text-muted d-block mt-1']);
            }

            // Collapse indicator
            if ($this->collapsible) {
                $iconClass = $this->collapsed ? 'fa-chevron-down' : 'fa-chevron-up';
                $html .= Html::tag('i', '', ['class' => 'fas ' . $iconClass . ' collapse-indicator']);
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Gets the collapse ID for this card
     * @return string
     */
    protected function getCollapseId()
    {
        return 'collapse-' . $this->getId();
    }
}
