<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;

/**
 * AdminViewLayout Widget
 *
 * Renders a responsive two-column layout for admin view pages (main content + sidebar).
 *
 * Usage:
 * ```php
 * // Using content strings
 * echo AdminViewLayout::widget([
 *     'main' => $mainContent,
 *     'sidebar' => $sidebarContent,
 * ]);
 *
 * // Using closures
 * echo AdminViewLayout::widget([
 *     'main' => function() use ($model) {
 *         echo AdminCard::widget([
 *             'title' => 'Details',
 *             'content' => DetailView::widget([...]),
 *         ]);
 *     },
 *     'sidebar' => function() use ($model) {
 *         echo QuickActionsCard::widget([...]);
 *         echo AdminCard::widget([...]);
 *     },
 * ]);
 *
 * // Custom column sizes
 * echo AdminViewLayout::widget([
 *     'main' => $mainContent,
 *     'sidebar' => $sidebarContent,
 *     'mainSize' => 'col-lg-9',
 *     'sidebarSize' => 'col-lg-3',
 * ]);
 *
 * // Sidebar on left
 * echo AdminViewLayout::widget([
 *     'main' => $mainContent,
 *     'sidebar' => $sidebarContent,
 *     'sidebarPosition' => 'left',
 * ]);
 * ```
 */
class AdminViewLayout extends Widget
{
    /**
     * @var string|callable Main content area (left/larger column)
     */
    public $main = '';

    /**
     * @var string|callable Sidebar content (right/smaller column)
     */
    public $sidebar = '';

    /**
     * @var string CSS class for the main column
     */
    public $mainSize = 'col-lg-8';

    /**
     * @var string CSS class for the sidebar column
     */
    public $sidebarSize = 'col-lg-4';

    /**
     * @var string Sidebar position: 'right' or 'left'
     */
    public $sidebarPosition = 'right';

    /**
     * @var array HTML options for the row container
     */
    public $options = ['class' => 'row'];

    /**
     * @var array HTML options for the main column
     */
    public $mainOptions = [];

    /**
     * @var array HTML options for the sidebar column
     */
    public $sidebarOptions = [];

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        $html .= Html::beginTag('div', $this->options);

            if ($this->sidebarPosition === 'left') {
                // Sidebar first (on left)
                $html .= $this->renderSidebar();
                $html .= $this->renderMain();
            } else {
                // Main first (sidebar on right, default)
                $html .= $this->renderMain();
                $html .= $this->renderSidebar();
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders the main content column
     * @return string
     */
    protected function renderMain()
    {
        $options = $this->mainOptions;
        $options['class'] = $this->mainSize . (isset($options['class']) ? ' ' . $options['class'] : '');

        $html = Html::beginTag('div', $options);
        $html .= $this->renderContent($this->main);
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders the sidebar column
     * @return string
     */
    protected function renderSidebar()
    {
        $options = $this->sidebarOptions;
        $options['class'] = $this->sidebarSize . (isset($options['class']) ? ' ' . $options['class'] : '');

        $html = Html::beginTag('div', $options);
        $html .= $this->renderContent($this->sidebar);
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders content (string or callable)
     * @param string|callable $content
     * @return string
     */
    protected function renderContent($content)
    {
        if (is_callable($content)) {
            ob_start();
            call_user_func($content);
            return ob_get_clean();
        }
        return $content;
    }
}
