<?php
/**
 * Newsletter floating widget view - Popup with close button and delayed appearance
 *
 * @var string $widgetId Unique widget ID
 * @var string $classes CSS classes
 * @var array $config Widget configuration
 * @var bool $showTitle Show title flag
 * @var string $size Widget size
 * @var string $position Position
 */

use app\helpers\T;
use yii\helpers\Html;
use yii\helpers\Url;

$title = $config['title'] ?? 'Subscribe to Newsletter';
$description = $config['description'] ?? 'Get updates directly to your inbox';
$placeholder = $config['placeholder'] ?? 'Enter your email';
$buttonText = $config['buttonText'] ?? 'Subscribe';
$delay = $config['delay'] ?? 3000;
?>

<div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?>" data-newsletter-floating style="display: none;" data-delay="<?php echo (int)$delay ?>" data-subscribe-url="<?php echo Url::to(['site/subscribe']) ?>">
    <div class="newsletter-widget-popup">
        <button class="newsletter-widget-close" data-newsletter-close aria-label="<?php echo T::t('Close') ?>">
            <span aria-hidden="true">&times;</span>
        </button>

        <div class="newsletter-widget-content">
            <?php if ($showTitle): ?>
                <h4 class="newsletter-widget-heading">
                    <?php echo Html::encode(T::t($title)) ?>
                </h4>
            <?php endif; ?>

            <?php if (!empty($description)): ?>
                <p class="newsletter-widget-description">
                    <?php echo Html::encode(T::t($description)) ?>
                </p>
            <?php endif; ?>

            <form class="newsletter-widget-form" data-newsletter-form>
                <div class="newsletter-widget-form-group">
                    <input
                        type="email"
                        name="email"
                        class="newsletter-widget-input form-control"
                        placeholder="<?php echo Html::encode(T::t($placeholder)) ?>"
                        required
                        aria-label="<?php echo Html::encode(T::t($placeholder)) ?>"
                    />
                </div>

                <div class="newsletter-widget-form-group">
                    <button
                        type="submit"
                        class="newsletter-widget-button btn btn-primary w-100"
                    >
                        <?php echo Html::encode(T::t($buttonText)) ?>
                    </button>
                </div>

                <div class="newsletter-widget-message" data-newsletter-message style="display: none;"></div>
            </form>
        </div>
    </div>
</div>

