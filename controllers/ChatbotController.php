<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\filters\VerbFilter;
use yii\filters\Cors;
use yii\helpers\Json;
use app\helpers\ChatBotHelper;
use app\helpers\T;

/**
 * ChatBotController handles public chat API endpoints
 *
 * Endpoints:
 *   POST /chatbot/send   - Send message and get full response
 *   GET  /chatbot/stream - Send message and stream response (SSE)
 *   GET  /chatbot/config - Get chatbot configuration for current page
 */
class ChatbotController extends Controller
{
    /**
     * Disable CSRF for API endpoints
     */
    public $enableCsrfValidation = false;

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'corsFilter' => [
                'class' => Cors::class,
                'cors' => [
                    'Origin' => ['*'],
                    'Access-Control-Request-Method' => ['GET', 'POST', 'OPTIONS'],
                    'Access-Control-Request-Headers' => ['*'],
                    'Access-Control-Allow-Credentials' => true,
                    'Access-Control-Max-Age' => 3600,
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'send' => ['post', 'options'],
                    'stream' => ['get'],
                    'config' => ['get'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Check if chatbot feature is enabled
        if (!ChatBotHelper::isEnabled()) {
            if ($action->id === 'config') {
                Yii::$app->response->format = Response::FORMAT_JSON;
                Yii::$app->response->data = ['enabled' => false];
                return false;
            }
            throw new BadRequestHttpException(T::t('ChatBot feature is not available.'));
        }

        return true;
    }

    /**
     * Send a message and get full response (non-streaming)
     *
     * POST /chatbot/send
     *
     * Request body (JSON):
     *   - chatbot_id: int (required)
     *   - message: string (required)
     *   - history: array (optional) - Previous messages [{'role': 'user|assistant', 'content': '...'}]
     *   - session_id: string (optional) - For rate limiting
     *
     * Response:
     *   - content: string - Bot response
     *   - error: string - Error message (if failed)
     *
     * @return array
     */
    public function actionSend()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Parse request body
        $request = Yii::$app->request;
        $rawBody = $request->rawBody;
        $data = [];

        if (!empty($rawBody)) {
            try {
                $data = Json::decode($rawBody);
            } catch (\Exception $e) {
                // Fall back to POST params
            }
        }

        // Get parameters from either JSON body or POST
        $chatbotId = $data['chatbot_id'] ?? $request->post('chatbot_id');
        $message = $data['message'] ?? $request->post('message');
        $history = $data['history'] ?? $request->post('history', []);
        $sessionId = $data['session_id'] ?? $request->post('session_id', session_id());

        // Validate
        if (empty($chatbotId)) {
            return ['error' => T::t('Chatbot ID is required.')];
        }

        if (empty($message)) {
            return ['error' => T::t('Message is required.')];
        }

        $message = trim($message);
        if (mb_strlen($message) > 10000) {
            return ['error' => T::t('Message is too long.')];
        }

        // Ensure history is an array
        if (is_string($history)) {
            try {
                $history = Json::decode($history);
            } catch (\Exception $e) {
                $history = [];
            }
        }

        if (!is_array($history)) {
            $history = [];
        }

        // Track session
        ChatBotHelper::trackSession($chatbotId, $sessionId);

        // Check rate limit
        $rateCheck = ChatBotHelper::checkRateLimit($chatbotId, $sessionId);
        if (!$rateCheck['allowed']) {
            $response = [
                'error' => $rateCheck['reason'],
            ];
            if (isset($rateCheck['reset'])) {
                $response['reset'] = $rateCheck['reset'];
            }
            if (isset($rateCheck['retry_after'])) {
                $response['retry_after'] = $rateCheck['retry_after'];
            }
            return $response;
        }

        // Send message
        $response = ChatBotHelper::sendMessage($chatbotId, $message, $history);

        // Add remaining limits to response
        if (!isset($response['error'])) {
            $response['remaining'] = [
                'hour' => $rateCheck['remaining_hour'] ?? null,
                'day' => $rateCheck['remaining_day'] ?? null,
            ];
        }

        return $response;
    }

    /**
     * Stream a response using Server-Sent Events
     *
     * GET /chatbot/stream
     *
     * Query parameters:
     *   - chatbot_id: int (required)
     *   - message: string (required)
     *   - history: string (optional) - JSON encoded array of previous messages
     *   - session_id: string (optional) - For rate limiting
     *
     * Response: Server-Sent Events stream
     *   - data: {"content": "..."} - Streamed content chunks
     *   - data: {"error": "..."} - Error message
     *   - data: [DONE] - Stream complete
     *
     * @return void
     */
    public function actionStream()
    {
        $request = Yii::$app->request;

        $chatbotId = $request->get('chatbot_id');
        $message = $request->get('message');
        $historyJson = $request->get('history', '[]');
        $sessionId = $request->get('session_id', session_id());

        // Validate
        if (empty($chatbotId) || empty($message)) {
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            echo "data: " . json_encode(['error' => T::t('Chatbot ID and message are required.')]) . "\n\n";
            echo "data: [DONE]\n\n";
            flush();
            return;
        }

        $message = trim($message);
        if (mb_strlen($message) > 10000) {
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            echo "data: " . json_encode(['error' => T::t('Message is too long.')]) . "\n\n";
            echo "data: [DONE]\n\n";
            flush();
            return;
        }

        // Parse history
        $history = [];
        if (!empty($historyJson)) {
            try {
                $history = Json::decode($historyJson);
                if (!is_array($history)) {
                    $history = [];
                }
            } catch (\Exception $e) {
                $history = [];
            }
        }

        // Track session
        ChatBotHelper::trackSession($chatbotId, $sessionId);

        // Check rate limit
        $rateCheck = ChatBotHelper::checkRateLimit($chatbotId, $sessionId);
        if (!$rateCheck['allowed']) {
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            echo "data: " . json_encode(['error' => $rateCheck['reason']]) . "\n\n";
            echo "data: [DONE]\n\n";
            flush();
            return;
        }

        // Stream response (this method handles its own output)
        ChatBotHelper::streamResponse($chatbotId, $message, $history);

        // Prevent Yii from sending any additional output
        Yii::$app->end();
    }

    /**
     * Get chatbot configuration for current page
     *
     * GET /chatbot/config
     *
     * Query parameters:
     *   - url: string (optional) - Page URL to check, defaults to referer
     *
     * Response:
     *   - enabled: bool
     *   - id: int - Chatbot ID
     *   - title: string
     *   - welcome_message: string
     *   - display_type: string
     *   - position: object
     *   - appearance: object
     *   - streaming: bool
     *
     * @return array
     */
    public function actionConfig()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!ChatBotHelper::isEnabled()) {
            return ['enabled' => false];
        }

        // Get chatbot for current page
        $chatbot = ChatBotHelper::getForCurrentPage();

        if (!$chatbot) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'id' => $chatbot->id,
            'title' => $chatbot->title,
            'welcome_message' => $chatbot->welcome_message,
            'display_type' => $chatbot->display_type,
            'position' => $chatbot->getPositionArray(),
            'appearance' => $chatbot->getAppearanceArray(),
            'streaming' => ChatBotHelper::getConfig('streaming.enabled', true),
            'endpoints' => [
                'send' => Yii::$app->urlManager->createAbsoluteUrl(['/chatbot/send']),
                'stream' => Yii::$app->urlManager->createAbsoluteUrl(['/chatbot/stream']),
            ],
        ];
    }
}
