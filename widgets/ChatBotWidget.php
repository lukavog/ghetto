<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use app\helpers\ChatBotHelper;
use app\models\ChatBot;

/**
 * ChatBotWidget
 *
 * Renders the AI chatbot UI based on configuration.
 * Supports floating widget, embedded panel, and full-page layouts.
 *
 * Usage:
 *   <?php echo ChatBotWidget::widget() ?>                      // Auto-detect from URL
 *   <?php echo ChatBotWidget::widget(['chatbotId' => 1]) ?>    // Specific chatbot
 *   <?php echo ChatBotWidget::widget(['displayType' => 'embedded']) ?>  // Override display
 */
class ChatBotWidget extends Widget
{
    /**
     * @var int|null Specific chatbot ID (null = auto-detect from URL)
     */
    public $chatbotId = null;

    /**
     * @var string|null Override display type ('floating', 'embedded', 'fullpage')
     */
    public $displayType = null;

    /**
     * @var string Additional CSS class for wrapper
     */
    public $cssClass = '';

    /**
     * @var bool Force show even if feature is disabled (for testing)
     */
    public $forceShow = false;

    /**
     * @var ChatBot|null Resolved chatbot instance
     */
    protected $chatbot = null;

    /**
     * @var bool Whether widget is enabled
     */
    protected $enabled = true;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // Check if feature is enabled
        if (!ChatBotHelper::isEnabled() && !$this->forceShow) {
            $this->enabled = false;
            return;
        }

        // Resolve chatbot
        if ($this->chatbotId) {
            $this->chatbot = ChatBotHelper::getById($this->chatbotId);
        } else {
            $this->chatbot = ChatBotHelper::getForCurrentPage();
        }

        // Check if chatbot was found and is accessible
        if (!$this->chatbot) {
            $this->enabled = false;
            return;
        }

        // Override display type if specified
        if ($this->displayType && in_array($this->displayType, [
            ChatBot::DISPLAY_FLOATING,
            ChatBot::DISPLAY_EMBEDDED,
            ChatBot::DISPLAY_FULLPAGE,
        ])) {
            // Don't modify the model, just use this override in render
        }
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        if (!$this->enabled || !$this->chatbot) {
            return '';
        }

        // Register assets
        $this->registerAssets();

        // Determine display type
        $displayType = $this->displayType ?? $this->chatbot->display_type;

        // Render appropriate view
        return $this->render('chatbot/' . $displayType, [
            'chatbot' => $this->chatbot,
            'config' => $this->getClientConfig(),
            'cssClass' => $this->cssClass,
        ]);
    }

    /**
     * Register JavaScript and CSS assets
     */
    protected function registerAssets()
    {
        $view = $this->getView();

        // Register CSS
        $view->registerCssFile('@web/css/chatbot.css', [
            'depends' => [\yii\bootstrap5\BootstrapAsset::class],
        ]);

        // Register JS with configuration
        $config = Json::htmlEncode($this->getClientConfig());
        $view->registerJsFile('@web/js/chatbot.js', [
            'depends' => [\yii\web\JqueryAsset::class],
        ]);

        // Initialize chatbot client
        $view->registerJs("
            if (typeof ChatBotClient !== 'undefined') {
                window.chatbot = new ChatBotClient({$config});
            }
        ", \yii\web\View::POS_READY);
    }

    /**
     * Get configuration for client-side JavaScript
     *
     * @return array
     */
    protected function getClientConfig()
    {
        $displayType = $this->displayType ?? $this->chatbot->display_type;

        return [
            'id' => $this->chatbot->id,
            'title' => $this->chatbot->title,
            'welcomeMessage' => $this->chatbot->welcome_message,
            'displayType' => $displayType,
            'position' => $this->chatbot->getPositionArray(),
            'appearance' => $this->chatbot->getAppearanceArray(),
            'streaming' => ChatBotHelper::getConfig('streaming.enabled', true),
            'sessionId' => ChatBotHelper::generateSessionId(),
            'endpoints' => [
                'send' => Yii::$app->urlManager->createUrl(['/chatbot/send']),
                'stream' => Yii::$app->urlManager->createUrl(['/chatbot/stream']),
            ],
        ];
    }

    /**
     * Check if widget should be displayed
     *
     * @return bool
     */
    public function isEnabled()
    {
        return $this->enabled && $this->chatbot !== null;
    }

    /**
     * Get the resolved chatbot
     *
     * @return ChatBot|null
     */
    public function getChatbot()
    {
        return $this->chatbot;
    }
}
