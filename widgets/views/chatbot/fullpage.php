<?php

/**
 * Full-page chatbot widget view
 *
 * @var \yii\web\View $this
 * @var \app\models\ChatBot $chatbot
 * @var array $config
 * @var string $cssClass
 */

use yii\helpers\Html;
use app\helpers\T;

$widgetConfig = Yii::$app->params['chatbot']['widget']['fullpage'] ?? [];
$showHeader = $widgetConfig['showHeader'] ?? true;

?>

<?php echo Html::beginTag('div', [
    'class' => 'chatbot-widget chatbot-fullpage ' . $cssClass,
    'id' => 'chatbot-widget-' . $chatbot->id,
    'data-chatbot-id' => $chatbot->id,
]); ?>

    <?php echo Html::beginTag('div', ['class' => 'chatbot-container open']); ?>

        <?php if ($showHeader): ?>
            <?php // Header ?>
            <?php echo Html::beginTag('div', ['class' => 'chatbot-header']); ?>
                <?php echo Html::tag('i', '', ['class' => 'fas fa-robot me-2']); ?>
                <?php echo Html::tag('span', Html::encode($chatbot->title), ['class' => 'chatbot-title']); ?>
                <?php echo Html::beginTag('div', ['class' => 'chatbot-header-actions ms-auto']); ?>
                    <?php echo Html::button(Html::tag('i', '', ['class' => 'fas fa-redo-alt']), [
                        'class' => 'chatbot-reset btn btn-sm btn-outline-light',
                        'type' => 'button',
                        'title' => T::t('Start new conversation'),
                    ]); ?>
                <?php echo Html::endTag('div'); ?>
            <?php echo Html::endTag('div'); ?>
        <?php endif; ?>

        <?php // Messages area ?>
        <?php echo Html::tag('div', '', ['class' => 'chatbot-messages']); ?>

        <?php // Loading indicator ?>
        <?php echo Html::beginTag('div', ['class' => 'chatbot-loading']); ?>
            <?php echo Html::tag('span', '', ['class' => 'spinner-border spinner-border-sm']); ?>
            <?php echo Html::tag('span', T::t('Thinking...'), ['class' => 'ms-2']); ?>
        <?php echo Html::endTag('div'); ?>

        <?php // Input area ?>
        <?php echo Html::beginTag('div', ['class' => 'chatbot-input-area']); ?>
            <?php echo Html::beginTag('div', ['class' => 'chatbot-input-wrapper']); ?>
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
            <?php echo Html::tag('small', T::t('Press Enter to send, Shift+Enter for new line'), [
                'class' => 'text-muted mt-1 d-block text-center',
            ]); ?>
        <?php echo Html::endTag('div'); ?>

    <?php echo Html::endTag('div'); ?>

<?php echo Html::endTag('div'); ?>
