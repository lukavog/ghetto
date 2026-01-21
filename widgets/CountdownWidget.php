<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\bootstrap5\Html;
use yii\web\View;
use app\helpers\T;

/**
 * CountdownWidget
 *
 * Renders a JavaScript countdown timer to a target date/time.
 *
 * Usage:
 * ```php
 * // Basic countdown to a date
 * echo CountdownWidget::widget([
 *     'targetDate' => '2025-12-31 23:59:59',
 * ]);
 *
 * // With labels
 * echo CountdownWidget::widget([
 *     'targetDate' => '2025-12-31',
 *     'showLabels' => true,
 * ]);
 *
 * // Custom labels
 * echo CountdownWidget::widget([
 *     'targetDate' => $event->start_datetime,
 *     'labels' => ['days' => 'Days', 'hours' => 'Hrs', 'minutes' => 'Min', 'seconds' => 'Sec'],
 * ]);
 *
 * // Without seconds
 * echo CountdownWidget::widget([
 *     'targetDate' => $saleEndDate,
 *     'showSeconds' => false,
 * ]);
 *
 * // Compact display
 * echo CountdownWidget::widget([
 *     'targetDate' => $deadline,
 *     'layout' => 'compact',
 * ]);
 *
 * // With completion callback
 * echo CountdownWidget::widget([
 *     'targetDate' => $eventDate,
 *     'expiredMessage' => 'Event has started!',
 *     'onComplete' => 'function() { location.reload(); }',
 * ]);
 *
 * // Event countdown card
 * echo CountdownWidget::widget([
 *     'targetDate' => $event->start_datetime,
 *     'layout' => 'card',
 *     'title' => 'Event Starts In',
 * ]);
 * ```
 */
class CountdownWidget extends Widget
{
    /**
     * @var string Target date/time (any format parseable by strtotime or DateTime)
     */
    public $targetDate;

    /**
     * @var string|null Timezone for the target date (defaults to app timezone)
     */
    public $timezone = null;

    /**
     * @var bool Whether to show labels under numbers
     */
    public $showLabels = true;

    /**
     * @var bool Whether to show days
     */
    public $showDays = true;

    /**
     * @var bool Whether to show hours
     */
    public $showHours = true;

    /**
     * @var bool Whether to show minutes
     */
    public $showMinutes = true;

    /**
     * @var bool Whether to show seconds
     */
    public $showSeconds = true;

    /**
     * @var array Labels for each unit
     */
    public $labels = [
        'days' => 'Days',
        'hours' => 'Hours',
        'minutes' => 'Minutes',
        'seconds' => 'Seconds',
    ];

    /**
     * @var string Layout: 'default', 'compact', 'card', 'minimal'
     */
    public $layout = 'default';

    /**
     * @var string|null Title displayed above the countdown
     */
    public $title = null;

    /**
     * @var string|null Message to show when countdown expires
     */
    public $expiredMessage = null;

    /**
     * @var string|null JavaScript callback when countdown completes
     */
    public $onComplete = null;

    /**
     * @var bool Whether to hide when expired
     */
    public $hideOnExpired = false;

    /**
     * @var bool Whether to translate labels
     */
    public $translate = true;

    /**
     * @var array HTML options for the container
     */
    public $options = [];

    /**
     * @var string Number size class
     */
    public $numberClass = 'display-4 fw-bold';

    /**
     * @var string Label size class
     */
    public $labelClass = 'text-muted small text-uppercase';

    /**
     * @inheritdoc
     */
    public function run()
    {
        $id = $this->getId();

        // Parse target date
        $targetTimestamp = $this->getTargetTimestamp();
        if ($targetTimestamp === false) {
            return Html::tag('div', 'Invalid date', ['class' => 'text-danger']);
        }

        // Register JavaScript
        $this->registerJs($id, $targetTimestamp);

        // Render HTML
        return $this->renderCountdown($id);
    }

    /**
     * Gets the target timestamp in milliseconds
     * @return int|false
     */
    protected function getTargetTimestamp()
    {
        if ($this->targetDate instanceof \DateTime) {
            return $this->targetDate->getTimestamp() * 1000;
        }

        $timezone = $this->timezone ?? Yii::$app->timeZone;

        try {
            $date = new \DateTime($this->targetDate, new \DateTimeZone($timezone));
            return $date->getTimestamp() * 1000;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Renders the countdown HTML
     * @param string $id
     * @return string
     */
    protected function renderCountdown($id)
    {
        switch ($this->layout) {
            case 'card':
                return $this->renderCardLayout($id);
            case 'compact':
                return $this->renderCompactLayout($id);
            case 'minimal':
                return $this->renderMinimalLayout($id);
            default:
                return $this->renderDefaultLayout($id);
        }
    }

    /**
     * Renders the default layout
     * @param string $id
     * @return string
     */
    protected function renderDefaultLayout($id)
    {
        $containerOptions = array_merge([
            'id' => $id,
            'class' => 'countdown-widget text-center',
        ], $this->options);

        $html = Html::beginTag('div', $containerOptions);

            // Title
            if ($this->title) {
                $html .= Html::tag('h4', $this->translate ? T::t($this->title) : $this->title, ['class' => 'countdown-title mb-3']);
            }

            // Countdown display
            $html .= Html::beginTag('div', ['class' => 'd-flex justify-content-center gap-4 countdown-display']);

                if ($this->showDays) {
                    $html .= $this->renderUnit('days', $this->labels['days']);
                }
                if ($this->showHours) {
                    $html .= $this->renderUnit('hours', $this->labels['hours']);
                }
                if ($this->showMinutes) {
                    $html .= $this->renderUnit('minutes', $this->labels['minutes']);
                }
                if ($this->showSeconds) {
                    $html .= $this->renderUnit('seconds', $this->labels['seconds']);
                }

            $html .= Html::endTag('div');

            // Expired message container
            if ($this->expiredMessage) {
                $html .= Html::tag('div', '', [
                    'class' => 'countdown-expired d-none',
                    'data-message' => $this->translate ? T::t($this->expiredMessage) : $this->expiredMessage,
                ]);
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders the card layout
     * @param string $id
     * @return string
     */
    protected function renderCardLayout($id)
    {
        $containerOptions = array_merge([
            'id' => $id,
            'class' => 'countdown-widget',
        ], $this->options);

        $html = Html::beginTag('div', $containerOptions);
        $html .= Html::beginTag('div', ['class' => 'card']);
        $html .= Html::beginTag('div', ['class' => 'card-body text-center']);

            // Title
            if ($this->title) {
                $html .= Html::tag('h5', $this->translate ? T::t($this->title) : $this->title, ['class' => 'card-title mb-3']);
            }

            // Countdown display
            $html .= Html::beginTag('div', ['class' => 'row g-2 countdown-display']);

                if ($this->showDays) {
                    $html .= Html::beginTag('div', ['class' => 'col']);
                        $html .= $this->renderCardUnit('days', $this->labels['days']);
                    $html .= Html::endTag('div');
                }
                if ($this->showHours) {
                    $html .= Html::beginTag('div', ['class' => 'col']);
                        $html .= $this->renderCardUnit('hours', $this->labels['hours']);
                    $html .= Html::endTag('div');
                }
                if ($this->showMinutes) {
                    $html .= Html::beginTag('div', ['class' => 'col']);
                        $html .= $this->renderCardUnit('minutes', $this->labels['minutes']);
                    $html .= Html::endTag('div');
                }
                if ($this->showSeconds) {
                    $html .= Html::beginTag('div', ['class' => 'col']);
                        $html .= $this->renderCardUnit('seconds', $this->labels['seconds']);
                    $html .= Html::endTag('div');
                }

            $html .= Html::endTag('div');

        $html .= Html::endTag('div');
        $html .= Html::endTag('div');
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders the compact layout
     * @param string $id
     * @return string
     */
    protected function renderCompactLayout($id)
    {
        $containerOptions = array_merge([
            'id' => $id,
            'class' => 'countdown-widget countdown-compact',
        ], $this->options);

        $html = Html::beginTag('div', $containerOptions);

            if ($this->title) {
                $html .= Html::tag('span', ($this->translate ? T::t($this->title) : $this->title) . ': ', ['class' => 'countdown-title me-2']);
            }

            $html .= Html::beginTag('span', ['class' => 'countdown-display fw-bold']);
                $html .= Html::tag('span', '00', ['data-unit' => 'days']);
                $html .= ':';
                $html .= Html::tag('span', '00', ['data-unit' => 'hours']);
                $html .= ':';
                $html .= Html::tag('span', '00', ['data-unit' => 'minutes']);
                if ($this->showSeconds) {
                    $html .= ':';
                    $html .= Html::tag('span', '00', ['data-unit' => 'seconds']);
                }
            $html .= Html::endTag('span');

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders the minimal layout
     * @param string $id
     * @return string
     */
    protected function renderMinimalLayout($id)
    {
        $containerOptions = array_merge([
            'id' => $id,
            'class' => 'countdown-widget countdown-minimal d-inline-flex gap-2 align-items-baseline',
        ], $this->options);

        $html = Html::beginTag('div', $containerOptions);

            if ($this->showDays) {
                $html .= Html::tag('span', '00', ['data-unit' => 'days', 'class' => 'fw-bold']) . 'd ';
            }
            if ($this->showHours) {
                $html .= Html::tag('span', '00', ['data-unit' => 'hours', 'class' => 'fw-bold']) . 'h ';
            }
            if ($this->showMinutes) {
                $html .= Html::tag('span', '00', ['data-unit' => 'minutes', 'class' => 'fw-bold']) . 'm ';
            }
            if ($this->showSeconds) {
                $html .= Html::tag('span', '00', ['data-unit' => 'seconds', 'class' => 'fw-bold']) . 's';
            }

        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders a single unit for default layout
     * @param string $unit
     * @param string $label
     * @return string
     */
    protected function renderUnit($unit, $label)
    {
        $html = Html::beginTag('div', ['class' => 'countdown-unit']);
            $html .= Html::tag('div', '00', [
                'class' => $this->numberClass,
                'data-unit' => $unit,
            ]);
            if ($this->showLabels) {
                $html .= Html::tag('div', $this->translate ? T::t($label) : $label, ['class' => $this->labelClass]);
            }
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Renders a single unit for card layout
     * @param string $unit
     * @param string $label
     * @return string
     */
    protected function renderCardUnit($unit, $label)
    {
        $html = Html::beginTag('div', ['class' => 'bg-light rounded p-2']);
            $html .= Html::tag('div', '00', [
                'class' => 'h4 mb-0 fw-bold',
                'data-unit' => $unit,
            ]);
            if ($this->showLabels) {
                $html .= Html::tag('small', $this->translate ? T::t($label) : $label, ['class' => 'text-muted']);
            }
        $html .= Html::endTag('div');

        return $html;
    }

    /**
     * Registers the JavaScript for the countdown
     * @param string $id
     * @param int $targetTimestamp
     */
    protected function registerJs($id, $targetTimestamp)
    {
        $onComplete = $this->onComplete ?? 'null';
        $hideOnExpired = $this->hideOnExpired ? 'true' : 'false';

        $js = <<<JS
(function() {
    var container = document.getElementById('{$id}');
    if (!container) return;

    var targetTime = {$targetTimestamp};
    var onComplete = {$onComplete};
    var hideOnExpired = {$hideOnExpired};

    function updateCountdown() {
        var now = Date.now();
        var diff = targetTime - now;

        if (diff <= 0) {
            // Expired
            var expiredEl = container.querySelector('.countdown-expired');
            var displayEl = container.querySelector('.countdown-display');

            if (hideOnExpired) {
                container.style.display = 'none';
            } else if (expiredEl && expiredEl.dataset.message) {
                if (displayEl) displayEl.classList.add('d-none');
                expiredEl.classList.remove('d-none');
                expiredEl.textContent = expiredEl.dataset.message;
            } else {
                // Set all to 0
                setUnit('days', 0);
                setUnit('hours', 0);
                setUnit('minutes', 0);
                setUnit('seconds', 0);
            }

            if (typeof onComplete === 'function') {
                onComplete();
            }
            return;
        }

        var seconds = Math.floor(diff / 1000);
        var minutes = Math.floor(seconds / 60);
        var hours = Math.floor(minutes / 60);
        var days = Math.floor(hours / 24);

        setUnit('days', days);
        setUnit('hours', hours % 24);
        setUnit('minutes', minutes % 60);
        setUnit('seconds', seconds % 60);

        requestAnimationFrame(updateCountdown);
    }

    function setUnit(unit, value) {
        var el = container.querySelector('[data-unit="' + unit + '"]');
        if (el) {
            el.textContent = String(value).padStart(2, '0');
        }
    }

    updateCountdown();
})();
JS;

        $this->view->registerJs($js, View::POS_END);
    }
}
