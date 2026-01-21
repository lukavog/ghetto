<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use app\models\ContentEvent;
use app\models\ContentEventTicket;
use app\models\EventSeat;
use app\helpers\T;

/**
 * SeatMapWidget displays an interactive seat map for event registration
 *
 * Usage:
 * ```php
 * echo SeatMapWidget::widget([
 *     'event' => $event,
 *     'inputName' => 'seat_id',
 *     'selectedSeatId' => $model->seat_id,
 *     'ticket' => $ticket, // Optional: filter by ticket's category
 * ]);
 * ```
 */
class SeatMapWidget extends Widget
{
    /**
     * @var ContentEvent The event to display seats for
     */
    public $event;

    /**
     * @var string The form input name for the selected seat
     */
    public $inputName = 'seat_id';

    /**
     * @var int|null Currently selected seat ID
     */
    public $selectedSeatId;

    /**
     * @var array HTML options for the container
     */
    public $options = ['class' => 'seat-map-widget'];

    /**
     * @var bool Whether the widget is read-only (display only, no selection)
     */
    public $readOnly = false;

    /**
     * @var ContentEventTicket|null Optional ticket to filter seats by category
     */
    public $ticket;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        if (!isset($this->options['id'])) {
            $this->options['id'] = $this->getId();
        }
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        if (!$this->event || !$this->event->hasSeatLayout()) {
            return '';
        }

        $layout = $this->event->seatLayout;
        if (!$layout) {
            return '';
        }

        $this->registerAssets();

        return $this->renderWidget($layout);
    }

    /**
     * Render the widget
     *
     * @param \app\models\EventSeatLayout $layout
     * @return string
     */
    protected function renderWidget($layout)
    {
        $html = Html::beginTag('div', $this->options);

        // Hidden input for selected seat
        if (!$this->readOnly) {
            $html .= Html::hiddenInput($this->inputName, $this->selectedSeatId, [
                'id' => $this->options['id'] . '-input',
            ]);
        }

        // Title
        $html .= Html::tag('h5', T::t('Select Your Seat'), ['class' => 'mb-3']);

        // Legend
        $html .= $this->renderLegend($layout);

        // Seat grid
        $html .= Html::beginTag('div', [
            'id' => $this->options['id'] . '-grid',
            'class' => 'seat-map-grid',
        ]);
        $html .= $this->renderSeatGrid($layout);
        $html .= Html::endTag('div');

        // Selected seat info
        if (!$this->readOnly) {
            $html .= Html::tag('div', '', [
                'id' => $this->options['id'] . '-selection',
                'class' => 'seat-selection-info mt-3',
            ]);
        }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Render the legend
     *
     * @param \app\models\EventSeatLayout $layout
     * @return string
     */
    protected function renderLegend($layout)
    {
        $html = Html::beginTag('div', ['class' => 'd-flex flex-wrap gap-3 mb-3 small']);

        // Available
        $html .= Html::tag('span',
            Html::tag('span', '', ['class' => 'legend-box legend-available']) .
            ' ' . T::t('Available')
        );

        // Selected
        if (!$this->readOnly) {
            $html .= Html::tag('span',
                Html::tag('span', '', ['class' => 'legend-box legend-selected']) .
                ' ' . T::t('Selected')
            );
        }

        // Taken
        $html .= Html::tag('span',
            Html::tag('span', '', ['class' => 'legend-box legend-taken']) .
            ' ' . T::t('Taken')
        );

        // Categories
        foreach ($layout->categories as $category) {
            $html .= Html::tag('span',
                Html::tag('span', '', [
                    'class' => 'legend-box',
                    'style' => 'background-color: ' . $category->color . ';'
                ]) .
                ' ' . Html::encode($category->name)
            );
        }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Render the seat grid
     *
     * @param \app\models\EventSeatLayout $layout
     * @return string
     */
    protected function renderSeatGrid($layout)
    {
        $seats = $layout->seats;
        if (empty($seats)) {
            return Html::tag('p', T::t('No seats available.'), ['class' => 'text-muted']);
        }

        // Find grid dimensions
        $maxX = 0;
        $maxY = 0;
        foreach ($seats as $seat) {
            $maxX = max($maxX, $seat->x_position);
            $maxY = max($maxY, $seat->y_position);
        }

        // Create seat map for quick lookup
        $seatMap = [];
        foreach ($seats as $seat) {
            $key = $seat->y_position . '-' . $seat->x_position;
            $seatMap[$key] = $seat;
        }

        // Build grid
        $gridStyle = 'display: grid; grid-template-columns: repeat(' . ($maxX + 1) . ', 36px); gap: 4px; justify-content: center;';
        $html = Html::beginTag('div', ['style' => $gridStyle]);

        for ($y = 0; $y <= $maxY; $y++) {
            for ($x = 0; $x <= $maxX; $x++) {
                $key = $y . '-' . $x;
                if (isset($seatMap[$key])) {
                    $html .= $this->renderSeat($seatMap[$key]);
                } else {
                    $html .= Html::tag('div', '', ['class' => 'seat-cell seat-empty']);
                }
            }
        }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Render a single seat
     *
     * @param EventSeat $seat
     * @return string
     */
    protected function renderSeat($seat)
    {
        $isAvailable = $seat->isAvailable($this->event->id);
        $isSelected = $this->selectedSeatId && $this->selectedSeatId == $seat->id;

        // Check if seat category matches ticket category (when ticket has restriction)
        $isWrongCategory = false;
        if ($this->ticket && $this->ticket->seat_category_id) {
            if ($seat->category_id != $this->ticket->seat_category_id) {
                $isWrongCategory = true;
            }
        }

        $classes = ['seat-cell'];
        $styles = [];

        if ($seat->is_blocked) {
            $classes[] = 'seat-blocked';
            $styles[] = 'background-color: #e9ecef;';
        } elseif ($isWrongCategory) {
            // Seat is for different category - show as unavailable for this ticket
            $classes[] = 'seat-wrong-category';
            $styles[] = 'background-color: #dee2e6;';
            $styles[] = 'opacity: 0.5;';
        } elseif (!$isAvailable) {
            $classes[] = 'seat-taken';
            $styles[] = 'background-color: #6c757d;';
        } elseif ($isSelected) {
            $classes[] = 'seat-selected';
            $styles[] = 'background-color: #28a745;';
        } else {
            $classes[] = 'seat-available';
            $color = $seat->getColor();
            $styles[] = 'background-color: ' . $color . ';';
        }

        if ($seat->is_accessible) {
            $classes[] = 'seat-accessible';
        }

        $data = [];
        // Only allow selection if: not read-only, not blocked, available, and correct category
        if (!$this->readOnly && !$seat->is_blocked && $isAvailable && !$isWrongCategory) {
            $classes[] = 'seat-selectable';
            $data = [
                'data-seat-id' => $seat->id,
                'data-seat-label' => $seat->label,
            ];
        }

        $title = $seat->label;
        if ($seat->category) {
            $title .= ' - ' . $seat->category->name;
        }
        if ($isWrongCategory) {
            $title .= ' (' . T::t('Not available for your ticket') . ')';
        }

        $options = array_merge([
            'class' => implode(' ', $classes),
            'style' => implode(' ', $styles),
            'title' => $title,
        ], $data);

        $content = $seat->is_blocked ? '' : $seat->label;

        return Html::tag('div', $content, $options);
    }

    /**
     * Register CSS and JS assets
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // CSS
        $css = <<<CSS
.seat-map-widget {
    padding: 15px;
    background: var(--bs-body-bg, #fff);
    border-radius: var(--bs-border-radius);
    border: 1px solid var(--bs-border-color);
}
.seat-map-grid {
    overflow-x: auto;
    padding: 10px 0;
}
.seat-cell {
    width: 36px;
    height: 36px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 9px;
    font-weight: 500;
    color: #fff;
    user-select: none;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
}
.seat-cell.seat-empty {
    background: transparent;
}
.seat-cell.seat-selectable {
    cursor: pointer;
    transition: transform 0.1s, box-shadow 0.1s;
}
.seat-cell.seat-selectable:hover {
    transform: scale(1.15);
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    z-index: 1;
}
.seat-cell.seat-selected {
    box-shadow: 0 0 0 3px #28a745, 0 2px 8px rgba(40,167,69,0.5);
}
.seat-cell.seat-accessible {
    border: 2px solid #f1c40f;
}
.legend-box {
    display: inline-block;
    width: 16px;
    height: 16px;
    border-radius: 3px;
    vertical-align: middle;
    margin-right: 4px;
}
.legend-available { background-color: #3498db; }
.legend-selected { background-color: #28a745; }
.legend-taken { background-color: #6c757d; }
.seat-selection-info {
    padding: 10px;
    background: var(--bs-success-bg-subtle, #d1e7dd);
    border-radius: var(--bs-border-radius);
    display: none;
}
.seat-selection-info.active {
    display: block;
}
CSS;
        $view->registerCss($css);

        // JavaScript for seat selection
        if (!$this->readOnly) {
            $widgetId = $this->options['id'];
            $js = <<<JS
(function() {
    var container = document.getElementById('{$widgetId}');
    var input = document.getElementById('{$widgetId}-input');
    var selectionInfo = document.getElementById('{$widgetId}-selection');

    container.addEventListener('click', function(e) {
        var seat = e.target.closest('.seat-selectable');
        if (!seat) return;

        // Deselect previous
        var prev = container.querySelector('.seat-selected');
        if (prev) {
            prev.classList.remove('seat-selected');
            prev.style.backgroundColor = '';
            prev.style.boxShadow = '';
        }

        // Select new
        seat.classList.add('seat-selected');
        seat.style.boxShadow = '0 0 0 3px #28a745, 0 2px 8px rgba(40,167,69,0.5)';

        // Update input
        input.value = seat.dataset.seatId;

        // Update info
        selectionInfo.innerHTML = '<strong>Selected:</strong> ' + seat.dataset.seatLabel + ' - ' + seat.dataset.seatPrice;
        selectionInfo.classList.add('active');
    });
})();
JS;
            $view->registerJs($js);
        }
    }
}
