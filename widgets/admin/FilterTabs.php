<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * FilterTabs Widget
 *
 * Renders tab-based filter navigation for admin index pages.
 *
 * Usage:
 * ```php
 * echo FilterTabs::widget([
 *     'filters' => [
 *         '' => 'All',
 *         'upcoming' => 'Upcoming',
 *         'past' => 'Past',
 *     ],
 *     'currentFilter' => $status,
 *     'filterParam' => 'status',
 * ]);
 *
 * // With counts
 * echo FilterTabs::widget([
 *     'filters' => [
 *         '' => ['label' => 'All', 'count' => $stats['total']],
 *         'published' => ['label' => 'Published', 'count' => $stats['published']],
 *         'draft' => ['label' => 'Drafts', 'count' => $stats['draft']],
 *     ],
 *     'currentFilter' => $status,
 *     'filterParam' => 'status',
 * ]);
 *
 * // With custom URL route
 * echo FilterTabs::widget([
 *     'filters' => [...],
 *     'currentFilter' => $status,
 *     'filterParam' => 'status',
 *     'route' => ['/admin/events/index'],  // custom route
 * ]);
 *
 * // Pills style
 * echo FilterTabs::widget([
 *     'filters' => [...],
 *     'currentFilter' => $status,
 *     'type' => 'pills',
 * ]);
 * ```
 */
class FilterTabs extends Widget
{
    /**
     * @var array Filter items
     * Key is the filter value, value is either:
     * - string: the label
     * - array: ['label' => string, 'count' => int, 'icon' => string, 'class' => string, 'badgeClass' => string]
     *   - badgeClass: Bootstrap badge class (default: 'bg-secondary'), e.g., 'bg-warning', 'bg-success', 'bg-danger'
     */
    public $filters = [];

    /**
     * @var string|null Current active filter value
     */
    public $currentFilter = null;

    /**
     * @var string Query parameter name for the filter
     */
    public $filterParam = 'status';

    /**
     * @var array|null Custom route for filter links. If null, uses current route.
     */
    public $route = null;

    /**
     * @var array Additional query parameters to preserve in filter links
     */
    public $preserveParams = [];

    /**
     * @var string Tab type: 'tabs', 'pills', 'underline'
     */
    public $type = 'tabs';

    /**
     * @var bool Whether to fill the width equally
     */
    public $fill = false;

    /**
     * @var bool Whether to justify tabs to full width
     */
    public $justified = false;

    /**
     * @var array HTML options for the container
     */
    public $options = ['class' => 'mb-3'];

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (empty($this->filters)) {
            return '';
        }

        $html = '';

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

        $containerOptions = $this->options;
        Html::addCssClass($containerOptions, $navClass);
        $html .= Html::beginTag('ul', $containerOptions);

            foreach ($this->filters as $filterValue => $filter) {
                // Parse filter config
                if (is_array($filter)) {
                    $label = $filter['label'] ?? '';
                    $count = $filter['count'] ?? null;
                    $icon = $filter['icon'] ?? null;
                    $itemClass = $filter['class'] ?? null;
                    $badgeClass = $filter['badgeClass'] ?? 'bg-secondary';
                } else {
                    $label = $filter;
                    $count = null;
                    $icon = null;
                    $itemClass = null;
                    $badgeClass = 'bg-secondary';
                }

                // Determine if active (cast to string to handle PHP's numeric key conversion)
                $isActive = (string)$this->currentFilter === (string)$filterValue;

                // Build URL
                $url = $this->buildFilterUrl($filterValue);

                // Build link content
                $linkContent = '';
                if ($icon) {
                    $linkContent .= Html::tag('i', '', ['class' => $icon . ' me-1']);
                }
                $linkContent .= T::t($label);
                if ($count !== null) {
                    $linkContent .= ' ' . Html::tag('span', $count, ['class' => 'badge ' . $badgeClass . ' ms-1']);
                }

                // Build link
                $linkClass = 'nav-link' . ($isActive ? ' active' : '');
                if ($itemClass) {
                    $linkClass .= ' ' . $itemClass;
                }

                $html .= Html::tag('li',
                    Html::a($linkContent, $url, ['class' => $linkClass]),
                    ['class' => 'nav-item']
                );
            }

        $html .= Html::endTag('ul');

        return $html;
    }

    /**
     * Builds the URL for a filter value
     * @param string $filterValue
     * @return array
     */
    protected function buildFilterUrl($filterValue)
    {
        // Start with route
        if ($this->route !== null) {
            $url = $this->route;
        } else {
            $url = [''];  // Current route
        }

        // Add preserved params
        foreach ($this->preserveParams as $param) {
            $value = \Yii::$app->request->get($param);
            if ($value !== null) {
                $url[$param] = $value;
            }
        }

        // Add filter param (only if not empty)
        if ($filterValue !== '') {
            $url[$this->filterParam] = $filterValue;
        }

        return $url;
    }
}
