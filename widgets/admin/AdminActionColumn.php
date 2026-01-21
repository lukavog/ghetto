<?php

namespace app\widgets\admin;

use Yii;
use yii\grid\ActionColumn;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AdminActionColumn
 *
 * A GridView ActionColumn with standardized admin button styling.
 * Supports both inline buttons and dropdown menu patterns.
 *
 * Usage - Inline Buttons (legacy):
 * ```php
 * // Basic usage (view, update, delete)
 * [
 *     'class' => AdminActionColumn::class,
 * ],
 *
 * // Custom template
 * [
 *     'class' => AdminActionColumn::class,
 *     'template' => '{view} {update}',
 * ],
 * ```
 *
 * Usage - Dropdown Menu (recommended):
 * ```php
 * [
 *     'class' => AdminActionColumn::class,
 *     'dropdown' => true,
 * ],
 *
 * // With custom dropdown items
 * [
 *     'class' => AdminActionColumn::class,
 *     'dropdown' => true,
 *     'dropdownItems' => function ($model) {
 *         return [
 *             AdminActionsDropdown::viewItem(['view', 'id' => $model->id]),
 *             AdminActionsDropdown::editItem(['update', 'id' => $model->id]),
 *             AdminActionsDropdown::divider(),
 *             AdminActionsDropdown::deleteItem(['delete', 'id' => $model->id]),
 *         ];
 *     },
 * ],
 * ```
 */
class AdminActionColumn extends ActionColumn
{
    /**
     * @var string Default header width
     */
    public $headerOptions = ['style' => 'width: 150px'];

    /**
     * @var bool Whether to use dropdown menu instead of inline buttons
     */
    public $dropdown = false;

    /**
     * @var callable|array Custom dropdown items callback or array
     * If callable: function($model) { return [...]; }
     * If not set, default items (view, edit, delete) are used
     */
    public $dropdownItems = null;

    /**
     * @var array View button options
     */
    public $viewOptions = [];

    /**
     * @var array Update button options
     */
    public $updateOptions = [];

    /**
     * @var array Delete button options
     */
    public $deleteOptions = [];

    /**
     * Default button configurations
     */
    protected static $defaultButtons = [
        'view' => [
            'icon' => 'fas fa-eye',
            'class' => 'btn-info',
            'title' => 'View',
        ],
        'update' => [
            'icon' => 'fas fa-edit',
            'class' => 'btn-secondary',
            'title' => 'Edit',
        ],
        'delete' => [
            'icon' => 'fas fa-trash',
            'class' => 'btn-danger',
            'title' => 'Delete',
            'confirm' => 'Are you sure you want to delete this item?',
            'method' => 'post',
        ],
    ];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if ($this->dropdown) {
            // Dropdown mode: use AdminActionsDropdown widget
            $this->headerOptions = ['style' => 'width: 60px'];
            $this->template = '{dropdown}';
            $this->buttons['dropdown'] = function ($url, $model, $key) {
                return $this->renderDropdown($model);
            };
        } else {
            // Legacy inline button mode
            $this->initButton('view', $this->viewOptions);
            $this->initButton('update', $this->updateOptions);
            $this->initButton('delete', $this->deleteOptions);
        }
    }

    /**
     * Render the dropdown menu for a model
     * @param mixed $model
     * @return string
     */
    protected function renderDropdown($model)
    {
        // Get items from callback or use defaults
        if ($this->dropdownItems !== null) {
            $items = is_callable($this->dropdownItems)
                ? call_user_func($this->dropdownItems, $model)
                : $this->dropdownItems;
        } else {
            // Default items: view, edit, divider, delete
            $items = $this->getDefaultDropdownItems($model);
        }

        return AdminActionsDropdown::widget([
            'model' => $model,
            'items' => $items,
        ]);
    }

    /**
     * Get default dropdown items for a model
     * @param mixed $model
     * @return array
     */
    protected function getDefaultDropdownItems($model)
    {
        $items = [];
        $controller = $this->controller ?: Yii::$app->controller->getUniqueId();

        // View button
        $viewConfig = array_merge(static::$defaultButtons['view'], $this->viewOptions);
        if ($this->isButtonVisible('view', $viewConfig, $model)) {
            $items[] = AdminActionsDropdown::viewItem(
                ['/' . $controller . '/view', 'id' => $model->id],
                ['label' => $viewConfig['title']]
            );
        }

        // Edit button
        $updateConfig = array_merge(static::$defaultButtons['update'], $this->updateOptions);
        if ($this->isButtonVisible('update', $updateConfig, $model)) {
            $items[] = AdminActionsDropdown::editItem(
                ['/' . $controller . '/update', 'id' => $model->id],
                ['label' => $updateConfig['title']]
            );
        }

        // Divider before delete
        $deleteConfig = array_merge(static::$defaultButtons['delete'], $this->deleteOptions);
        if ($this->isButtonVisible('delete', $deleteConfig, $model)) {
            $items[] = AdminActionsDropdown::divider();
            $items[] = AdminActionsDropdown::deleteItem(
                ['/' . $controller . '/delete', 'id' => $model->id],
                [
                    'label' => $deleteConfig['title'],
                    'confirm' => $deleteConfig['confirm'] ?? 'Are you sure you want to delete this item?',
                ]
            );
        }

        return $items;
    }

    /**
     * Check if a button should be visible
     * @param string $name
     * @param array $config
     * @param mixed $model
     * @return bool
     */
    protected function isButtonVisible($name, $config, $model)
    {
        // Check visibility callback/value
        if (isset($config['visible'])) {
            $visible = is_callable($config['visible'])
                ? call_user_func($config['visible'], $model, null)
                : $config['visible'];
            if (!$visible) {
                return false;
            }
        }

        // Check permission
        if (isset($config['permission']) && !Yii::$app->user->can($config['permission'])) {
            return false;
        }

        return true;
    }

    /**
     * Initialize a button with merged configuration
     * @param string $name
     * @param array $options
     */
    protected function initButton($name, $options)
    {
        // Always override parent buttons with our custom styling
        $config = array_merge(static::$defaultButtons[$name] ?? [], $options);

        $this->buttons[$name] = function ($url, $model, $key) use ($name, $config) {
            // Check visibility
            if (isset($config['visible'])) {
                $visible = is_callable($config['visible'])
                    ? call_user_func($config['visible'], $model, $key)
                    : $config['visible'];
                if (!$visible) {
                    return '';
                }
            }

            // Check permission
            if (isset($config['permission']) && !Yii::$app->user->can($config['permission'])) {
                return '';
            }

            return static::button($name, $url, $model, $config);
        };
    }

    /**
     * Create a standardized admin action button
     *
     * @param string $action Action name
     * @param string $url Button URL
     * @param mixed $model The model
     * @param array $options Button options:
     *   - icon: Icon class (e.g., 'fas fa-eye')
     *   - class: Button class (e.g., 'btn-primary')
     *   - title: Button title/tooltip
     *   - confirm: Confirmation message
     *   - method: HTTP method (post, delete, etc.)
     *   - options: Additional HTML attributes
     * @return string
     */
    public static function button($action, $url, $model, $options = [])
    {
        $defaults = static::$defaultButtons[$action] ?? [
            'icon' => 'fas fa-circle',
            'class' => 'btn-outline-secondary',
            'title' => ucfirst($action),
        ];

        $config = array_merge($defaults, $options);

        $icon = $config['icon'] ?? '';
        $class = 'btn btn-sm ' . ($config['class'] ?? 'btn-outline-secondary');
        $title = T::t($config['title'] ?? ucfirst($action));

        $htmlOptions = [
            'class' => $class,
            'title' => $title,
        ];

        // Add confirmation
        if (!empty($config['confirm'])) {
            $htmlOptions['data-confirm'] = T::t($config['confirm']);
        }

        // Add method
        if (!empty($config['method'])) {
            $htmlOptions['data-method'] = $config['method'];
        }

        // Merge additional options
        if (!empty($config['options'])) {
            $htmlOptions = array_merge($htmlOptions, $config['options']);
        }

        $iconHtml = $icon ? Html::tag('i', '', ['class' => $icon]) : '';

        return Html::a($iconHtml, $url, $htmlOptions);
    }

    /**
     * Create a view button
     * @param string $url
     * @param mixed $model
     * @param array $options
     * @return string
     */
    public static function viewButton($url, $model = null, $options = [])
    {
        return static::button('view', $url, $model, $options);
    }

    /**
     * Create an update button
     * @param string $url
     * @param mixed $model
     * @param array $options
     * @return string
     */
    public static function updateButton($url, $model = null, $options = [])
    {
        return static::button('update', $url, $model, $options);
    }

    /**
     * Create a delete button
     * @param string $url
     * @param mixed $model
     * @param array $options
     * @return string
     */
    public static function deleteButton($url, $model = null, $options = [])
    {
        return static::button('delete', $url, $model, $options);
    }

    /**
     * Create a toggle button
     * @param string $url
     * @param bool $isActive Current state
     * @param array $options
     * @return string
     */
    public static function toggleButton($url, $isActive, $options = [])
    {
        $defaults = [
            'icon' => $isActive ? 'fas fa-toggle-on' : 'fas fa-toggle-off',
            'class' => $isActive ? 'btn-outline-success' : 'btn-outline-warning',
            'title' => 'Toggle Status',
        ];
        return static::button('toggle', $url, null, array_merge($defaults, $options));
    }

    /**
     * Create a custom button with icon only
     * @param string $url
     * @param string $icon
     * @param string $title
     * @param string $class
     * @param array $options
     * @return string
     */
    public static function iconButton($url, $icon, $title, $class = 'btn-secondary', $options = [])
    {
        return static::button('custom', $url, null, array_merge([
            'icon' => $icon,
            'class' => $class,
            'title' => $title,
        ], $options));
    }

    /**
     * Create a toggle-featured button
     * @param string|array $url
     * @param bool $isFeatured Current featured state
     * @param array $options
     * @return string
     */
    public static function toggleFeaturedButton($url, $isFeatured, $options = [])
    {
        $defaults = [
            'icon' => 'fas fa-star',
            'class' => $isFeatured ? 'btn-warning' : 'btn-outline-warning',
            'title' => $isFeatured ? 'Unfeature' : 'Feature',
            'method' => 'post',
        ];
        return static::button('toggle-featured', $url, null, array_merge($defaults, $options));
    }

    /**
     * Create a toggle-popular button
     * @param string|array $url
     * @param bool $isPopular Current popular state
     * @param array $options
     * @return string
     */
    public static function togglePopularButton($url, $isPopular, $options = [])
    {
        $defaults = [
            'icon' => 'fas fa-star',
            'class' => $isPopular ? 'btn-warning' : 'btn-outline-warning',
            'title' => $isPopular ? 'Unmark Popular' : 'Mark Popular',
            'method' => 'post',
        ];
        return static::button('toggle-popular', $url, null, array_merge($defaults, $options));
    }

    /**
     * Create a hide/unhide button
     * @param string|array $url
     * @param bool $isHidden Current hidden state
     * @param array $options
     * @return string
     */
    public static function toggleHiddenButton($url, $isHidden, $options = [])
    {
        $defaults = [
            'icon' => $isHidden ? 'fas fa-eye' : 'fas fa-eye-slash',
            'class' => $isHidden ? 'btn-success' : 'btn-outline-secondary',
            'title' => $isHidden ? 'Unhide' : 'Hide',
            'method' => 'post',
        ];
        return static::button('toggle-hidden', $url, null, array_merge($defaults, $options));
    }
}
