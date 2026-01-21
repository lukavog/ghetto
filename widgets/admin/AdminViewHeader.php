<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AdminViewHeader Widget
 *
 * Renders a standardized header for admin view/update pages with:
 * - Back button (left side)
 * - Action buttons (right side)
 * - Optional title with status badge
 *
 * Usage:
 * ```php
 * echo AdminViewHeader::widget([
 *     'backUrl' => ['index'],
 *     'backLabel' => 'Events',  // Renders "Back to Events"
 *     'actions' => [
 *         ['label' => 'Edit', 'url' => ['update', 'id' => $model->id], 'icon' => 'fas fa-edit', 'class' => 'btn-primary'],
 *         ['label' => 'View', 'url' => ['view', 'id' => $model->id], 'icon' => 'fas fa-eye', 'class' => 'btn-outline-primary'],
 *         ['label' => 'Preview', 'url' => $model->getUrl(), 'icon' => 'fas fa-external-link-alt', 'class' => 'btn-outline-secondary', 'target' => '_blank'],
 *     ],
 *     'titleHtml' => Html::tag('h4', $model->title) . Html::tag('span', 'Published', ['class' => 'badge bg-success']),
 * ]);
 * ```
 */
class AdminViewHeader extends Widget
{
    /**
     * @var array URL for the back button (Yii2 route format)
     */
    public $backUrl = ['index'];

    /**
     * @var string Label for the back section (without "Back to" prefix)
     * Example: 'Events' renders as "Back to Events"
     */
    public $backLabel = '';

    /**
     * @var array Action buttons configuration
     * Each action: ['label' => string, 'url' => array|string, 'icon' => string, 'class' => string, 'target' => string, 'visible' => bool, 'options' => array]
     */
    public $actions = [];

    /**
     * @var string|null Optional title HTML (rendered on the left side with back button)
     */
    public $titleHtml = null;

    /**
     * @var array HTML options for the container
     */
    public $options = ['class' => 'admin-view-header'];

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        $html .= Html::beginTag('div', array_merge(['class' => 'd-flex justify-content-between align-items-center mb-4 flex-wrap gap-3'], $this->options));

            // Left side: Back button and optional title
            $html .= Html::beginTag('div', ['class' => 'd-flex align-items-center gap-3 flex-wrap']);

                // Back button
                if ($this->backLabel) {
                    $html .= Html::a(
                        Html::tag('i', '', ['class' => 'fas fa-arrow-left me-2']) . T::t('Back to {section}', ['section' => $this->backLabel]),
                        $this->backUrl,
                        ['class' => 'btn btn-outline-secondary']
                    );
                }

                // Optional title
                if ($this->titleHtml !== null) {
                    $html .= Html::tag('div', $this->titleHtml, ['class' => 'admin-view-title']);
                }

            $html .= Html::endTag('div');

            // Right side: Action buttons
            if (!empty($this->actions)) {
                $html .= Html::beginTag('div', ['class' => 'd-flex gap-2 flex-wrap']);

                foreach ($this->actions as $action) {
                    // Check visibility
                    if (isset($action['visible']) && !$action['visible']) {
                        continue;
                    }

                    $label = $action['label'] ?? '';
                    $url = $action['url'] ?? '#';
                    $icon = $action['icon'] ?? '';
                    $class = 'btn ' . ($action['class'] ?? 'btn-secondary');
                    $target = $action['target'] ?? null;
                    $options = $action['options'] ?? [];

                    // Build button options
                    $buttonOptions = array_merge(['class' => $class], $options);
                    if ($target) {
                        $buttonOptions['target'] = $target;
                    }

                    // Build button content
                    $content = '';
                    if ($icon) {
                        $content .= Html::tag('i', '', ['class' => $icon . ' me-2']);
                    }
                    $content .= T::t($label);

                    $html .= Html::a($content, $url, $buttonOptions);
                }

                $html .= Html::endTag('div');
            }

        $html .= Html::endTag('div');

        return $html;
    }
}
