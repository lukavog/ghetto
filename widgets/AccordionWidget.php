<?php

namespace app\widgets;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AccordionWidget
 *
 * Renders a Bootstrap 5 accordion component with collapsible sections.
 *
 * Usage:
 * ```php
 * // Basic usage
 * echo AccordionWidget::widget([
 *     'items' => [
 *         ['title' => 'Section 1', 'content' => 'Content for section 1...', 'expanded' => true],
 *         ['title' => 'Section 2', 'content' => 'Content for section 2...'],
 *         ['title' => 'Section 3', 'content' => 'Content for section 3...'],
 *     ],
 * ]);
 *
 * // FAQ style with icons
 * echo AccordionWidget::widget([
 *     'items' => [
 *         ['title' => 'How do I reset my password?', 'content' => '...', 'icon' => 'fas fa-question-circle'],
 *         ['title' => 'Where can I find my order?', 'content' => '...', 'icon' => 'fas fa-question-circle'],
 *     ],
 * ]);
 *
 * // Flush (borderless) style
 * echo AccordionWidget::widget([
 *     'items' => [...],
 *     'flush' => true,
 * ]);
 *
 * // Always open (multiple can be expanded)
 * echo AccordionWidget::widget([
 *     'items' => [...],
 *     'alwaysOpen' => true,
 * ]);
 *
 * // With custom content via closure
 * echo AccordionWidget::widget([
 *     'items' => [
 *         [
 *             'title' => 'Advanced Settings',
 *             'content' => function() {
 *                 echo $form->field($model, 'setting1');
 *                 echo $form->field($model, 'setting2');
 *             },
 *         ],
 *     ],
 * ]);
 * ```
 */
class AccordionWidget extends Widget
{
    /**
     * @var array Accordion items
     * Each item: [
     *   'title' => string (required),
     *   'content' => string|callable (required),
     *   'expanded' => bool (optional, default false),
     *   'icon' => string (optional, icon class),
     *   'headerOptions' => array (optional),
     *   'bodyOptions' => array (optional),
     *   'visible' => bool (optional, default true),
     * ]
     */
    public $items = [];

    /**
     * @var bool Whether to use flush (borderless) style
     */
    public $flush = false;

    /**
     * @var bool Whether to keep items open when others are opened
     * When true, multiple items can be expanded at once
     */
    public $alwaysOpen = false;

    /**
     * @var bool Whether to translate titles
     */
    public $translate = true;

    /**
     * @var array HTML options for the accordion container
     */
    public $options = [];

    /**
     * @var string|null Custom ID for the accordion (auto-generated if null)
     */
    public $accordionId = null;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if ($this->accordionId === null) {
            $this->accordionId = 'accordion-' . $this->getId();
        }
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (empty($this->items)) {
            return '';
        }

        $html = '';

        // Build accordion class
        $accordionClass = 'accordion';
        if ($this->flush) {
            $accordionClass .= ' accordion-flush';
        }

        $containerOptions = array_merge([
            'class' => $accordionClass,
            'id' => $this->accordionId,
        ], $this->options);

        $html .= Html::beginTag('div', $containerOptions);

            foreach ($this->items as $index => $item) {
                // Check visibility
                if (isset($item['visible']) && !$item['visible']) {
                    continue;
                }

                $html .= $this->renderItem($item, $index);
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders a single accordion item
     * @param array $item
     * @param int $index
     * @return string
     */
    protected function renderItem($item, $index)
    {
        $title = $item['title'] ?? '';
        $content = $item['content'] ?? '';
        $expanded = $item['expanded'] ?? false;
        $icon = $item['icon'] ?? null;
        $headerOptions = $item['headerOptions'] ?? [];
        $bodyOptions = $item['bodyOptions'] ?? [];

        $itemId = $this->accordionId . '-item-' . $index;
        $headerId = $itemId . '-header';
        $collapseId = $itemId . '-collapse';

        $html = '';

        // Accordion item
        $html .= Html::beginTag('div', ['class' => 'accordion-item']);

            // Header
            $html .= Html::beginTag('h2', array_merge(['class' => 'accordion-header', 'id' => $headerId], $headerOptions));

                // Button
                $buttonClass = 'accordion-button' . ($expanded ? '' : ' collapsed');
                $buttonAttrs = [
                    'class' => $buttonClass,
                    'type' => 'button',
                    'data-bs-toggle' => 'collapse',
                    'data-bs-target' => '#' . $collapseId,
                    'aria-expanded' => $expanded ? 'true' : 'false',
                    'aria-controls' => $collapseId,
                ];

                $titleContent = '';
                if ($icon) {
                    $titleContent .= Html::tag('i', '', ['class' => $icon . ' me-2']);
                }
                $titleContent .= $this->translate ? T::t($title) : $title;

                $html .= Html::tag('button', $titleContent, $buttonAttrs);

            $html .= Html::endTag('h2');

            // Collapse body
            $collapseClass = 'accordion-collapse collapse' . ($expanded ? ' show' : '');
            $collapseAttrs = [
                'id' => $collapseId,
                'class' => $collapseClass,
                'aria-labelledby' => $headerId,
            ];

            // Only add data-bs-parent if not alwaysOpen
            if (!$this->alwaysOpen) {
                $collapseAttrs['data-bs-parent'] = '#' . $this->accordionId;
            }

            $html .= Html::beginTag('div', $collapseAttrs);

                $html .= Html::beginTag('div', array_merge(['class' => 'accordion-body'], $bodyOptions));

                    // Render content
                    if (is_callable($content)) {
                        ob_start();
                        call_user_func($content);
                        $html .= ob_get_clean();
                    } else {
                        $html .= $content;
                    }

                $html .= Html::endTag('div');

            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }
}
