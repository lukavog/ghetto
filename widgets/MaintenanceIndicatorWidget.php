<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\web\View;
use app\helpers\MaintenanceHelper;
use app\helpers\T;

/**
 * MaintenanceIndicatorWidget
 *
 * Floating indicator shown to all users during soft maintenance mode.
 * Users can still browse the site, but are informed maintenance is in progress.
 *
 * Features:
 *   - Configurable corner position (top-left, top-right, bottom-left, bottom-right)
 *   - Pulsing animation for attention (respects prefers-reduced-motion)
 *   - Optional end time display
 *   - Optional dismiss functionality (session-based)
 *   - Dark mode support via design tokens
 *   - Mobile responsive
 *
 * Usage:
 *   <?php echo MaintenanceIndicatorWidget::widget(); ?>
 *   <?php echo MaintenanceIndicatorWidget::widget(['position' => 'top-left']); ?>
 *
 * Configuration (config/params/maintenance.php):
 *   'indicator' => [
 *       'enabled' => true,
 *       'position' => 'top-right',
 *       'icon' => 'fas fa-tools',
 *       'showEndTime' => true,
 *       'dismissible' => false,
 *   ],
 */
class MaintenanceIndicatorWidget extends Widget
{
    /**
     * @var string|null Position: 'top-left', 'top-right', 'bottom-left', 'bottom-right'
     */
    public $position = null;

    /**
     * @var string|null Override icon class (FontAwesome)
     */
    public $icon = null;

    /**
     * @var bool|null Whether to show end time
     */
    public $showEndTime = null;

    /**
     * @var bool|null Whether indicator can be dismissed
     */
    public $dismissible = null;

    /**
     * @var string Additional CSS class
     */
    public $cssClass = '';

    /**
     * @var bool Force show even if maintenance is not active (for testing)
     */
    public $forceShow = false;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // Load defaults from configuration
        $config = MaintenanceHelper::getIndicatorConfig();

        if ($this->position === null) {
            $this->position = $config['position'] ?? 'top-right';
        }

        if ($this->icon === null) {
            $this->icon = $config['icon'] ?? 'fas fa-tools';
        }

        if ($this->showEndTime === null) {
            $this->showEndTime = $config['showEndTime'] ?? true;
        }

        if ($this->dismissible === null) {
            $this->dismissible = $config['dismissible'] ?? false;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        // Check if maintenance mode is active
        if (!MaintenanceHelper::isActive() && !$this->forceShow) {
            return '';
        }

        // Check if indicator feature is enabled
        if (!MaintenanceHelper::isIndicatorEnabled() && !$this->forceShow) {
            return '';
        }

        $this->registerAssets();
        return $this->renderIndicator();
    }

    /**
     * Render the maintenance indicator
     *
     * @return string
     */
    protected function renderIndicator()
    {
        $endTime = $this->showEndTime ? MaintenanceHelper::getFormattedEndTime() : null;

        $classes = $this->buildCssClasses();

        $output = '';

        $output .= Html::beginTag('div', [
            'id' => 'maintenance-indicator',
            'class' => $classes,
            'role' => 'status',
            'aria-live' => 'polite',
            'aria-label' => T::t('Maintenance mode active'),
        ]);

            // Icon
            $output .= Html::tag('div',
                Html::tag('i', '', ['class' => $this->icon]),
                ['class' => 'maintenance-indicator-icon']
            );

            // Content
            $output .= Html::beginTag('div', ['class' => 'maintenance-indicator-content']);

                // Title
                $output .= Html::tag('span', T::t('Maintenance'), ['class' => 'maintenance-indicator-title']);

                // End time
                if ($endTime) {
                    $output .= Html::beginTag('span', ['class' => 'maintenance-indicator-time']);
                        $output .= Html::tag('i', '', ['class' => 'fas fa-clock me-1']);
                        $output .= T::t('Until: {time}', ['time' => $endTime]);
                    $output .= Html::endTag('span');
                }

            $output .= Html::endTag('div');

            // Dismiss button
            if ($this->dismissible) {
                $output .= Html::button(
                    Html::tag('i', '', ['class' => 'fas fa-times']),
                    [
                        'class' => 'maintenance-indicator-dismiss',
                        'type' => 'button',
                        'aria-label' => T::t('Dismiss notification'),
                    ]
                );
            }

        $output .= Html::endTag('div');

        return $output;
    }

    /**
     * Build CSS classes for the indicator
     *
     * @return string
     */
    protected function buildCssClasses()
    {
        $classes = ['maintenance-indicator'];

        // Position
        $classes[] = 'maintenance-indicator-position-' . $this->position;

        // Animation
        $classes[] = 'maintenance-indicator-pulse';

        // Custom class
        if (!empty($this->cssClass)) {
            $classes[] = $this->cssClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Register CSS and JavaScript assets
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // Register inline CSS
        $view->registerCss($this->generateCss());

        // Register JavaScript (for dismiss functionality)
        if ($this->dismissible) {
            $view->registerJs($this->generateJs(), View::POS_END);
        }
    }

    /**
     * Generate CSS styles
     *
     * @return string
     */
    protected function generateCss()
    {
        return <<<CSS
/* Maintenance Indicator Widget */
.maintenance-indicator {
    --maintenance-indicator-bg: var(--color-warning-500);
    --maintenance-indicator-bg-hover: var(--color-warning-600);
    --maintenance-indicator-text: var(--color-neutral-900);
}

[data-theme="dark"] .maintenance-indicator {
    --maintenance-indicator-bg: var(--color-warning-600);
    --maintenance-indicator-bg-hover: var(--color-warning-500);
    --maintenance-indicator-text: var(--color-neutral-0);
}

.maintenance-indicator {
    position: fixed;
    z-index: var(--z-toast);
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-3) var(--space-4);
    background: var(--maintenance-indicator-bg);
    color: var(--maintenance-indicator-text);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    font-size: var(--font-size-sm);
    max-width: 280px;
    transition:
        transform var(--duration-300) var(--ease-out),
        opacity var(--duration-300) var(--ease-out);
}

/* Position variants */
.maintenance-indicator-position-top-left {
    top: calc(var(--header-height) + var(--space-4));
    left: var(--space-4);
}

.maintenance-indicator-position-top-right {
    top: calc(var(--header-height) + var(--space-4));
    right: var(--space-4);
}

.maintenance-indicator-position-bottom-left {
    bottom: var(--space-4);
    left: var(--space-4);
}

.maintenance-indicator-position-bottom-right {
    bottom: var(--space-4);
    right: var(--space-4);
}

/* Icon */
.maintenance-indicator-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background: rgba(0, 0, 0, 0.15);
    border-radius: var(--radius-md);
    flex-shrink: 0;
}

.maintenance-indicator-icon i {
    font-size: var(--font-size-lg);
}

/* Content */
.maintenance-indicator-content {
    display: flex;
    flex-direction: column;
    gap: var(--space-1);
    min-width: 0;
}

.maintenance-indicator-title {
    font-weight: var(--font-weight-semibold);
    font-size: var(--font-size-sm);
}

.maintenance-indicator-time {
    font-size: var(--font-size-xs);
    opacity: 0.85;
    display: flex;
    align-items: center;
}

/* Dismiss button */
.maintenance-indicator-dismiss {
    position: absolute;
    top: var(--space-1);
    right: var(--space-1);
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    border: none;
    color: inherit;
    opacity: 0.7;
    cursor: pointer;
    border-radius: var(--radius-sm);
    transition: opacity var(--duration-200) var(--ease-in-out);
}

.maintenance-indicator-dismiss:hover {
    opacity: 1;
}

.maintenance-indicator-dismiss i {
    font-size: var(--font-size-xs);
}

/* Pulsing animation */
.maintenance-indicator-pulse {
    animation: maintenancePulse 2s ease-in-out infinite;
}

@keyframes maintenancePulse {
    0%, 100% {
        box-shadow: var(--shadow-lg);
    }
    50% {
        box-shadow:
            var(--shadow-lg),
            0 0 0 4px rgba(245, 158, 11, 0.3);
    }
}

/* Hidden state (for dismiss) */
.maintenance-indicator.hidden {
    opacity: 0;
    pointer-events: none;
    transform: translateY(-10px);
}

/* Mobile responsive */
@media (max-width: 768px) {
    .maintenance-indicator {
        max-width: calc(100vw - var(--space-8));
        padding: var(--space-2) var(--space-3);
    }

    .maintenance-indicator-position-top-left,
    .maintenance-indicator-position-top-right {
        top: calc(var(--header-height-mobile) + var(--space-3));
    }

    .maintenance-indicator-position-top-left {
        left: var(--space-3);
    }

    .maintenance-indicator-position-top-right {
        right: var(--space-3);
    }

    .maintenance-indicator-position-bottom-left {
        left: var(--space-3);
    }

    .maintenance-indicator-position-bottom-right {
        right: var(--space-3);
    }

    .maintenance-indicator-icon {
        width: 32px;
        height: 32px;
    }

    .maintenance-indicator-icon i {
        font-size: var(--font-size-base);
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    .maintenance-indicator-pulse {
        animation: none;
    }

    .maintenance-indicator {
        transition: none;
    }
}

/* High contrast mode */
@media (prefers-contrast: more) {
    .maintenance-indicator {
        border: 2px solid var(--maintenance-indicator-text);
    }
}
CSS;
    }

    /**
     * Generate JavaScript code
     *
     * @return string
     */
    protected function generateJs()
    {
        $sessionKey = 'maintenance_indicator_dismissed_' . date('Ymd');

        return <<<JS
(function() {
    var indicator = document.getElementById('maintenance-indicator');
    if (!indicator) return;

    var dismissBtn = indicator.querySelector('.maintenance-indicator-dismiss');
    var sessionKey = '{$sessionKey}';

    // Check if already dismissed this session
    if (sessionStorage.getItem(sessionKey)) {
        indicator.classList.add('hidden');
        return;
    }

    if (dismissBtn) {
        dismissBtn.addEventListener('click', function() {
            indicator.classList.add('hidden');
            sessionStorage.setItem(sessionKey, 'true');
        });
    }
})();
JS;
    }
}
