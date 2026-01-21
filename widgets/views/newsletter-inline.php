<?php
/**
 * Newsletter inline widget view - Full form with title and description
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

$title = $config['title'] ?? 'Stay Updated';
$description = $config['description'] ?? 'Get the latest news delivered to your inbox';
$placeholder = $config['placeholder'] ?? 'Enter your email address';
$buttonText = $config['buttonText'] ?? 'Subscribe Now';
$showPrivacyNote = $config['showPrivacyNote'] ?? true;
?>

<div id="<?php echo Html::encode($widgetId) ?>" class="<?php echo Html::encode($classes) ?>" data-subscribe-url="<?php echo Url::to(['site/subscribe']) ?>">
    <div class="newsletter-widget-content">
        <?php if ($showTitle): ?>
            <h3 class="newsletter-widget-heading">
                <?php echo Html::encode(T::t($title)) ?>
            </h3>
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
                    class="newsletter-widget-input form-control form-control-lg"
                    placeholder="<?php echo Html::encode(T::t($placeholder)) ?>"
                    required
                    aria-label="<?php echo Html::encode(T::t($placeholder)) ?>"
                />
            </div>

            <div class="newsletter-widget-form-group">
                <button
                    type="submit"
                    class="newsletter-widget-button btn btn-primary btn-lg w-100"
                >
                    <?php echo Html::encode(T::t($buttonText)) ?>
                </button>
            </div>

            <div class="newsletter-widget-message" data-newsletter-message style="display: none;"></div>

            <?php if ($showPrivacyNote): ?>
                <div class="newsletter-widget-privacy text-center">
                    <small class="text-muted">
                        <?php echo T::t('By subscribing, you agree to our') ?>
                        <?php echo Html::a(T::t('Privacy Policy'), ['/site/privacy'], ['class' => 'newsletter-widget-privacy-link']) ?>
                    </small>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

