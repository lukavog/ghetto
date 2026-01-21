<?php

namespace app\widgets\admin;

use yii\grid\DataColumn;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * StatusBadgeColumn
 *
 * A GridView column that renders status values as Bootstrap badges.
 *
 * Usage:
 * ```php
 * // Basic usage with status map
 * [
 *     'class' => StatusBadgeColumn::class,
 *     'attribute' => 'status',
 *     'statusMap' => [
 *         User::STATUS_ACTIVE => ['label' => 'Active', 'class' => 'success'],
 *         User::STATUS_INACTIVE => ['label' => 'Inactive', 'class' => 'warning'],
 *         User::STATUS_DELETED => ['label' => 'Deleted', 'class' => 'danger'],
 *     ],
 * ],
 *
 * // Using model method for label
 * [
 *     'class' => StatusBadgeColumn::class,
 *     'attribute' => 'status',
 *     'labelMethod' => 'getStatusLabel',  // Model method that returns label
 *     'badgeMethod' => 'getStatusBadgeClass',  // Model method that returns badge class
 * ],
 *
 * // With filter dropdown
 * [
 *     'class' => StatusBadgeColumn::class,
 *     'attribute' => 'status',
 *     'statusMap' => [...],
 *     'filter' => User::getStatusOptions(),  // Or true to auto-generate from statusMap
 * ],
 *
 * // Shorthand for common statuses (auto-detects badge class)
 * [
 *     'class' => StatusBadgeColumn::class,
 *     'attribute' => 'status',
 *     'statusLabels' => [
 *         'active' => 'Active',
 *         'inactive' => 'Inactive',
 *         'pending' => 'Pending',
 *         'deleted' => 'Deleted',
 *     ],
 * ],
 * ```
 */
class StatusBadgeColumn extends DataColumn
{
    /**
     * @var array Status map configuration
     * Key is status value, value is ['label' => string, 'class' => string, 'icon' => string]
     */
    public $statusMap = [];

    /**
     * @var array Simple status labels (auto-detects badge class based on common patterns)
     * Key is status value, value is label
     */
    public $statusLabels = [];

    /**
     * @var string Model method name that returns the status label
     */
    public $labelMethod = null;

    /**
     * @var string Model method name that returns the badge class (e.g., 'bg-success')
     */
    public $badgeMethod = null;

    /**
     * @var string Default badge class when no match found
     */
    public $defaultClass = 'bg-secondary';

    /**
     * @var bool Whether to translate labels
     */
    public $translate = true;

    /**
     * Common status patterns for auto-detection
     */
    protected static $statusPatterns = [
        // Success patterns
        'active' => 'success',
        'published' => 'success',
        'confirmed' => 'success',
        'approved' => 'success',
        'completed' => 'success',
        'paid' => 'success',
        'enabled' => 'success',
        'yes' => 'success',
        '1' => 'success',
        'true' => 'success',
        'verified' => 'success',
        'delivered' => 'success',
        'shipped' => 'success',

        // Warning patterns
        'pending' => 'warning',
        'draft' => 'warning',
        'inactive' => 'warning',
        'waiting' => 'warning',
        'processing' => 'warning',
        'scheduled' => 'warning',
        'paused' => 'warning',

        // Danger patterns
        'deleted' => 'danger',
        'cancelled' => 'danger',
        'canceled' => 'danger',
        'failed' => 'danger',
        'rejected' => 'danger',
        'expired' => 'danger',
        'banned' => 'danger',
        'disabled' => 'danger',
        'refunded' => 'danger',

        // Info patterns
        'new' => 'info',
        'online' => 'info',
        'featured' => 'info',
        'in_progress' => 'info',

        // Secondary patterns
        'past' => 'secondary',
        'archived' => 'secondary',
        'closed' => 'secondary',
        'no' => 'secondary',
        '0' => 'secondary',
        'false' => 'secondary',

        // Primary patterns
        'scheduled' => 'primary',
        'upcoming' => 'primary',
    ];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        // Build statusMap from statusLabels if provided
        if (!empty($this->statusLabels) && empty($this->statusMap)) {
            foreach ($this->statusLabels as $value => $label) {
                $this->statusMap[$value] = [
                    'label' => $label,
                    'class' => $this->detectBadgeClass($value),
                ];
            }
        }

        // Auto-generate filter from statusMap if filter === true
        if ($this->filter === true && !empty($this->statusMap)) {
            $this->filter = [];
            foreach ($this->statusMap as $value => $config) {
                $label = is_array($config) ? ($config['label'] ?? $value) : $config;
                $this->filter[$value] = $this->translate ? T::t($label) : $label;
            }
        }
    }

    /**
     * @inheritdoc
     */
    protected function renderDataCellContent($model, $key, $index)
    {
        $value = $this->getDataCellValue($model, $key, $index);

        // Use model methods if specified
        if ($this->labelMethod && method_exists($model, $this->labelMethod)) {
            $label = $model->{$this->labelMethod}();
        } elseif (isset($this->statusMap[$value])) {
            $config = $this->statusMap[$value];
            $label = is_array($config) ? ($config['label'] ?? $value) : $config;
        } else {
            $label = $value;
        }

        // Get badge class
        if ($this->badgeMethod && method_exists($model, $this->badgeMethod)) {
            $badgeClass = $model->{$this->badgeMethod}();
            // Ensure it has 'badge' prefix if it's just 'bg-xxx'
            if (strpos($badgeClass, 'badge') === false) {
                $badgeClass = 'badge ' . $badgeClass;
            }
        } elseif (isset($this->statusMap[$value])) {
            $config = $this->statusMap[$value];
            $class = is_array($config) ? ($config['class'] ?? $this->defaultClass) : $this->detectBadgeClass($value);
            $badgeClass = 'badge bg-' . ltrim($class, 'bg-');
        } else {
            $badgeClass = 'badge ' . $this->defaultClass;
        }

        // Get icon if specified
        $icon = '';
        if (isset($this->statusMap[$value]) && is_array($this->statusMap[$value]) && isset($this->statusMap[$value]['icon'])) {
            $icon = Html::tag('i', '', ['class' => $this->statusMap[$value]['icon'] . ' me-1']);
        }

        // Translate label
        if ($this->translate && $label) {
            $label = T::t($label);
        }

        return Html::tag('span', $icon . Html::encode($label), ['class' => $badgeClass]);
    }

    /**
     * Detect badge class based on common status patterns
     * @param string $status
     * @return string
     */
    protected function detectBadgeClass($status)
    {
        $normalized = strtolower(str_replace(['-', '_'], '', (string)$status));

        foreach (static::$statusPatterns as $pattern => $class) {
            $normalizedPattern = strtolower(str_replace(['-', '_'], '', $pattern));
            if ($normalized === $normalizedPattern || strpos($normalized, $normalizedPattern) !== false) {
                return $class;
            }
        }

        return ltrim($this->defaultClass, 'bg-');
    }
}
