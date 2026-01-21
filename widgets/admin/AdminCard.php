<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AdminCard Widget
 *
 * Renders a standardized Bootstrap card for admin views.
 *
 * Usage:
 * ```php
 * echo AdminCard::widget([
 *     'title' => 'Event Details',
 *     'icon' => 'fas fa-info-circle',
 *     'headerActions' => Html::a('Manage', [...], ['class' => 'btn btn-sm btn-outline-primary']),
 *     'content' => DetailView::widget([...]),
 *     'footer' => 'Last updated: ...',
 * ]);
 * ```
 */
class AdminCard extends Widget
{
    /**
     * @var string Card title
     */
    public $title = '';

    /**
     * @var string|null Icon class for the title (e.g., 'fas fa-info-circle')
     */
    public $icon = null;

    /**
     * @var string|null HTML for header actions (right side of header)
     */
    public $headerActions = null;

    /**
     * @var string Card body content
     */
    public $content = '';

    /**
     * @var string|null Optional footer content
     */
    public $footer = null;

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
     * @var array HTML options for the card footer
     */
    public $footerOptions = ['class' => 'card-footer text-muted'];

    /**
     * @var bool Whether to show the header (set to false for headerless cards)
     */
    public $showHeader = true;

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        $html .= Html::beginTag('div', $this->options);

            // Header
            if ($this->showHeader && ($this->title || $this->headerActions)) {
                if ($this->headerActions) {
                    // Header with actions - use flex layout
                    $headerClass = $this->headerOptions['class'] . ' d-flex justify-content-between align-items-center';
                    $html .= Html::beginTag('div', array_merge($this->headerOptions, ['class' => $headerClass]));
                        $html .= $this->renderTitle();
                        $html .= $this->headerActions;
                    $html .= Html::endTag('div');
                } else {
                    // Simple header
                    $html .= Html::beginTag('div', $this->headerOptions);
                        $html .= $this->renderTitle();
                    $html .= Html::endTag('div');
                }
            }

            // Body
            $html .= Html::beginTag('div', $this->bodyOptions);
                $html .= $this->content;
            $html .= Html::endTag('div');

            // Footer
            if ($this->footer !== null) {
                $html .= Html::beginTag('div', $this->footerOptions);
                    $html .= $this->footer;
                $html .= Html::endTag('div');
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders the title with optional icon
     * @return string
     */
    protected function renderTitle()
    {
        $titleContent = '';

        if ($this->icon) {
            $titleContent .= Html::tag('i', '', ['class' => $this->icon . ' me-2']);
        }

        $titleContent .= T::t($this->title);

        return Html::tag('h5', $titleContent, ['class' => 'mb-0']);
    }
}
