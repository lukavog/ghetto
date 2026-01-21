<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * EmptyState Widget
 *
 * Renders an empty state placeholder with icon, message, and optional action button.
 *
 * Usage:
 * ```php
 * // Basic usage
 * echo EmptyState::widget([
 *     'icon' => 'fas fa-inbox',
 *     'message' => 'No items found.',
 * ]);
 *
 * // With action button
 * echo EmptyState::widget([
 *     'icon' => 'fas fa-users',
 *     'title' => 'No Users Yet',
 *     'message' => 'Start by adding your first user.',
 *     'actionLabel' => 'Create User',
 *     'actionUrl' => ['create'],
 *     'actionIcon' => 'fas fa-plus',
 * ]);
 *
 * // With multiple actions
 * echo EmptyState::widget([
 *     'icon' => 'fas fa-file-alt',
 *     'title' => 'No Documents',
 *     'message' => 'Upload or create your first document.',
 *     'actions' => [
 *         ['label' => 'Upload', 'url' => ['upload'], 'icon' => 'fas fa-upload', 'class' => 'btn-primary'],
 *         ['label' => 'Create', 'url' => ['create'], 'icon' => 'fas fa-plus', 'class' => 'btn-outline-primary'],
 *     ],
 * ]);
 *
 * // In a card
 * echo EmptyState::widget([
 *     'icon' => 'fas fa-image',
 *     'message' => 'No images in this gallery.',
 *     'inCard' => true,
 * ]);
 *
 * // Custom styling
 * echo EmptyState::widget([
 *     'icon' => 'fas fa-search',
 *     'title' => 'No Results',
 *     'message' => 'Try adjusting your search filters.',
 *     'iconSize' => '4rem',
 *     'iconColor' => 'text-warning',
 * ]);
 * ```
 */
class EmptyState extends Widget
{
    /**
     * @var string Icon class (Font Awesome)
     */
    public $icon = 'fas fa-inbox';

    /**
     * @var string|null Title text (optional, displayed above message)
     */
    public $title = null;

    /**
     * @var string Message text
     */
    public $message = 'No items found.';

    /**
     * @var string|null Single action button label
     */
    public $actionLabel = null;

    /**
     * @var array|string|null Single action button URL
     */
    public $actionUrl = null;

    /**
     * @var string|null Single action button icon
     */
    public $actionIcon = null;

    /**
     * @var string Single action button class
     */
    public $actionClass = 'btn-primary';

    /**
     * @var array|null Multiple action buttons configuration
     * Each: ['label' => string, 'url' => array|string, 'icon' => string, 'class' => string]
     */
    public $actions = null;

    /**
     * @var bool Whether to wrap in a card
     */
    public $inCard = false;

    /**
     * @var string Icon size (CSS value)
     */
    public $iconSize = '3rem';

    /**
     * @var string Icon color class
     */
    public $iconColor = 'text-muted';

    /**
     * @var string Padding class
     */
    public $padding = 'py-5';

    /**
     * @var array HTML options for the container
     */
    public $options = [];

    /**
     * @inheritdoc
     */
    public function run()
    {
        $html = '';

        // Optional card wrapper
        if ($this->inCard) {
            $html .= Html::beginTag('div', ['class' => 'card']);
            $html .= Html::beginTag('div', ['class' => 'card-body']);
        }

        // Container
        $containerOptions = array_merge([
            'class' => 'empty-state text-center ' . $this->padding,
        ], $this->options);

        $html .= Html::beginTag('div', $containerOptions);

            // Icon
            $html .= Html::beginTag('div', ['class' => 'empty-state-icon mb-3']);
                $html .= Html::tag('i', '', [
                    'class' => $this->icon . ' ' . $this->iconColor,
                    'style' => 'font-size: ' . $this->iconSize,
                ]);
            $html .= Html::endTag('div');

            // Title
            if ($this->title) {
                $html .= Html::tag('h5', T::t($this->title), ['class' => 'empty-state-title mb-2']);
            }

            // Message
            $html .= Html::tag('p', T::t($this->message), ['class' => 'empty-state-message text-muted mb-0']);

            // Actions
            $html .= $this->renderActions();

        $html .= Html::endTag('div');

        // Close card wrapper
        if ($this->inCard) {
            $html .= Html::endTag('div');
            $html .= Html::endTag('div');
        }

        return $html;
    }

    /**
     * Renders action buttons
     * @return string
     */
    protected function renderActions()
    {
        $actions = [];

        // Single action
        if ($this->actionLabel && $this->actionUrl) {
            $actions[] = [
                'label' => $this->actionLabel,
                'url' => $this->actionUrl,
                'icon' => $this->actionIcon,
                'class' => $this->actionClass,
            ];
        }

        // Multiple actions
        if ($this->actions) {
            $actions = array_merge($actions, $this->actions);
        }

        if (empty($actions)) {
            return '';
        }

        $html = Html::beginTag('div', ['class' => 'empty-state-actions mt-4 d-flex gap-2 justify-content-center']);

        foreach ($actions as $action) {
            $label = $action['label'] ?? '';
            $url = $action['url'] ?? '#';
            $icon = $action['icon'] ?? '';
            $class = 'btn ' . ($action['class'] ?? 'btn-primary');

            $content = '';
            if ($icon) {
                $content .= Html::tag('i', '', ['class' => $icon . ' me-2']);
            }
            $content .= T::t($label);

            $html .= Html::a($content, $url, ['class' => $class]);
        }

        $html .= Html::endTag('div');

        return $html;
    }
}
