<?php

namespace app\widgets\admin;

use Yii;
use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AdminActionsDropdown
 *
 * Renders a three-dots button with a dropdown menu containing action items.
 * Used in GridView action columns for a cleaner, more compact UI.
 *
 * Features:
 * - Three-dots (ellipsis) trigger button
 * - Bootstrap 5 dropdown menu
 * - Built-in action types: view, edit, delete, toggle
 * - Custom action support
 * - Delete confirmation via Bootstrap modal (no data-confirm)
 * - AJAX POST for delete actions (no data-method)
 *
 * Usage in GridView:
 * ```php
 * [
 *     'class' => 'yii\grid\ActionColumn',
 *     'template' => '{actions}',
 *     'buttons' => [
 *         'actions' => function ($url, $model, $key) {
 *             return AdminActionsDropdown::widget([
 *                 'model' => $model,
 *                 'items' => [
 *                     AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
 *                     AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
 *                     AdminActionsDropdown::divider(),
 *                     AdminActionsDropdown::deleteItem(['delete', 'id' => $model->id]),
 *                 ],
 *             ]);
 *         },
 *     ],
 * ]
 * ```
 */
class AdminActionsDropdown extends Widget
{
    /**
     * @var mixed The model for this row (used for generating unique IDs)
     */
    public $model;

    /**
     * @var array List of dropdown items
     * Each item is an array with:
     * - label: Display text
     * - url: Link URL (array or string)
     * - icon: FontAwesome icon class
     * - class: Additional CSS class (e.g., 'text-danger')
     * - type: 'link', 'delete', 'divider'
     * - confirm: For delete type, the confirmation message
     */
    public $items = [];

    /**
     * @var string Button size class
     */
    public $buttonClass = 'btn btn-sm btn-light';

    /**
     * @var string Dropdown menu alignment
     */
    public $menuAlign = 'dropdown-menu-end';

    /**
     * @inheritdoc
     */
    public function run()
    {
        $id = $this->getId();
        $modelId = $this->model ? (is_object($this->model) ? $this->model->id : $this->model) : $id;

        // Build dropdown items
        $menuItems = [];
        foreach ($this->items as $item) {
            if (empty($item)) {
                continue;
            }

            if (isset($item['type']) && $item['type'] === 'divider') {
                $menuItems[] = Html::tag('li', Html::tag('hr', '', ['class' => 'dropdown-divider']));
                continue;
            }

            $menuItems[] = $this->renderMenuItem($item, $modelId);
        }

        // Build dropdown
        $dropdownId = "actions-dropdown-{$modelId}";

        $button = Html::button(
            Html::tag('i', '', ['class' => 'fas fa-ellipsis-v']),
            [
                'class' => $this->buttonClass . ' admin-actions-trigger',
                'type' => 'button',
                'data-bs-toggle' => 'dropdown',
                'aria-expanded' => 'false',
                'title' => T::t('Actions'),
            ]
        );

        $menu = Html::tag('ul', implode("\n", $menuItems), [
            'class' => 'dropdown-menu admin-actions-menu ' . $this->menuAlign,
            'aria-labelledby' => $dropdownId,
        ]);

        return Html::tag('div', $button . $menu, ['class' => 'dropdown admin-actions-dropdown']);
    }

    /**
     * Render a single menu item
     * @param array $item
     * @param mixed $modelId
     * @return string
     */
    protected function renderMenuItem($item, $modelId)
    {
        $type = $item['type'] ?? 'link';
        $label = $item['label'] ?? '';
        $icon = $item['icon'] ?? '';
        $class = $item['class'] ?? '';
        $url = $item['url'] ?? '#';

        $iconHtml = $icon ? Html::tag('i', '', ['class' => $icon . ' me-2']) : '';
        $content = $iconHtml . Html::encode(T::t($label));

        $linkOptions = [
            'class' => 'dropdown-item ' . $class,
        ];

        if ($type === 'delete') {
            // Delete action - uses modal confirmation
            $confirmMessage = $item['confirm'] ?? T::t('Are you sure you want to delete this item?');
            $confirmTitle = $item['confirmTitle'] ?? T::t('Confirm Delete');

            $linkOptions['href'] = '#';
            $linkOptions['class'] .= ' admin-action-delete';
            $linkOptions['data-delete-url'] = is_array($url) ? \yii\helpers\Url::to($url) : $url;
            $linkOptions['data-confirm-message'] = $confirmMessage;
            $linkOptions['data-confirm-title'] = $confirmTitle;

            return Html::tag('li', Html::tag('a', $content, $linkOptions));
        }

        if ($type === 'ajax') {
            // AJAX action - POST request without confirmation
            $linkOptions['href'] = '#';
            $linkOptions['class'] .= ' admin-action-ajax';
            $linkOptions['data-ajax-url'] = is_array($url) ? \yii\helpers\Url::to($url) : $url;

            return Html::tag('li', Html::tag('a', $content, $linkOptions));
        }

        // Regular link
        return Html::tag('li', Html::a($content, $url, $linkOptions));
    }

    /**
     * Create a View action item
     * @param array|string $url
     * @param array $options
     * @return array
     */
    public static function viewItem($url, $options = [])
    {
        return array_merge([
            'type' => 'link',
            'label' => 'View',
            'icon' => 'fas fa-eye',
            'url' => $url,
            'class' => '',
        ], $options);
    }

    /**
     * Create an Edit action item
     * @param array|string $url
     * @param array $options
     * @return array
     */
    public static function editItem($url, $options = [])
    {
        return array_merge([
            'type' => 'link',
            'label' => 'Edit',
            'icon' => 'fas fa-edit',
            'url' => $url,
            'class' => '',
        ], $options);
    }

    /**
     * Create a Delete action item
     * @param array|string $url
     * @param array $options
     * @return array
     */
    public static function deleteItem($url, $options = [])
    {
        return array_merge([
            'type' => 'delete',
            'label' => 'Delete',
            'icon' => 'fas fa-trash',
            'url' => $url,
            'class' => 'text-danger',
            'confirm' => 'Are you sure you want to delete this item?',
            'confirmTitle' => 'Confirm Delete',
        ], $options);
    }

    /**
     * Create a Toggle Status action item (AJAX POST)
     * @param array|string $url
     * @param bool $isActive Current status
     * @param array $options
     * @return array
     */
    public static function toggleItem($url, $isActive, $options = [])
    {
        return array_merge([
            'type' => 'ajax',
            'label' => $isActive ? 'Deactivate' : 'Activate',
            'icon' => $isActive ? 'fas fa-toggle-on' : 'fas fa-toggle-off',
            'url' => $url,
            'class' => $isActive ? 'text-success' : 'text-warning',
        ], $options);
    }

    /**
     * Create a Featured toggle action item (AJAX POST)
     * @param array|string $url
     * @param bool $isFeatured Current featured status
     * @param array $options
     * @return array
     */
    public static function featuredItem($url, $isFeatured, $options = [])
    {
        return array_merge([
            'type' => 'ajax',
            'label' => $isFeatured ? 'Unfeature' : 'Feature',
            'icon' => 'fas fa-star',
            'url' => $url,
            'class' => $isFeatured ? 'text-warning' : '',
        ], $options);
    }

    /**
     * Create a Popular toggle action item (AJAX POST)
     * @param array|string $url
     * @param bool $isPopular Current popular status
     * @param array $options
     * @return array
     */
    public static function popularItem($url, $isPopular, $options = [])
    {
        return array_merge([
            'type' => 'ajax',
            'label' => $isPopular ? 'Unmark Popular' : 'Mark Popular',
            'icon' => 'fas fa-fire',
            'url' => $url,
            'class' => $isPopular ? 'text-danger' : '',
        ], $options);
    }

    /**
     * Create a Publish toggle action item (AJAX POST)
     * @param array|string $url
     * @param bool $isPublished Current published status
     * @param array $options
     * @return array
     */
    public static function publishItem($url, $isPublished, $options = [])
    {
        return array_merge([
            'type' => 'ajax',
            'label' => $isPublished ? 'Unpublish' : 'Publish',
            'icon' => $isPublished ? 'fas fa-eye-slash' : 'fas fa-eye',
            'url' => $url,
            'class' => $isPublished ? 'text-warning' : 'text-success',
        ], $options);
    }

    /**
     * Create an Archive/Hide action item (AJAX POST)
     * @param array|string $url
     * @param array $options
     * @return array
     */
    public static function archiveItem($url, $options = [])
    {
        return array_merge([
            'type' => 'ajax',
            'label' => 'Hide',
            'icon' => 'fas fa-archive',
            'url' => $url,
            'class' => 'text-danger',
        ], $options);
    }

    /**
     * Create a divider
     * @return array
     */
    public static function divider()
    {
        return ['type' => 'divider'];
    }

    /**
     * Create a custom action item
     * @param string $label
     * @param array|string $url
     * @param string $icon
     * @param array $options
     * @return array
     */
    public static function item($label, $url, $icon = '', $options = [])
    {
        return array_merge([
            'type' => 'link',
            'label' => $label,
            'icon' => $icon,
            'url' => $url,
            'class' => '',
        ], $options);
    }
}
