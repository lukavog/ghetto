<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * QuickActionsCard Widget
 *
 * Renders a standardized Quick Actions sidebar card for admin views.
 * Buttons are stacked vertically with btn-sm sizing.
 *
 * Usage:
 * ```php
 * echo QuickActionsCard::widget([
 *     'actions' => [
 *         ['label' => 'Publish', 'url' => ['publish', 'id' => $model->id], 'icon' => 'fas fa-check', 'class' => 'btn-success', 'visible' => $model->isDraft(), 'options' => ['data-method' => 'post']],
 *         ['label' => 'Unpublish', 'url' => ['unpublish', 'id' => $model->id], 'icon' => 'fas fa-eye-slash', 'class' => 'btn-warning', 'visible' => $model->isPublished(), 'options' => ['data-method' => 'post']],
 *         ['label' => 'Preview', 'url' => $model->getUrl(), 'icon' => 'fas fa-external-link-alt', 'class' => 'btn-outline-secondary', 'target' => '_blank'],
 *         ['type' => 'button', 'label' => 'Copy Link', 'icon' => 'fas fa-link', 'class' => 'btn-outline-secondary', 'options' => ['onclick' => '...']],
 *     ],
 * ]);
 * ```
 */
class QuickActionsCard extends Widget
{
    /**
     * @var string Card title
     */
    public $title = 'Quick Actions';

    /**
     * @var array Action buttons configuration
     * Each action: [
     *     'type' => 'link'|'button', // default: 'link'
     *     'label' => string,
     *     'url' => array|string, // for links
     *     'icon' => string,
     *     'class' => string, // Bootstrap button class (without 'btn ')
     *     'target' => string, // for links
     *     'visible' => bool, // default: true
     *     'options' => array, // additional HTML attributes
     * ]
     */
    public $actions = [];

    /**
     * @var array HTML options for the card container
     */
    public $options = ['class' => 'card mb-4'];

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Filter visible actions
        $visibleActions = array_filter($this->actions, function ($action) {
            return !isset($action['visible']) || $action['visible'];
        });

        // Don't render if no visible actions
        if (empty($visibleActions)) {
            return '';
        }

        $html = '';

        $html .= Html::beginTag('div', $this->options);

            // Header
            $html .= Html::beginTag('div', ['class' => 'card-header']);
                $html .= Html::tag('h5', T::t($this->title), ['class' => 'mb-0']);
            $html .= Html::endTag('div');

            // Body with stacked buttons
            $html .= Html::beginTag('div', ['class' => 'card-body']);
                $html .= Html::beginTag('div', ['class' => 'd-grid gap-2 admin-quick-actions']);

                foreach ($visibleActions as $action) {
                    $html .= $this->renderAction($action);
                }

                $html .= Html::endTag('div');
            $html .= Html::endTag('div');

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders a single action button
     * @param array $action
     * @return string
     */
    protected function renderAction($action)
    {
        $type = $action['type'] ?? 'link';
        $label = $action['label'] ?? '';
        $icon = $action['icon'] ?? '';
        $class = 'btn btn-sm ' . ($action['class'] ?? 'btn-secondary');
        $options = $action['options'] ?? [];

        // Build content
        $content = '';
        if ($icon) {
            $content .= Html::tag('i', '', ['class' => $icon . ' me-2']);
        }
        $content .= T::t($label);

        // Build options
        $buttonOptions = array_merge(['class' => $class], $options);

        if ($type === 'button') {
            // Render as button
            if (!isset($buttonOptions['type'])) {
                $buttonOptions['type'] = 'button';
            }
            return Html::button($content, $buttonOptions);
        } else {
            // Render as link
            $url = $action['url'] ?? '#';
            $target = $action['target'] ?? null;

            if ($target) {
                $buttonOptions['target'] = $target;
            }

            return Html::a($content, $url, $buttonOptions);
        }
    }
}
