<?php

namespace app\widgets;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * TabsWidget
 *
 * Renders a Bootstrap 5 tabs/pills navigation component.
 *
 * Usage:
 * ```php
 * // Basic tabs
 * echo TabsWidget::widget([
 *     'items' => [
 *         ['label' => 'Home', 'content' => 'Home content...', 'active' => true],
 *         ['label' => 'Profile', 'content' => 'Profile content...'],
 *         ['label' => 'Messages', 'content' => 'Messages content...', 'badge' => 5],
 *     ],
 * ]);
 *
 * // Pills style
 * echo TabsWidget::widget([
 *     'type' => 'pills',
 *     'items' => [...],
 * ]);
 *
 * // Underline style
 * echo TabsWidget::widget([
 *     'type' => 'underline',
 *     'items' => [...],
 * ]);
 *
 * // Vertical tabs
 * echo TabsWidget::widget([
 *     'vertical' => true,
 *     'items' => [...],
 * ]);
 *
 * // Justified (full width)
 * echo TabsWidget::widget([
 *     'justified' => true,
 *     'items' => [...],
 * ]);
 *
 * // With icons
 * echo TabsWidget::widget([
 *     'items' => [
 *         ['label' => 'Dashboard', 'icon' => 'fas fa-home', 'content' => '...', 'active' => true],
 *         ['label' => 'Settings', 'icon' => 'fas fa-cog', 'content' => '...'],
 *     ],
 * ]);
 *
 * // Tab content via closure
 * echo TabsWidget::widget([
 *     'items' => [
 *         [
 *             'label' => 'Form',
 *             'content' => function() use ($form, $model) {
 *                 echo $form->field($model, 'name');
 *             },
 *             'active' => true,
 *         ],
 *     ],
 * ]);
 *
 * // Disabled tabs
 * echo TabsWidget::widget([
 *     'items' => [
 *         ['label' => 'Active', 'content' => '...', 'active' => true],
 *         ['label' => 'Disabled', 'content' => '...', 'disabled' => true],
 *     ],
 * ]);
 * ```
 */
class TabsWidget extends Widget
{
    /**
     * @var array Tab items
     * Each item: [
     *   'label' => string (required),
     *   'content' => string|callable (required for content tabs),
     *   'url' => string|array (optional, for link tabs instead of content),
     *   'active' => bool (optional, default false),
     *   'disabled' => bool (optional, default false),
     *   'icon' => string (optional, icon class),
     *   'badge' => int|string (optional, badge content),
     *   'badgeClass' => string (optional, default 'bg-secondary'),
     *   'visible' => bool (optional, default true),
     *   'linkOptions' => array (optional),
     *   'contentOptions' => array (optional),
     * ]
     */
    public $items = [];

    /**
     * @var string Tab type: 'tabs', 'pills', 'underline'
     */
    public $type = 'tabs';

    /**
     * @var bool Whether to use vertical layout
     */
    public $vertical = false;

    /**
     * @var bool Whether to fill the width equally
     */
    public $fill = false;

    /**
     * @var bool Whether to justify tabs to full width
     */
    public $justified = false;

    /**
     * @var bool Whether to translate labels
     */
    public $translate = true;

    /**
     * @var array HTML options for the nav container
     */
    public $navOptions = [];

    /**
     * @var array HTML options for the tab content container
     */
    public $contentOptions = ['class' => 'tab-content'];

    /**
     * @var array HTML options for the outer wrapper (used for vertical layout)
     */
    public $options = [];

    /**
     * @var string|null Custom ID for the tabs (auto-generated if null)
     */
    public $tabsId = null;

    /**
     * @var string Vertical nav column size
     */
    public $verticalNavSize = 'col-3';

    /**
     * @var string Vertical content column size
     */
    public $verticalContentSize = 'col-9';

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if ($this->tabsId === null) {
            $this->tabsId = 'tabs-' . $this->getId();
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

        // Ensure at least one tab is active
        $this->normalizeItems();

        if ($this->vertical) {
            return $this->renderVertical();
        }

        return $this->renderHorizontal();
    }

    /**
     * Renders horizontal tabs
     * @return string
     */
    protected function renderHorizontal()
    {
        $html = '';

        // Nav tabs
        $html .= $this->renderNav();

        // Tab content
        $html .= $this->renderContent();

        return $html;
    }

    /**
     * Renders vertical tabs
     * @return string
     */
    protected function renderVertical()
    {
        $html = '';

        $wrapperOptions = array_merge(['class' => 'd-flex align-items-start'], $this->options);

        $html .= Html::beginTag('div', $wrapperOptions);

            // Nav column
            $html .= Html::beginTag('div', ['class' => $this->verticalNavSize]);
                $html .= $this->renderNav(true);
            $html .= Html::endTag('div');

            // Content column
            $html .= Html::beginTag('div', ['class' => $this->verticalContentSize]);
                $html .= $this->renderContent();
            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders the nav component
     * @param bool $vertical
     * @return string
     */
    protected function renderNav($vertical = false)
    {
        // Build nav class
        $navClass = 'nav';
        switch ($this->type) {
            case 'pills':
                $navClass .= ' nav-pills';
                break;
            case 'underline':
                $navClass .= ' nav-underline';
                break;
            default:
                $navClass .= ' nav-tabs';
        }

        if ($this->fill) {
            $navClass .= ' nav-fill';
        }
        if ($this->justified) {
            $navClass .= ' nav-justified';
        }
        if ($vertical || $this->vertical) {
            $navClass .= ' flex-column';
        }

        $navOptions = array_merge([
            'class' => $navClass,
            'id' => $this->tabsId . '-nav',
            'role' => 'tablist',
        ], $this->navOptions);

        if ($this->vertical) {
            $navOptions['aria-orientation'] = 'vertical';
        }

        $html = Html::beginTag('ul', $navOptions);

        foreach ($this->items as $index => $item) {
            if (isset($item['visible']) && !$item['visible']) {
                continue;
            }

            $html .= $this->renderNavItem($item, $index);
        }

        $html .= Html::endTag('ul');

        return $html;
    }

    /**
     * Renders a single nav item
     * @param array $item
     * @param int $index
     * @return string
     */
    protected function renderNavItem($item, $index)
    {
        $label = $item['label'] ?? '';
        $url = $item['url'] ?? null;
        $active = $item['active'] ?? false;
        $disabled = $item['disabled'] ?? false;
        $icon = $item['icon'] ?? null;
        $badge = $item['badge'] ?? null;
        $badgeClass = $item['badgeClass'] ?? 'bg-secondary';
        $linkOptions = $item['linkOptions'] ?? [];

        $tabId = $this->tabsId . '-tab-' . $index;
        $paneId = $this->tabsId . '-pane-' . $index;

        // Build link content
        $linkContent = '';
        if ($icon) {
            $linkContent .= Html::tag('i', '', ['class' => $icon . ' me-2']);
        }
        $linkContent .= $this->translate ? T::t($label) : $label;
        if ($badge !== null) {
            $linkContent .= ' ' . Html::tag('span', $badge, ['class' => 'badge ' . $badgeClass . ' ms-1']);
        }

        // Build link class
        $linkClass = 'nav-link';
        if ($active) {
            $linkClass .= ' active';
        }
        if ($disabled) {
            $linkClass .= ' disabled';
        }

        // Link attributes
        $linkAttrs = array_merge([
            'class' => $linkClass,
            'id' => $tabId,
        ], $linkOptions);

        if ($url !== null) {
            // External link
            $link = Html::a($linkContent, $url, $linkAttrs);
        } else {
            // Tab trigger
            $linkAttrs = array_merge($linkAttrs, [
                'data-bs-toggle' => $this->type === 'pills' ? 'pill' : 'tab',
                'data-bs-target' => '#' . $paneId,
                'type' => 'button',
                'role' => 'tab',
                'aria-controls' => $paneId,
                'aria-selected' => $active ? 'true' : 'false',
            ]);

            if ($disabled) {
                $linkAttrs['tabindex'] = '-1';
                $linkAttrs['aria-disabled'] = 'true';
            }

            $link = Html::tag('button', $linkContent, $linkAttrs);
        }

        return Html::tag('li', $link, ['class' => 'nav-item', 'role' => 'presentation']);
    }

    /**
     * Renders the tab content container
     * @return string
     */
    protected function renderContent()
    {
        $html = Html::beginTag('div', array_merge(['id' => $this->tabsId . '-content'], $this->contentOptions));

        foreach ($this->items as $index => $item) {
            if (isset($item['visible']) && !$item['visible']) {
                continue;
            }

            // Skip link-only items
            if (isset($item['url'])) {
                continue;
            }

            $html .= $this->renderContentPane($item, $index);
        }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders a single content pane
     * @param array $item
     * @param int $index
     * @return string
     */
    protected function renderContentPane($item, $index)
    {
        $content = $item['content'] ?? '';
        $active = $item['active'] ?? false;
        $contentOptions = $item['contentOptions'] ?? [];

        $tabId = $this->tabsId . '-tab-' . $index;
        $paneId = $this->tabsId . '-pane-' . $index;

        $paneClass = 'tab-pane fade' . ($active ? ' show active' : '');

        $paneAttrs = array_merge([
            'class' => $paneClass,
            'id' => $paneId,
            'role' => 'tabpanel',
            'aria-labelledby' => $tabId,
            'tabindex' => '0',
        ], $contentOptions);

        $html = Html::beginTag('div', $paneAttrs);

        if (is_callable($content)) {
            ob_start();
            call_user_func($content);
            $html .= ob_get_clean();
        } else {
            $html .= $content;
        }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Normalizes items - ensures at least one is active
     */
    protected function normalizeItems()
    {
        $hasActive = false;
        foreach ($this->items as $item) {
            if (isset($item['active']) && $item['active'] && (!isset($item['visible']) || $item['visible'])) {
                $hasActive = true;
                break;
            }
        }

        if (!$hasActive) {
            // Make first visible item active
            foreach ($this->items as $index => $item) {
                if (!isset($item['visible']) || $item['visible']) {
                    $this->items[$index]['active'] = true;
                    break;
                }
            }
        }
    }
}
