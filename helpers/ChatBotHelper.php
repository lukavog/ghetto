<?php

namespace app\helpers;

use Yii;
use app\models\ChatBot;
use app\models\ChatBotAnalytics;
use app\models\Content;
use app\models\ContentEvent;

/**
 * ChatBotHelper
 *
 * Helper class for AI chatbot functionality with provider abstraction,
 * streaming support, rate limiting, and content awareness.
 *
 * Usage:
 *   ChatBotHelper::isEnabled();
 *   ChatBotHelper::getConfig('streaming.enabled', true);
 *   ChatBotHelper::getForCurrentPage();
 *   ChatBotHelper::sendMessage($chatbotId, $message, $conversationHistory);
 *   ChatBotHelper::streamResponse($chatbotId, $message, $conversationHistory);
 *   ChatBotHelper::checkRateLimit($chatbotId, $sessionId);
 */
class ChatBotHelper
{
    /**
     * Cache key prefix for rate limiting
     */
    const CACHE_RATE_KEY = 'chatbot_rate_';

    /**
     * Cache key prefix for session tracking
     */
    const CACHE_SESSION_KEY = 'chatbot_session_';

    /**
     * Check if chatbot feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['chatbot'] ?? false;
        $chatbotEnabled = Yii::$app->params['chatbot']['enabled'] ?? false;
        return $featuresEnabled && $chatbotEnabled;
    }

    /**
     * Get chatbot configuration with dot notation support
     *
     * @param string|null $key Dot-notation key (e.g., 'streaming.enabled')
     * @param mixed $default Default value if not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['chatbot'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'chatbot_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private static function camelToSnake($input)
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    /**
     * Get chatbot for current page based on URL patterns
     *
     * @return ChatBot|null
     */
    public static function getForCurrentPage()
    {
        if (!self::isEnabled()) {
            return null;
        }

        $currentUrl = '/' . ltrim(Yii::$app->request->pathInfo, '/');

        // Find chatbot that matches current URL
        $chatbots = ChatBot::activeOrdered()->all();

        // First pass: find specific URL pattern match
        foreach ($chatbots as $chatbot) {
            if ($chatbot->matchesUrl($currentUrl) && $chatbot->canAccess()) {
                return $chatbot;
            }
        }

        // Second pass: find default chatbot (no URL patterns = fallback)
        foreach ($chatbots as $chatbot) {
            $patterns = $chatbot->getUrlPatternsArray();
            if (empty($patterns) && $chatbot->canAccess()) {
                return $chatbot;
            }
        }

        return null;
    }

    /**
     * Get chatbot by ID with access check
     *
     * @param int $chatbotId
     * @return ChatBot|null
     */
    public static function getById($chatbotId)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $chatbot = ChatBot::findOne([
            'id' => $chatbotId,
            'status' => ChatBot::STATUS_ACTIVE,
            'deleted_at' => null,
        ]);

        if ($chatbot && $chatbot->canAccess()) {
            return $chatbot;
        }

        return null;
    }

    /**
     * Send message and get response (non-streaming)
     *
     * @param int $chatbotId
     * @param string $userMessage
     * @param array $conversationHistory Previous messages [['role' => 'user/assistant', 'content' => '...'], ...]
     * @return array Response with 'content', 'tokens_input', 'tokens_output', or 'error'
     */
    public static function sendMessage($chatbotId, $userMessage, $conversationHistory = [])
    {
        $chatbot = self::getById($chatbotId);
        if (!$chatbot) {
            return ['error' => T::t('Chatbot not found or access denied.')];
        }

        // Build messages array
        $messages = self::buildMessages($chatbot, $userMessage, $conversationHistory);

        // Call appropriate provider
        $startTime = microtime(true);

        if ($chatbot->provider === ChatBot::PROVIDER_OPENAI) {
            $response = self::callOpenAI($chatbot, $messages);
        } else {
            $response = self::callAnthropic($chatbot, $messages);
        }

        $responseTimeMs = (int)((microtime(true) - $startTime) * 1000);

        // Log analytics
        if (self::getConfig('analytics.enabled', true) && !isset($response['error'])) {
            $cost = self::calculateCost(
                $chatbot->provider,
                $chatbot->getEffectiveModel(),
                $response['tokens_input'] ?? 0,
                $response['tokens_output'] ?? 0
            );

            ChatBotAnalytics::logMessage(
                $chatbotId,
                $response['tokens_input'] ?? 0,
                $response['tokens_output'] ?? 0,
                $cost,
                $responseTimeMs
            );
        } elseif (isset($response['error'])) {
            ChatBotAnalytics::logError($chatbotId);
        }

        return $response;
    }

    /**
     * Stream response using Server-Sent Events
     *
     * @param int $chatbotId
     * @param string $userMessage
     * @param array $conversationHistory
     * @return void (outputs directly to response)
     */
    public static function streamResponse($chatbotId, $userMessage, $conversationHistory = [])
    {
        $chatbot = self::getById($chatbotId);
        if (!$chatbot) {
            self::sendSSEMessage(['error' => T::t('Chatbot not found or access denied.')]);
            self::sendSSEDone();
            return;
        }

        $messages = self::buildMessages($chatbot, $userMessage, $conversationHistory);

        // Set SSE headers
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        // Disable output buffering
        if (ob_get_level()) {
            ob_end_flush();
        }

        $startTime = microtime(true);

        if ($chatbot->provider === ChatBot::PROVIDER_OPENAI) {
            $result = self::streamOpenAI($chatbot, $messages);
        } else {
            $result = self::streamAnthropic($chatbot, $messages);
        }

        $responseTimeMs = (int)((microtime(true) - $startTime) * 1000);

        // Log analytics
        if (self::getConfig('analytics.enabled', true) && !empty($result['success'])) {
            $cost = self::calculateCost(
                $chatbot->provider,
                $chatbot->getEffectiveModel(),
                $result['tokens_input'] ?? 0,
                $result['tokens_output'] ?? 0
            );

            ChatBotAnalytics::logMessage(
                $chatbotId,
                $result['tokens_input'] ?? 0,
                $result['tokens_output'] ?? 0,
                $cost,
                $responseTimeMs
            );
        } elseif (empty($result['success'])) {
            ChatBotAnalytics::logError($chatbotId);
        }

        self::sendSSEDone();
    }

    /**
     * Build message array with system prompt and content awareness
     *
     * @param ChatBot $chatbot
     * @param string $userMessage
     * @param array $conversationHistory
     * @return array
     */
    protected static function buildMessages($chatbot, $userMessage, $conversationHistory)
    {
        $messages = [];

        // Build system prompt with content awareness
        $systemPrompt = $chatbot->system_prompt;

        if (self::getConfig('contentAwareness.enabled', true)) {
            $contentContext = self::buildContentContext($chatbot);
            if (!empty($contentContext)) {
                $systemPrompt .= "\n\n--- SITE CONTENT FOR REFERENCE ---\n" . $contentContext;
            }
        }

        $messages[] = ['role' => 'system', 'content' => $systemPrompt];

        // Add conversation history (limit by max tokens)
        $maxHistoryTokens = $chatbot->max_tokens_conversation - $chatbot->max_tokens_response - 1000; // Leave buffer
        $historyTokenEstimate = 0;

        foreach ($conversationHistory as $msg) {
            $msgTokens = self::estimateTokens($msg['content'] ?? '');
            if ($historyTokenEstimate + $msgTokens > $maxHistoryTokens) {
                break; // Stop adding history if we'd exceed limit
            }
            $messages[] = [
                'role' => $msg['role'],
                'content' => $msg['content'],
            ];
            $historyTokenEstimate += $msgTokens;
        }

        // Add current user message
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        return $messages;
    }

    /**
     * Build content context from site content
     *
     * @param ChatBot $chatbot
     * @return string
     */
    protected static function buildContentContext($chatbot)
    {
        $awareness = $chatbot->getContentAwarenessArray();
        if (empty($awareness)) {
            return '';
        }

        $context = [];
        $maxItems = self::getConfig('contentAwareness.maxContextItems', 5);

        // Include blog/article/news content
        $includeContent = !empty($awareness['blog']) || !empty($awareness['article']) || !empty($awareness['news']) || !empty($awareness['page']);

        if ($includeContent && class_exists('\\app\\models\\Content')) {
            try {
                $query = Content::find()
                    ->where(['status' => 'published'])
                    ->andWhere(['deleted_at' => null])
                    ->orderBy(['published_at' => SORT_DESC])
                    ->limit($maxItems);

                $contents = $query->all();

                foreach ($contents as $item) {
                    $context[] = "- {$item->title}: " . mb_substr($item->excerpt ?? '', 0, 200);
                }
            } catch (\Exception $e) {
                Yii::error('ChatBot content context error: ' . $e->getMessage(), __METHOD__);
            }
        }

        // Include events
        if (!empty($awareness['events']) && class_exists('\\app\\models\\ContentEvent')) {
            try {
                $events = ContentEvent::find()
                    ->joinWith('content')
                    ->where(['>=', 'start_datetime', date('Y-m-d H:i:s')])
                    ->andWhere(['content.status' => 'published'])
                    ->orderBy(['start_datetime' => SORT_ASC])
                    ->limit($maxItems)
                    ->all();

                foreach ($events as $event) {
                    if ($event->content) {
                        $date = date('M j, Y', strtotime($event->start_datetime));
                        $context[] = "- Event: {$event->content->title} on {$date}" .
                            ($event->location_name ? " at {$event->location_name}" : '');
                    }
                }
            } catch (\Exception $e) {
                Yii::error('ChatBot events context error: ' . $e->getMessage(), __METHOD__);
            }
        }

        return implode("\n", $context);
    }

    /**
     * Call OpenAI API (non-streaming)
     *
     * @param ChatBot $chatbot
     * @param array $messages
     * @return array
     */
    protected static function callOpenAI($chatbot, $messages)
    {
        $apiKey = Yii::$app->params['openai']['apiKey'] ?? null;
        if (empty($apiKey)) {
            return ['error' => T::t('OpenAI API key not configured.')];
        }

        // Check if OpenAI client is available
        if (!class_exists('\\OpenAI\\Client')) {
            return ['error' => T::t('OpenAI client not installed.')];
        }

        try {
            $client = \OpenAI::client($apiKey);
            $model = $chatbot->getEffectiveModel();

            $response = $client->chat()->create([
                'model' => $model,
                'messages' => $messages,
                'temperature' => (float)$chatbot->temperature,
                'max_tokens' => $chatbot->max_tokens_response,
            ]);

            return [
                'content' => $response->choices[0]->message->content ?? '',
                'tokens_input' => $response->usage->promptTokens ?? 0,
                'tokens_output' => $response->usage->completionTokens ?? 0,
            ];
        } catch (\Exception $e) {
            Yii::error('ChatBot OpenAI error: ' . $e->getMessage(), __METHOD__);
            return ['error' => T::t('Failed to get response from AI.')];
        }
    }

    /**
     * Stream OpenAI response
     *
     * @param ChatBot $chatbot
     * @param array $messages
     * @return array Result with success flag and token counts
     */
    protected static function streamOpenAI($chatbot, $messages)
    {
        $apiKey = Yii::$app->params['openai']['apiKey'] ?? null;
        if (empty($apiKey)) {
            self::sendSSEMessage(['error' => T::t('OpenAI API key not configured.')]);
            return ['success' => false];
        }

        if (!class_exists('\\OpenAI\\Client')) {
            self::sendSSEMessage(['error' => T::t('OpenAI client not installed.')]);
            return ['success' => false];
        }

        try {
            $client = \OpenAI::client($apiKey);
            $model = $chatbot->getEffectiveModel();

            $stream = $client->chat()->createStreamed([
                'model' => $model,
                'messages' => $messages,
                'temperature' => (float)$chatbot->temperature,
                'max_tokens' => $chatbot->max_tokens_response,
            ]);

            $fullContent = '';

            foreach ($stream as $response) {
                $delta = $response->choices[0]->delta->content ?? '';
                if (!empty($delta)) {
                    $fullContent .= $delta;
                    self::sendSSEMessage(['content' => $delta]);
                }
            }

            // Estimate tokens (OpenAI streaming doesn't return usage)
            return [
                'success' => true,
                'tokens_input' => self::estimateTokens(implode(' ', array_column($messages, 'content'))),
                'tokens_output' => self::estimateTokens($fullContent),
            ];
        } catch (\Exception $e) {
            Yii::error('ChatBot OpenAI streaming error: ' . $e->getMessage(), __METHOD__);
            self::sendSSEMessage(['error' => T::t('Failed to get response from AI.')]);
            return ['success' => false];
        }
    }

    /**
     * Call Anthropic API (non-streaming)
     *
     * @param ChatBot $chatbot
     * @param array $messages
     * @return array
     */
    protected static function callAnthropic($chatbot, $messages)
    {
        $apiKey = Yii::$app->params['anthropic']['apiKey'] ?? null;
        if (empty($apiKey)) {
            return ['error' => T::t('Anthropic API key not configured.')];
        }

        if (!class_exists('\\Symfony\\Component\\HttpClient\\HttpClient')) {
            return ['error' => T::t('HTTP client not installed.')];
        }

        try {
            // Extract system message
            $systemPrompt = '';
            $chatMessages = [];
            foreach ($messages as $msg) {
                if ($msg['role'] === 'system') {
                    $systemPrompt = $msg['content'];
                } else {
                    $chatMessages[] = $msg;
                }
            }

            $client = \Symfony\Component\HttpClient\HttpClient::create([
                'headers' => [
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ],
            ]);

            $model = $chatbot->getEffectiveModel();

            $response = $client->request('POST', 'https://api.anthropic.com/v1/messages', [
                'json' => [
                    'model' => $model,
                    'max_tokens' => $chatbot->max_tokens_response,
                    'system' => $systemPrompt,
                    'messages' => $chatMessages,
                ],
            ]);

            $result = json_decode($response->getContent(), true);

            return [
                'content' => $result['content'][0]['text'] ?? '',
                'tokens_input' => $result['usage']['input_tokens'] ?? 0,
                'tokens_output' => $result['usage']['output_tokens'] ?? 0,
            ];
        } catch (\Exception $e) {
            Yii::error('ChatBot Anthropic error: ' . $e->getMessage(), __METHOD__);
            return ['error' => T::t('Failed to get response from AI.')];
        }
    }

    /**
     * Stream Anthropic response
     *
     * @param ChatBot $chatbot
     * @param array $messages
     * @return array Result with success flag and token counts
     */
    protected static function streamAnthropic($chatbot, $messages)
    {
        $apiKey = Yii::$app->params['anthropic']['apiKey'] ?? null;
        if (empty($apiKey)) {
            self::sendSSEMessage(['error' => T::t('Anthropic API key not configured.')]);
            return ['success' => false];
        }

        try {
            // Extract system message
            $systemPrompt = '';
            $chatMessages = [];
            foreach ($messages as $msg) {
                if ($msg['role'] === 'system') {
                    $systemPrompt = $msg['content'];
                } else {
                    $chatMessages[] = $msg;
                }
            }

            $model = $chatbot->getEffectiveModel();

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => 'https://api.anthropic.com/v1/messages',
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'x-api-key: ' . $apiKey,
                    'anthropic-version: 2023-06-01',
                    'content-type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'model' => $model,
                    'max_tokens' => $chatbot->max_tokens_response,
                    'system' => $systemPrompt,
                    'messages' => $chatMessages,
                    'stream' => true,
                ]),
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_WRITEFUNCTION => function ($ch, $data) {
                    $lines = explode("\n", $data);
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (strpos($line, 'data: ') === 0) {
                            $jsonStr = substr($line, 6);
                            if ($jsonStr === '[DONE]') {
                                continue;
                            }
                            $json = json_decode($jsonStr, true);
                            if (isset($json['delta']['text'])) {
                                self::sendSSEMessage(['content' => $json['delta']['text']]);
                            }
                            if (isset($json['type']) && $json['type'] === 'content_block_delta' && isset($json['delta']['text'])) {
                                self::sendSSEMessage(['content' => $json['delta']['text']]);
                            }
                        }
                    }
                    return strlen($data);
                },
            ]);

            $success = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);

            if (!$success || $error) {
                Yii::error('ChatBot Anthropic streaming curl error: ' . $error, __METHOD__);
                return ['success' => false];
            }

            // Estimate tokens
            return [
                'success' => true,
                'tokens_input' => self::estimateTokens(implode(' ', array_column($messages, 'content'))),
                'tokens_output' => 100, // Rough estimate for streaming
            ];
        } catch (\Exception $e) {
            Yii::error('ChatBot Anthropic streaming error: ' . $e->getMessage(), __METHOD__);
            self::sendSSEMessage(['error' => T::t('Failed to get response from AI.')]);
            return ['success' => false];
        }
    }

    /**
     * Send SSE message
     *
     * @param array $data
     */
    protected static function sendSSEMessage($data)
    {
        echo "data: " . json_encode($data) . "\n\n";
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }

    /**
     * Send SSE done signal
     */
    protected static function sendSSEDone()
    {
        echo "data: [DONE]\n\n";
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }

    /**
     * Check rate limit for session/user
     *
     * @param int $chatbotId
     * @param string $sessionId
     * @return array ['allowed' => bool, 'reason' => string, 'reset' => int]
     */
    public static function checkRateLimit($chatbotId, $sessionId)
    {
        $chatbot = ChatBot::findOne($chatbotId);
        if (!$chatbot) {
            return ['allowed' => false, 'reason' => T::t('Chatbot not found.')];
        }

        $cache = Yii::$app->cache;
        if (!$cache) {
            return ['allowed' => true]; // No cache = no rate limiting
        }

        $cacheKey = self::CACHE_RATE_KEY . $chatbotId . '_' . md5($sessionId);
        $data = $cache->get($cacheKey);

        if ($data === false) {
            $data = [
                'hour' => 0,
                'day' => 0,
                'hour_reset' => time() + 3600,
                'day_reset' => time() + 86400,
                'last_message' => 0,
            ];
        }

        // Reset counters if needed
        if (time() > $data['hour_reset']) {
            $data['hour'] = 0;
            $data['hour_reset'] = time() + 3600;
        }
        if (time() > $data['day_reset']) {
            $data['day'] = 0;
            $data['day_reset'] = time() + 86400;
        }

        // Check cooldown
        $cooldown = self::getConfig('rateLimits.cooldownSeconds', 3);
        if (time() - $data['last_message'] < $cooldown) {
            return [
                'allowed' => false,
                'reason' => T::t('Please wait a moment before sending another message.'),
                'retry_after' => $cooldown - (time() - $data['last_message']),
            ];
        }

        // Check hourly limit
        if ($data['hour'] >= $chatbot->rate_limit_hour) {
            return [
                'allowed' => false,
                'reason' => T::t('Hourly message limit reached.'),
                'reset' => $data['hour_reset'],
            ];
        }

        // Check daily limit
        if ($data['day'] >= $chatbot->rate_limit_day) {
            return [
                'allowed' => false,
                'reason' => T::t('Daily message limit reached.'),
                'reset' => $data['day_reset'],
            ];
        }

        // Increment counters
        $data['hour']++;
        $data['day']++;
        $data['last_message'] = time();
        $cache->set($cacheKey, $data, 86400);

        return [
            'allowed' => true,
            'remaining_hour' => $chatbot->rate_limit_hour - $data['hour'],
            'remaining_day' => $chatbot->rate_limit_day - $data['day'],
        ];
    }

    /**
     * Track new session
     *
     * @param int $chatbotId
     * @param string $sessionId
     * @return bool
     */
    public static function trackSession($chatbotId, $sessionId)
    {
        $cache = Yii::$app->cache;
        if (!$cache) {
            return false;
        }

        $cacheKey = self::CACHE_SESSION_KEY . $chatbotId . '_' . md5($sessionId);

        // Only count new sessions
        if ($cache->get($cacheKey) === false) {
            $cache->set($cacheKey, true, 3600); // Session valid for 1 hour
            ChatBotAnalytics::incrementSession($chatbotId);
            return true;
        }

        return false;
    }

    /**
     * Calculate estimated cost
     *
     * @param string $provider
     * @param string $model
     * @param int $inputTokens
     * @param int $outputTokens
     * @return float
     */
    protected static function calculateCost($provider, $model, $inputTokens, $outputTokens)
    {
        if (!self::getConfig('analytics.trackCosts', true)) {
            return 0;
        }

        $costs = self::getConfig('costs.' . $provider, []);

        if (!isset($costs[$model])) {
            return 0;
        }

        $inputCost = ($inputTokens / 1000000) * ($costs[$model]['input'] ?? 0);
        $outputCost = ($outputTokens / 1000000) * ($costs[$model]['output'] ?? 0);

        return round($inputCost + $outputCost, 6);
    }

    /**
     * Estimate token count (rough approximation)
     *
     * @param string $text
     * @return int
     */
    protected static function estimateTokens($text)
    {
        // Rough estimate: ~4 characters per token for English
        return (int)ceil(mb_strlen($text) / 4);
    }

    /**
     * Get analytics summary
     *
     * @param int|null $chatbotId Null for all chatbots
     * @param int $days
     * @return array
     */
    public static function getAnalyticsSummary($chatbotId = null, $days = 30)
    {
        return ChatBotAnalytics::getSummary($chatbotId, $days);
    }

    /**
     * Check if user can manage chatbots
     *
     * @return bool
     */
    public static function canManage()
    {
        return !Yii::$app->user->isGuest && Yii::$app->user->can('manageChatBots');
    }

    /**
     * Check if user can view analytics
     *
     * @return bool
     */
    public static function canViewAnalytics()
    {
        return !Yii::$app->user->isGuest && Yii::$app->user->can('viewChatBotAnalytics');
    }

    /**
     * Get all active chatbots
     *
     * @return ChatBot[]
     */
    public static function getAll()
    {
        if (!self::isEnabled()) {
            return [];
        }

        return ChatBot::activeOrdered()->all();
    }

    /**
     * Generate session ID for tracking
     *
     * @return string
     */
    public static function generateSessionId()
    {
        return 'cb_' . bin2hex(random_bytes(8)) . '_' . time();
    }
}
