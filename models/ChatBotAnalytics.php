<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * ChatBotAnalytics model for daily usage statistics
 *
 * @property int $id
 * @property int $chatbot_id
 * @property string $date
 * @property int $session_count
 * @property int $message_count
 * @property int $user_message_count
 * @property int $bot_message_count
 * @property int $token_input_count
 * @property int $token_output_count
 * @property float $estimated_cost
 * @property int|null $avg_response_time_ms
 * @property int $error_count
 *
 * @property ChatBot $chatbot
 */
class ChatBotAnalytics extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%chatbot_analytics}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['chatbot_id', 'date'], 'required'],
            [['chatbot_id', 'session_count', 'message_count', 'user_message_count', 'bot_message_count', 'token_input_count', 'token_output_count', 'avg_response_time_ms', 'error_count'], 'integer'],
            [['date'], 'safe'],
            [['estimated_cost'], 'number'],
            [['session_count', 'message_count', 'user_message_count', 'bot_message_count', 'token_input_count', 'token_output_count', 'error_count'], 'default', 'value' => 0],
            [['estimated_cost'], 'default', 'value' => 0],
            [['chatbot_id'], 'exist', 'skipOnError' => true, 'targetClass' => ChatBot::class, 'targetAttribute' => ['chatbot_id' => 'id']],
            [['chatbot_id', 'date'], 'unique', 'targetAttribute' => ['chatbot_id', 'date'], 'message' => 'Analytics record already exists for this date.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'chatbot_id' => 'Chatbot',
            'date' => 'Date',
            'session_count' => 'Sessions',
            'message_count' => 'Total Messages',
            'user_message_count' => 'User Messages',
            'bot_message_count' => 'Bot Messages',
            'token_input_count' => 'Input Tokens',
            'token_output_count' => 'Output Tokens',
            'estimated_cost' => 'Estimated Cost (USD)',
            'avg_response_time_ms' => 'Avg Response Time (ms)',
            'error_count' => 'Errors',
        ];
    }

    /**
     * Gets query for [[ChatBot]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getChatbot()
    {
        return $this->hasOne(ChatBot::class, ['id' => 'chatbot_id']);
    }

    /**
     * Increment counters for a chatbot (upsert pattern)
     *
     * @param int $chatbotId
     * @param array $counters Associative array of field => increment value
     * @return bool
     */
    public static function incrementCounters($chatbotId, $counters)
    {
        $date = date('Y-m-d');

        $model = static::find()
            ->where(['chatbot_id' => $chatbotId, 'date' => $date])
            ->one();

        if (!$model) {
            $model = new static();
            $model->chatbot_id = $chatbotId;
            $model->date = $date;
            $model->session_count = 0;
            $model->message_count = 0;
            $model->user_message_count = 0;
            $model->bot_message_count = 0;
            $model->token_input_count = 0;
            $model->token_output_count = 0;
            $model->estimated_cost = 0;
            $model->error_count = 0;
        }

        foreach ($counters as $field => $value) {
            if (property_exists($model, $field) || $model->hasAttribute($field)) {
                $model->$field += $value;
            }
        }

        return $model->save(false);
    }

    /**
     * Increment session count
     *
     * @param int $chatbotId
     * @return bool
     */
    public static function incrementSession($chatbotId)
    {
        return static::incrementCounters($chatbotId, ['session_count' => 1]);
    }

    /**
     * Log a message exchange
     *
     * @param int $chatbotId
     * @param int $inputTokens
     * @param int $outputTokens
     * @param float $cost
     * @param int|null $responseTimeMs
     * @return bool
     */
    public static function logMessage($chatbotId, $inputTokens = 0, $outputTokens = 0, $cost = 0, $responseTimeMs = null)
    {
        $date = date('Y-m-d');

        $model = static::find()
            ->where(['chatbot_id' => $chatbotId, 'date' => $date])
            ->one();

        if (!$model) {
            $model = new static();
            $model->chatbot_id = $chatbotId;
            $model->date = $date;
            $model->session_count = 0;
            $model->message_count = 0;
            $model->user_message_count = 0;
            $model->bot_message_count = 0;
            $model->token_input_count = 0;
            $model->token_output_count = 0;
            $model->estimated_cost = 0;
            $model->error_count = 0;
            $model->avg_response_time_ms = null;
        }

        $model->message_count += 2; // User + Bot
        $model->user_message_count += 1;
        $model->bot_message_count += 1;
        $model->token_input_count += $inputTokens;
        $model->token_output_count += $outputTokens;
        $model->estimated_cost += $cost;

        // Update average response time
        if ($responseTimeMs !== null) {
            if ($model->avg_response_time_ms === null) {
                $model->avg_response_time_ms = $responseTimeMs;
            } else {
                // Running average
                $count = $model->bot_message_count;
                $model->avg_response_time_ms = (int)(
                    ($model->avg_response_time_ms * ($count - 1) + $responseTimeMs) / $count
                );
            }
        }

        return $model->save(false);
    }

    /**
     * Log an error
     *
     * @param int $chatbotId
     * @return bool
     */
    public static function logError($chatbotId)
    {
        return static::incrementCounters($chatbotId, ['error_count' => 1]);
    }

    /**
     * Get statistics for date range
     *
     * @param int|null $chatbotId Null for all chatbots
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public static function getStats($chatbotId, $startDate, $endDate)
    {
        $query = static::find()
            ->where(['between', 'date', $startDate, $endDate]);

        if ($chatbotId !== null) {
            $query->andWhere(['chatbot_id' => $chatbotId]);
        }

        return $query->orderBy(['date' => SORT_ASC])->all();
    }

    /**
     * Get summary statistics for a period
     *
     * @param int|null $chatbotId Null for all chatbots
     * @param int $days Number of days to look back
     * @return array
     */
    public static function getSummary($chatbotId = null, $days = 30)
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        $endDate = date('Y-m-d');

        $query = static::find()
            ->where(['between', 'date', $startDate, $endDate]);

        if ($chatbotId !== null) {
            $query->andWhere(['chatbot_id' => $chatbotId]);
        }

        return [
            'total_sessions' => (int)$query->sum('session_count'),
            'total_messages' => (int)$query->sum('message_count'),
            'user_messages' => (int)$query->sum('user_message_count'),
            'bot_messages' => (int)$query->sum('bot_message_count'),
            'total_tokens' => (int)$query->sum('token_input_count') + (int)$query->sum('token_output_count'),
            'input_tokens' => (int)$query->sum('token_input_count'),
            'output_tokens' => (int)$query->sum('token_output_count'),
            'estimated_cost' => (float)$query->sum('estimated_cost'),
            'total_errors' => (int)$query->sum('error_count'),
            'avg_response_time' => (int)$query->average('avg_response_time_ms'),
        ];
    }

    /**
     * Get daily breakdown for charts
     *
     * @param int|null $chatbotId
     * @param int $days
     * @return array
     */
    public static function getDailyBreakdown($chatbotId = null, $days = 30)
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        $endDate = date('Y-m-d');

        $query = static::find()
            ->select([
                'date',
                'SUM(message_count) as messages',
                'SUM(session_count) as sessions',
                'SUM(estimated_cost) as cost',
                'SUM(token_input_count + token_output_count) as tokens',
            ])
            ->where(['between', 'date', $startDate, $endDate])
            ->groupBy(['date'])
            ->orderBy(['date' => SORT_ASC]);

        if ($chatbotId !== null) {
            $query->andWhere(['chatbot_id' => $chatbotId]);
        }

        return $query->asArray()->all();
    }

    /**
     * Get top chatbots by usage
     *
     * @param int $days
     * @param int $limit
     * @return array
     */
    public static function getTopChatbots($days = 30, $limit = 10)
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));

        return static::find()
            ->select([
                'chatbot_id',
                'SUM(message_count) as total_messages',
                'SUM(session_count) as total_sessions',
                'SUM(estimated_cost) as total_cost',
            ])
            ->with('chatbot')
            ->where(['>=', 'date', $startDate])
            ->groupBy(['chatbot_id'])
            ->orderBy(['total_messages' => SORT_DESC])
            ->limit($limit)
            ->asArray()
            ->all();
    }

    /**
     * Clean up old analytics records
     *
     * @param int $days Days to retain
     * @return int Number of deleted records
     */
    public static function cleanup($days = 90)
    {
        $cutoffDate = date('Y-m-d', strtotime("-{$days} days"));
        return static::deleteAll(['<', 'date', $cutoffDate]);
    }

    /**
     * Get total tokens used
     *
     * @return int
     */
    public function getTotalTokens()
    {
        return $this->token_input_count + $this->token_output_count;
    }

    /**
     * Format cost for display
     *
     * @return string
     */
    public function getFormattedCost()
    {
        return '$' . number_format($this->estimated_cost, 4);
    }

    /**
     * Format response time for display
     *
     * @return string
     */
    public function getFormattedResponseTime()
    {
        if ($this->avg_response_time_ms === null) {
            return '-';
        }

        if ($this->avg_response_time_ms < 1000) {
            return $this->avg_response_time_ms . 'ms';
        }

        return number_format($this->avg_response_time_ms / 1000, 2) . 's';
    }
}
