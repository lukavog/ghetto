<?php

namespace app\widgets\admin;

use yii\base\Widget;
use yii\bootstrap5\Html;
use app\helpers\T;

/**
 * AdminStatsRow Widget
 *
 * Renders a row of statistics cards for admin views.
 *
 * Usage:
 * ```php
 * echo AdminStatsRow::widget([
 *     'stats' => [
 *         ['value' => $stats['total'], 'label' => 'Total Registrations', 'color' => 'primary'],
 *         ['value' => $stats['confirmed'], 'label' => 'Confirmed', 'color' => 'success'],
 *         ['value' => $stats['pending'], 'label' => 'Pending', 'color' => 'warning'],
 *         ['value' => $stats['checked_in'], 'label' => 'Checked In', 'color' => 'info'],
 *     ],
 *     'columns' => 4, // Number of columns (default: auto based on stat count)
 * ]);
 * ```
 */
class AdminStatsRow extends Widget
{
    /**
     * @var array Statistics to display
     * Each stat: [
     *     'value' => int|string,
     *     'label' => string,
     *     'color' => string, // Bootstrap color: primary, success, warning, danger, info, secondary
     *     'icon' => string, // Optional icon class
     *     'visible' => bool, // default: true
     * ]
     */
    public $stats = [];

    /**
     * @var int|null Number of columns (null = auto based on stat count)
     */
    public $columns = null;

    /**
     * @var array HTML options for the container
     */
    public $options = ['class' => 'row g-3 mb-4 admin-stats-row'];

    /**
     * @inheritdoc
     */
    public function run()
    {
        // Filter visible stats
        $visibleStats = array_filter($this->stats, function ($stat) {
            return !isset($stat['visible']) || $stat['visible'];
        });

        // Don't render if no visible stats
        if (empty($visibleStats)) {
            return '';
        }

        // Determine column class
        $statCount = count($visibleStats);
        $columns = $this->columns ?? $statCount;
        $colClass = $this->getColumnClass($columns);

        $html = '';

        $html .= Html::beginTag('div', $this->options);

        foreach ($visibleStats as $stat) {
            $html .= $this->renderStat($stat, $colClass);
        }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders a single stat card
     * @param array $stat
     * @param string $colClass
     * @return string
     */
    protected function renderStat($stat, $colClass)
    {
        $value = $stat['value'] ?? 0;
        $label = $stat['label'] ?? '';
        $color = $stat['color'] ?? 'primary';
        $icon = $stat['icon'] ?? null;

        // Determine text color based on background
        $textClass = in_array($color, ['warning', 'light']) ? 'text-dark' : 'text-white';

        $html = '';

        $html .= Html::beginTag('div', ['class' => $colClass]);
            $html .= Html::beginTag('div', ['class' => "card bg-{$color} {$textClass} admin-stat-card"]);
                $html .= Html::beginTag('div', ['class' => 'card-body text-center']);

                    // Optional icon
                    if ($icon) {
                        $html .= Html::tag('i', '', ['class' => $icon . ' mb-2', 'style' => 'font-size: 1.5rem;']);
                    }

                    // Value
                    $html .= Html::tag('h3', Html::encode($value), ['class' => 'mb-0']);

                    // Label
                    $html .= Html::tag('small', T::t($label));

                $html .= Html::endTag('div');
            $html .= Html::endTag('div');
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Gets the Bootstrap column class based on column count
     * @param int $columns
     * @return string
     */
    protected function getColumnClass($columns)
    {
        switch ($columns) {
            case 1:
                return 'col-12';
            case 2:
                return 'col-md-6';
            case 3:
                return 'col-md-4';
            case 4:
                return 'col-md-3';
            case 5:
            case 6:
                return 'col-md-2';
            default:
                return 'col-md-3';
        }
    }
}
