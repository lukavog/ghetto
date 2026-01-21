<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;

/**
 * EmailLog model
 *
 * Tracks all sent emails with open/click tracking via invisible pixels.
 * Used for email analytics: delivery rates, open rates, click rates.
 *
 * @property int $id
 * @property string $tracking_id UUID for tracking pixel URL
 * @property string|null $template_key Template used (welcome, password_reset, etc.)
 * @property string $recipient_email
 * @property string|null $recipient_name
 * @property int|null $user_id User ID if email sent to registered user
 * @property string $subject
 * @property int $status 0=queued, 1=sent, 2=failed, 3=bounced
 * @property int|null $opened_at First open timestamp
 * @property int $open_count
 * @property int|null $last_opened_at
 * @property string|null $opened_ip IP of first open
 * @property string|null $opened_user_agent
 * @property int|null $clicked_at First click timestamp
 * @property int $click_count
 * @property string|null $error_message Error if failed
 * @property string|null $metadata JSON additional context
 * @property string|null $ip_address Sender IP
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User $user
 */
class EmailLog extends ActiveRecord
{
    /** Email status constants */
    const STATUS_QUEUED = 0;
    const STATUS_SENT = 1;
    const STATUS_FAILED = 2;
    const STATUS_BOUNCED = 3;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%email_log}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['tracking_id', 'recipient_email', 'subject'], 'required'],
            [['user_id', 'status', 'opened_at', 'open_count', 'last_opened_at', 'clicked_at', 'click_count', 'created_at', 'updated_at'], 'integer'],
            [['error_message', 'metadata'], 'string'],
            [['tracking_id'], 'string', 'max' => 36],
            [['template_key'], 'string', 'max' => 100],
            [['recipient_email', 'recipient_name', 'subject', 'opened_user_agent'], 'string', 'max' => 255],
            [['opened_ip', 'ip_address'], 'string', 'max' => 45],
            [['tracking_id'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['status'], 'default', 'value' => self::STATUS_QUEUED],
            [['open_count', 'click_count'], 'default', 'value' => 0],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'tracking_id' => 'Tracking ID',
            'template_key' => 'Template',
            'recipient_email' => 'Recipient Email',
            'recipient_name' => 'Recipient Name',
            'user_id' => 'User',
            'subject' => 'Subject',
            'status' => 'Status',
            'opened_at' => 'Opened At',
            'open_count' => 'Open Count',
            'last_opened_at' => 'Last Opened At',
            'opened_ip' => 'Opened IP',
            'opened_user_agent' => 'Opened User Agent',
            'clicked_at' => 'Clicked At',
            'click_count' => 'Click Count',
            'error_message' => 'Error Message',
            'metadata' => 'Metadata',
            'ip_address' => 'IP Address',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Create a new email log entry
     *
     * @param string $templateKey Template key (e.g., 'welcome', 'password_reset')
     * @param string $recipientEmail Recipient email address
     * @param string $subject Email subject
     * @param array $options Additional options:
     *   - recipient_name: Recipient name
     *   - user_id: Associated user ID
     *   - metadata: Additional context array
     * @return static|null The created log entry or null on failure
     */
    public static function create($templateKey, $recipientEmail, $subject, $options = [])
    {
        $log = new static();
        $log->tracking_id = Yii::$app->security->generateRandomString(32);
        $log->template_key = $templateKey;
        $log->recipient_email = $recipientEmail;
        $log->subject = $subject;
        $log->status = self::STATUS_QUEUED;

        // Optional fields
        $log->recipient_name = $options['recipient_name'] ?? null;
        $log->user_id = $options['user_id'] ?? null;
        $log->ip_address = $options['ip_address'] ?? self::getClientIp();

        // Metadata (JSON encode if array)
        if (isset($options['metadata'])) {
            $log->metadata = is_array($options['metadata']) ? Json::encode($options['metadata']) : $options['metadata'];
        }

        try {
            if ($log->save()) {
                return $log;
            }
            Yii::error('Failed to create email log: ' . Json::encode($log->errors), __METHOD__);
            return null;
        } catch (\Exception $e) {
            Yii::error('Failed to create email log: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    /**
     * Mark email as sent
     *
     * @return bool
     */
    public function markSent()
    {
        $this->status = self::STATUS_SENT;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Mark email as failed
     *
     * @param string|null $errorMessage Error message
     * @return bool
     */
    public function markFailed($errorMessage = null)
    {
        $this->status = self::STATUS_FAILED;
        $this->error_message = $errorMessage;
        return $this->save(false, ['status', 'error_message', 'updated_at']);
    }

    /**
     * Record an email open event
     *
     * @param string|null $ip IP address of opener
     * @param string|null $userAgent User agent of opener
     * @return bool
     */
    public function recordOpen($ip = null, $userAgent = null)
    {
        // Only record first open details
        if ($this->opened_at === null) {
            $this->opened_at = time();
            $this->opened_ip = $ip ?? self::getClientIp();
            $this->opened_user_agent = $userAgent ? substr($userAgent, 0, 255) : self::getUserAgent();
        }

        $this->open_count++;
        $this->last_opened_at = time();

        return $this->save(false, [
            'opened_at',
            'open_count',
            'last_opened_at',
            'opened_ip',
            'opened_user_agent',
            'updated_at'
        ]);
    }

    /**
     * Record a link click event
     *
     * @return bool
     */
    public function recordClick()
    {
        if ($this->clicked_at === null) {
            $this->clicked_at = time();
        }

        $this->click_count++;
        return $this->save(false, ['clicked_at', 'click_count', 'updated_at']);
    }

    /**
     * Get metadata as array
     *
     * @return array|null
     */
    public function getMetadataArray()
    {
        if (empty($this->metadata)) {
            return null;
        }

        try {
            return Json::decode($this->metadata);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $labels = [
            self::STATUS_QUEUED => 'Queued',
            self::STATUS_SENT => 'Sent',
            self::STATUS_FAILED => 'Failed',
            self::STATUS_BOUNCED => 'Bounced',
        ];

        return $labels[$this->status] ?? 'Unknown';
    }

    /**
     * Get status badge class (Bootstrap)
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_QUEUED => 'bg-secondary',
            self::STATUS_SENT => 'bg-success',
            self::STATUS_FAILED => 'bg-danger',
            self::STATUS_BOUNCED => 'bg-warning',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get template label (human-readable)
     *
     * @return string
     */
    public function getTemplateLabel()
    {
        $labels = [
            'welcome' => 'Welcome Email',
            'email-verification' => 'Email Verification',
            'password-reset' => 'Password Reset',
            'password-changed' => 'Password Changed',
            'email-change-verification' => 'Email Change Verification',
            'oauth-linked' => 'OAuth Account Linked',
            'newsletter-verification' => 'Newsletter Verification',
            'newsletter-welcome' => 'Newsletter Welcome',
            'event-confirmation' => 'Event Confirmation',
        ];

        return $labels[$this->template_key] ?? ($this->template_key ?: 'Unknown');
    }

    /**
     * Check if email was opened
     *
     * @return bool
     */
    public function isOpened()
    {
        return $this->opened_at !== null;
    }

    /**
     * Check if email was clicked
     *
     * @return bool
     */
    public function isClicked()
    {
        return $this->clicked_at !== null;
    }

    // =========================================================================
    // Query Scopes
    // =========================================================================

    /**
     * Scope: Find by tracking ID
     *
     * @param string $trackingId
     * @return static|null
     */
    public static function findByTrackingId($trackingId)
    {
        return static::findOne(['tracking_id' => $trackingId]);
    }

    /**
     * Scope: Filter by template
     *
     * @param string $templateKey
     * @return \yii\db\ActiveQuery
     */
    public static function byTemplate($templateKey)
    {
        return static::find()->where(['template_key' => $templateKey]);
    }

    /**
     * Scope: Filter by user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function byUser($userId)
    {
        return static::find()->where(['user_id' => $userId]);
    }

    /**
     * Scope: Filter by status
     *
     * @param int $status
     * @return \yii\db\ActiveQuery
     */
    public static function byStatus($status)
    {
        return static::find()->where(['status' => $status]);
    }

    /**
     * Scope: Only sent emails
     *
     * @return \yii\db\ActiveQuery
     */
    public static function sent()
    {
        return static::find()->where(['status' => self::STATUS_SENT]);
    }

    /**
     * Scope: Only opened emails
     *
     * @return \yii\db\ActiveQuery
     */
    public static function opened()
    {
        return static::find()->where(['IS NOT', 'opened_at', null]);
    }

    /**
     * Scope: Recent logs (last N days)
     *
     * @param int $days Number of days (default: 30)
     * @return \yii\db\ActiveQuery
     */
    public static function recent($days = 30)
    {
        $timestamp = time() - ($days * 24 * 60 * 60);
        return static::find()->where(['>=', 'created_at', $timestamp])->orderBy(['created_at' => SORT_DESC]);
    }

    // =========================================================================
    // Statistics Methods
    // =========================================================================

    /**
     * Get email statistics
     *
     * @param int|null $days Filter by last N days (null for all time)
     * @param string|null $templateKey Filter by template
     * @return array Statistics array with totals and rates
     */
    public static function getStats($days = null, $templateKey = null)
    {
        $query = static::find();

        if ($days !== null) {
            $timestamp = time() - ($days * 24 * 60 * 60);
            $query->andWhere(['>=', 'created_at', $timestamp]);
        }

        if ($templateKey !== null) {
            $query->andWhere(['template_key' => $templateKey]);
        }

        $total = (int) $query->count();
        $sent = (int) (clone $query)->andWhere(['status' => self::STATUS_SENT])->count();
        $failed = (int) (clone $query)->andWhere(['status' => self::STATUS_FAILED])->count();
        $bounced = (int) (clone $query)->andWhere(['status' => self::STATUS_BOUNCED])->count();
        $opened = (int) (clone $query)->andWhere(['IS NOT', 'opened_at', null])->count();
        $clicked = (int) (clone $query)->andWhere(['IS NOT', 'clicked_at', null])->count();

        return [
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'bounced' => $bounced,
            'opened' => $opened,
            'clicked' => $clicked,
            'delivery_rate' => $total > 0 ? round(($sent / $total) * 100, 1) : 0,
            'open_rate' => $sent > 0 ? round(($opened / $sent) * 100, 1) : 0,
            'click_rate' => $opened > 0 ? round(($clicked / $opened) * 100, 1) : 0,
        ];
    }

    /**
     * Get stats grouped by template
     *
     * @param int|null $days Filter by last N days
     * @return array
     */
    public static function getStatsByTemplate($days = null)
    {
        $query = static::find()
            ->select([
                'template_key',
                'COUNT(*) as total',
                'SUM(CASE WHEN status = ' . self::STATUS_SENT . ' THEN 1 ELSE 0 END) as sent',
                'SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened',
                'SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked',
            ])
            ->groupBy('template_key');

        if ($days !== null) {
            $timestamp = time() - ($days * 24 * 60 * 60);
            $query->andWhere(['>=', 'created_at', $timestamp]);
        }

        return $query->asArray()->all();
    }

    /**
     * Delete old logs
     *
     * @param int $days Delete logs older than this many days
     * @return int Number of deleted records
     */
    public static function deleteOldLogs($days)
    {
        $timestamp = time() - ($days * 24 * 60 * 60);
        return static::deleteAll(['<', 'created_at', $timestamp]);
    }

    // =========================================================================
    // Helper Methods
    // =========================================================================

    /**
     * Get client IP address
     *
     * @return string|null
     */
    protected static function getClientIp()
    {
        if (Yii::$app->has('request') && !Yii::$app->request->isConsoleRequest) {
            return Yii::$app->request->userIP;
        }
        return null;
    }

    /**
     * Get user agent string
     *
     * @return string|null
     */
    protected static function getUserAgent()
    {
        if (Yii::$app->has('request') && !Yii::$app->request->isConsoleRequest) {
            $userAgent = Yii::$app->request->userAgent;
            return $userAgent ? substr($userAgent, 0, 255) : null;
        }
        return null;
    }
}
