<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AdminIndexHeader Widget
 *
 * Renders a standardized header for admin index pages with:
 * - Description text (left side)
 * - Create button and optional additional actions (right side)
 *
 * Usage:
 * ```php
 * echo AdminIndexHeader::widget([
 *     'description' => 'Manage user accounts, roles, and permissions.',
 *     'createUrl' => ['create'],
 *     'createLabel' => 'Create User',
 *     'createIcon' => 'fas fa-plus',
 * ]);
 *
 * // With additional actions
 * echo AdminIndexHeader::widget([
 *     'description' => 'Manage events and their tickets.',
 *     'createUrl' => ['create'],
 *     'createLabel' => 'Create Event',
 *     'actions' => [
 *         ['label' => 'Import', 'url' => ['import'], 'icon' => 'fas fa-upload', 'class' => 'btn-outline-secondary'],
 *         ['label' => 'Export', 'url' => ['export'], 'icon' => 'fas fa-download', 'class' => 'btn-outline-secondary'],
 *     ],
 * ]);
 *
 * // Without create button (view-only index)
 * echo AdminIndexHeader::widget([
 *     'description' => 'View activity logs.',
 *     'showCreate' => false,
 * ]);
 * ```
 */
class AdminIndexHeader extends Widget
{
    /**
     * @var string Description text shown on the left side
     */
    public $description = '';

    /**
     * @var array|string URL for the create button
     */
    public $createUrl = ['create'];

    /**
     * @var string Label for the create button (without translation)
     */
    public $createLabel = 'Create';

    /**
     * @var string Icon class for the create button
     */
    public $createIcon = 'fas fa-plus';

    /**
     * @var string CSS class for the create button
     */
    public $createClass = 'btn btn-primary';

    /**
     * @var bool Whether to show the create button
     */
    public $showCreate = true;

    /**
     * @var array Additional action buttons
     * Each action: ['label' => string, 'url' => array|string, 'icon' => string, 'class' => string, 'visible' => bool, 'options' => array]
     */
    public $actions = [];

    /**
     * @var array HTML options for the container
     */
    public $options = ['class' => 'd-flex justify-content-between align-items-center mb-4'];

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        $html .= Html::beginTag('div', $this->options);

            // Left side: Description
            if ($this->description) {
                $html .= Html::tag('p', T::t($this->description), ['class' => 'text-muted mb-0']);
            } else {
                $html .= Html::tag('div', ''); // Empty placeholder for flex alignment
            }

            // Right side: Actions
            $html .= Html::beginTag('div', ['class' => 'd-flex gap-2 flex-wrap']);

                // Additional actions first
                foreach ($this->actions as $action) {
                    if (isset($action['visible']) && !$action['visible']) {
                        continue;
                    }

                    $label = $action['label'] ?? '';
                    $url = $action['url'] ?? '#';
                    $icon = $action['icon'] ?? '';
                    $class = 'btn ' . ($action['class'] ?? 'btn-secondary');
                    $options = $action['options'] ?? [];

                    $buttonOptions = array_merge(['class' => $class], $options);
                    if (isset($action['target'])) {
                        $buttonOptions['target'] = $action['target'];
                    }

                    $content = '';
                    if ($icon) {
                        $content .= Html::tag('i', '', ['class' => $icon . ' me-2']);
                    }
                    $content .= T::t($label);

                    $html .= Html::a($content, $url, $buttonOptions);
                }

                // Create button (primary action, shown last)
                if ($this->showCreate) {
                    $createContent = '';
                    if ($this->createIcon) {
                        $createContent .= Html::tag('i', '', ['class' => $this->createIcon . ' me-2']);
                    }
                    $createContent .= T::t($this->createLabel);

                    $html .= Html::a($createContent, $this->createUrl, ['class' => $this->createClass]);
                }

            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }
}
