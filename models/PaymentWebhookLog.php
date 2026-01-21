<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * PaymentWebhookLog model for logging incoming payment webhooks
 *
 * @property int $id
 * @property string $provider
 * @property string $event_type
 * @property string|null $event_id
 * @property string $payload
 * @property int $processed
 * @property string|null $process_result
 * @property int $created_at
 * @property int|null $processed_at
 */
class PaymentWebhookLog extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%payment_webhook_log}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'updatedAtAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['provider', 'event_type', 'payload'], 'required'],
            [['payload', 'process_result'], 'string'],
            [['processed', 'created_at', 'processed_at'], 'integer'],
            [['provider'], 'string', 'max' => 50],
            [['event_type'], 'string', 'max' => 100],
            [['event_id'], 'string', 'max' => 255],
            ['processed', 'default', 'value' => 0],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'provider' => T::t('Provider'),
            'event_type' => T::t('Event Type'),
            'event_id' => T::t('Event ID'),
            'payload' => T::t('Payload'),
            'processed' => T::t('Processed'),
            'process_result' => T::t('Result'),
            'created_at' => T::t('Created At'),
            'processed_at' => T::t('Processed At'),
        ];
    }

    /**
     * Log webhook
     *
     * @param string $provider
     * @param string $eventType
     * @param mixed $payload
     * @param string|null $eventId
     * @return static|null
     */
    public static function log($provider, $eventType, $payload, $eventId = null)
    {
        $log = new static();
        $log->provider = $provider;
        $log->event_type = $eventType;
        $log->event_id = $eventId;
        $log->payload = is_string($payload) ? $payload : Json::encode($payload);
        $log->processed = 0;

        return $log->save() ? $log : null;
    }

    /**
     * Get payload as array
     *
     * @return array
     */
    public function getPayloadArray()
    {
        if (empty($this->payload)) {
            return [];
        }

        $decoded = Json::decode($this->payload);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Mark as processed
     *
     * @param string|null $result
     * @return bool
     */
    public function markProcessed($result = null)
    {
        $this->processed = 1;
        $this->processed_at = time();
        $this->process_result = $result;
        return $this->save(false, ['processed', 'processed_at', 'process_result']);
    }

    /**
     * Mark as failed
     *
     * @param string $error
     * @return bool
     */
    public function markFailed($error)
    {
        $this->processed = 0;
        $this->process_result = 'ERROR: ' . $error;
        return $this->save(false, ['processed', 'process_result']);
    }

    /**
     * Check if already processed (by event ID)
     *
     * @param string $provider
     * @param string $eventId
     * @return bool
     */
    public static function isProcessed($provider, $eventId)
    {
        return static::find()
            ->where([
                'provider' => $provider,
                'event_id' => $eventId,
                'processed' => 1,
            ])
            ->exists();
    }

    /**
     * Get unprocessed webhooks
     *
     * @param int $limit
     * @return static[]
     */
    public static function getUnprocessed($limit = 100)
    {
        return static::find()
            ->where(['processed' => 0])
            ->orderBy(['created_at' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Clean old logs
     *
     * @param int $days
     * @return int Number of deleted records
     */
    public static function cleanOld($days = 90)
    {
        $threshold = time() - ($days * 86400);
        return static::deleteAll(['<', 'created_at', $threshold]);
    }
}
