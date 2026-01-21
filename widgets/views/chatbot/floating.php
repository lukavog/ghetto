<?php

/**
 * Floating chatbot widget view
 *
 * @var \yii\web\View $this
 * @var \app\models\ChatBot $chatbot
 * @var array $config
 * @var string $cssClass
 */

use yii\helpers\Html;
use app\helpers\T;

$position = $config['position']['position'] ?? 'bottom-right';
$widgetConfig = Yii::$app->params['chatbot']['widget']['floating'] ?? [];
$buttonIcon = $widgetConfig['buttonIcon'] ?? 'fas fa-comments';

?>

<?php echo Html::beginTag('div', [
    'class' => 'chatbot-widget chatbot-floating chatbot-position-' . $position . ' ' . $cssClass,
    'id' => 'chatbot-widget-' . $chatbot->id,
    'data-chatbot-id' => $chatbot->id,
]); ?>

    <?php // Toggle button ?>
    <?php echo Html::beginTag('button', [
        'class' => 'chatbot-toggle btn btn-brand-primary',
        'type' => 'button',
        'aria-label' => T::t('Open chat'),
        'title' => Html::encode($chatbot->title),
    ]); ?>
        <?php echo Html::tag('i', '', ['class' => $buttonIcon . ' chatbot-icon-open']); ?>
        <?php echo Html::tag('i', '', ['class' => 'fas fa-times chatbot-icon-close']); ?>
    <?php echo Html::endTag('button'); ?>

    <?php // Chat container (hidden by default) ?>
    <?php echo Html::beginTag('div', ['class' => 'chatbot-container']); ?>

        <?php // Header ?>
        <?php echo Html::beginTag('div', ['class' => 'chatbot-header']); ?>
            <?php echo Html::tag('span', Html::encode($chatbot->title), ['class' => 'chatbot-title']); ?>
            <?php echo Html::button('', [
                'class' => 'chatbot-close btn-close btn-close-white',
                'type' => 'button',
                'aria-label' => T::t('Close chat'),
            ]); ?>
        <?php echo Html::endTag('div'); ?>

        <?php // Messages area ?>
        <?php echo Html::tag('div', '', ['class' => 'chatbot-messages']); ?>

        <?php // Loading indicator ?>
        <?php echo Html::beginTag('div', ['class' => 'chatbot-loading']); ?>
            <?php echo Html::tag('span', '', ['class' => 'spinner-border spinner-border-sm']); ?>
            <?php echo Html::tag('span', T::t('Thinking...'), ['class' => 'ms-2']); ?>
        <?php echo Html::endTag('div'); ?>

        <?php // Input area ?>
        <?php echo Html::beginTag('div', ['class' => 'chatbot-input-area']); ?>
            <?php echo Html::textarea('message', '', [
                'class' => 'chatbot-input form-control',
                'placeholder' => T::t('Type your message...'),
                'rows' => 1,
                'maxlength' => 2000,
            ]); ?>
            <?php echo Html::button(Html::tag('i', '', ['class' => 'fas fa-paper-plane']), [
                'class' => 'chatbot-send btn btn-brand-primary',
                'type' => 'button',
                'title' => T::t('Send message'),
            ]); ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('div'); ?>

<?php echo Html::endTag('div'); ?>
