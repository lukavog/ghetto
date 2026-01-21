<?php
/**
 * Newsletter footer widget view - Compact horizontal layout
 *
 * @var string $widgetId Unique widget ID
 * @var string $classes CSS classes
 * @var array $config Widget configuration
 * @var bool $showTitle Show title flag
 * @var string $size Widget size
 */

use app\helpers\T;
use yii\helpers\Html;
use yii\helpers\Url;

$title = $config['title'] ?? 'Subscribe to Newsletter';
$placeholder = $config['placeholder'] ?? 'Enter your email';
$buttonText = $config['buttonText'] ?? 'Subscribe';
$showPrivacyNote = $config['showPrivacyNote'] ?? true;
?>

<div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?>" data-subscribe-url="<?php echo Url::to(['site/subscribe']) ?>">
    <?php if ($showTitle): ?>
        <div class="newsletter-widget-title">
            <?php echo Html::encode(T::t($title)) ?>
        </div>
    <?php endif; ?>

    <form class="newsletter-widget-form" data-newsletter-form>
        <div class="newsletter-widget-input-group">
            <input
                type="email"
                name="email"
                class="newsletter-widget-input form-control"
                placeholder="<?php echo Html::encode(T::t($placeholder)) ?>"
                required
                aria-label="<?php echo Html::encode(T::t($placeholder)) ?>"
            />
            <button
                type="submit"
                class="newsletter-widget-button btn btn-brand-primary"
            >
                <?php echo Html::encode(T::t($buttonText)) ?>
            </button>
        </div>

        <div class="newsletter-widget-message" data-newsletter-message style="display: none;"></div>

        <?php if ($showPrivacyNote): ?>
            <div class="newsletter-widget-privacy">
                <small class="text-muted">
                    <?php echo T::t('By subscribing, you agree to our') ?>
                    <?php echo Html::a(T::t('Privacy Policy'), ['/site/privacy'], ['class' => 'newsletter-widget-privacy-link']) ?>
                </small>
            </div>
        <?php endif; ?>
    </form>
</div>

