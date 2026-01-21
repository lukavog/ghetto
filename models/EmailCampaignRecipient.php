<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Json;
use app\helpers\T;

/**
 * EmailCampaignRecipient model for individual campaign recipients
 *
 * @property int $id
 * @property int $campaign_id
 * @property int|null $subscriber_id
 * @property int|null $contact_id
 * @property int|null $user_id
 * @property string $email
 * @property string|null $name
 * @property string|null $merge_data
 * @property string $status
 * @property int|null $email_log_id
 * @property int|null $queued_at
 * @property int|null $sent_at
 * @property int|null $opened_at
 * @property int|null $clicked_at
 * @property string|null $error_message
 *
 * @property EmailCampaign $campaign
 * @property Subscriber $subscriber
 * @property CrmContact $contact
 * @property User $user
 * @property EmailLog $emailLog
 */
class EmailCampaignRecipient extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_QUEUED = 'queued';
    const STATUS_SENT = 'sent';
    const STATUS_FAILED = 'failed';
    const STATUS_BOUNCED = 'bounced';
    const STATUS_UNSUBSCRIBED = 'unsubscribed';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%email_campaign_recipient}}';
    }

    /**
     * {@inheritdoc}
     */
    public function afterFind()
    {
        parent::afterFind();

        // Ensure merge_data is a string
        if (is_array($this->merge_data)) {
            $this->merge_data = Json::encode($this->merge_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['campaign_id', 'email'], 'required'],
            [['campaign_id', 'subscriber_id', 'contact_id', 'user_id', 'email_log_id', 'queued_at', 'sent_at', 'opened_at', 'clicked_at'], 'integer'],
            [['merge_data'], 'string'],
            [['email', 'name'], 'string', 'max' => 255],
            [['status'], 'string', 'max' => 20],
            [['error_message'], 'string', 'max' => 500],
            [['email'], 'email'],
            ['status', 'default', 'value' => self::STATUS_PENDING],
            ['status', 'in', 'range' => [self::STATUS_PENDING, self::STATUS_QUEUED, self::STATUS_SENT, self::STATUS_FAILED, self::STATUS_BOUNCED, self::STATUS_UNSUBSCRIBED]],
            [['campaign_id'], 'exist', 'skipOnError' => true, 'targetClass' => EmailCampaign::class, 'targetAttribute' => ['campaign_id' => 'id']],
            [['subscriber_id'], 'exist', 'skipOnError' => true, 'targetClass' => Subscriber::class, 'targetAttribute' => ['subscriber_id' => 'id']],
            [['contact_id'], 'exist', 'skipOnError' => true, 'targetClass' => CrmContact::class, 'targetAttribute' => ['contact_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['email_log_id'], 'exist', 'skipOnError' => true, 'targetClass' => EmailLog::class, 'targetAttribute' => ['email_log_id' => 'id']],
            [['email', 'campaign_id'], 'unique', 'targetAttribute' => ['email', 'campaign_id'], 'message' => T::t('This email is already in this campaign.')],
            [['merge_data'], 'validateJson'],
        ];
    }

    /**
     * Validate JSON fields
     *
     * @param string $attribute
     */
    public function validateJson($attribute)
    {
        if (empty($this->$attribute)) {
            return;
        }

        if (is_string($this->$attribute)) {
            $decoded = json_decode($this->$attribute, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->addError($attribute, T::t('{attribute} must be valid JSON.', ['attribute' => $this->getAttributeLabel($attribute)]));
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'campaign_id' => T::t('Campaign'),
            'subscriber_id' => T::t('Subscriber'),
            'contact_id' => T::t('Contact'),
            'user_id' => T::t('User'),
            'email' => T::t('Email'),
            'name' => T::t('Name'),
            'merge_data' => T::t('Merge Data'),
            'status' => T::t('Status'),
            'email_log_id' => T::t('Email Log'),
            'queued_at' => T::t('Queued At'),
            'sent_at' => T::t('Sent At'),
            'opened_at' => T::t('Opened At'),
            'clicked_at' => T::t('Clicked At'),
            'error_message' => T::t('Error Message'),
        ];
    }

    // =========================================================================
    // Relations
    // =========================================================================

    /**
     * Gets query for [[Campaign]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCampaign()
    {
        return $this->hasOne(EmailCampaign::class, ['id' => 'campaign_id']);
    }

    /**
     * Gets query for [[Subscriber]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSubscriber()
    {
        return $this->hasOne(Subscriber::class, ['id' => 'subscriber_id']);
    }

    /**
     * Gets query for [[Contact]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContact()
    {
        return $this->hasOne(CrmContact::class, ['id' => 'contact_id']);
    }

    /**
     * Gets query for [[User]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Gets query for [[EmailLog]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEmailLog()
    {
        return $this->hasOne(EmailLog::class, ['id' => 'email_log_id']);
    }

    // =========================================================================
    // Finders
    // =========================================================================

    /**
     * Find recipients by campaign
     *
     * @param int $campaignId
     * @return \yii\db\ActiveQuery
     */
    public static function findByCampaign(int $campaignId)
    {
        return static::find()->where(['campaign_id' => $campaignId]);
    }

    /**
     * Find pending recipients for a campaign
     *
     * @param int $campaignId
     * @return \yii\db\ActiveQuery
     */
    public static function findPending(int $campaignId)
    {
        return static::findByCampaign($campaignId)->andWhere(['status' => self::STATUS_PENDING]);
    }

    /**
     * Find queued recipients for a campaign
     *
     * @param int $campaignId
     * @return \yii\db\ActiveQuery
     */
    public static function findQueued(int $campaignId)
    {
        return static::findByCampaign($campaignId)->andWhere(['status' => self::STATUS_QUEUED]);
    }

    // =========================================================================
    // Merge Data Methods
    // =========================================================================

    /**
     * Get merge data as array
     *
     * @return array
     */
    public function getMergeDataArray(): array
    {
        if (empty($this->merge_data)) {
            return [];
        }

        if (is_array($this->merge_data)) {
            return $this->merge_data;
        }

        $decoded = Json::decode($this->merge_data);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set merge data from array
     *
     * @param array $data
     */
    public function setMergeDataArray(array $data): void
    {
        $this->merge_data = Json::encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Get a specific merge field value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getMergeField(string $key, $default = null)
    {
        $data = $this->getMergeDataArray();
        return $data[$key] ?? $default;
    }

    /**
     * Build merge data from linked source
     *
     * @return array
     */
    public function buildMergeData(): array
    {
        $data = [
            'email' => $this->email,
            'name' => $this->name,
        ];

        // Add subscriber data
        if ($this->subscriber_id && $this->subscriber) {
            $data['subscriber_email'] = $this->subscriber->email;
        }

        // Add contact data
        if ($this->contact_id && $this->contact) {
            $data['first_name'] = $this->contact->first_name;
            $data['last_name'] = $this->contact->last_name;
            $data['company'] = $this->contact->company;
        }

        // Add user data
        if ($this->user_id && $this->user) {
            $data['username'] = $this->user->username;
            $data['user_email'] = $this->user->email;
        }

        return $data;
    }

    // =========================================================================
    // Status Methods
    // =========================================================================

    /**
     * Mark recipient as queued
     *
     * @return bool
     */
    public function markQueued(): bool
    {
        $this->status = self::STATUS_QUEUED;
        $this->queued_at = time();
        return $this->save(false, ['status', 'queued_at']);
    }

    /**
     * Mark recipient as sent
     *
     * @param int|null $emailLogId
     * @return bool
     */
    public function markSent(?int $emailLogId = null): bool
    {
        $this->status = self::STATUS_SENT;
        $this->sent_at = time();
        if ($emailLogId) {
            $this->email_log_id = $emailLogId;
        }
        return $this->save(false, ['status', 'sent_at', 'email_log_id']);
    }

    /**
     * Mark recipient as failed
     *
     * @param string $errorMessage
     * @return bool
     */
    public function markFailed(string $errorMessage): bool
    {
        $this->status = self::STATUS_FAILED;
        $this->error_message = substr($errorMessage, 0, 500);
        return $this->save(false, ['status', 'error_message']);
    }

    /**
     * Mark recipient as bounced
     *
     * @param string|null $errorMessage
     * @return bool
     */
    public function markBounced(?string $errorMessage = null): bool
    {
        $this->status = self::STATUS_BOUNCED;
        if ($errorMessage) {
            $this->error_message = substr($errorMessage, 0, 500);
        }
        return $this->save(false, ['status', 'error_message']);
    }

    /**
     * Mark recipient as unsubscribed
     *
     * @return bool
     */
    public function markUnsubscribed(): bool
    {
        $this->status = self::STATUS_UNSUBSCRIBED;
        return $this->save(false, ['status']);
    }

    /**
     * Record email open
     *
     * @return bool
     */
    public function recordOpen(): bool
    {
        if ($this->opened_at === null) {
            $this->opened_at = time();

            // Update campaign counter
            EmailCampaign::updateAllCounters(['opened_count' => 1], ['id' => $this->campaign_id]);

            return $this->save(false, ['opened_at']);
        }
        return true;
    }

    /**
     * Record email click
     *
     * @return bool
     */
    public function recordClick(): bool
    {
        if ($this->clicked_at === null) {
            $this->clicked_at = time();

            // Update campaign counter
            EmailCampaign::updateAllCounters(['clicked_count' => 1], ['id' => $this->campaign_id]);

            return $this->save(false, ['clicked_at']);
        }
        return true;
    }

    // =========================================================================
    // Status Checks
    // =========================================================================

    /**
     * Check if recipient is pending
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if recipient is queued
     *
     * @return bool
     */
    public function isQueued(): bool
    {
        return $this->status === self::STATUS_QUEUED;
    }

    /**
     * Check if recipient was sent
     *
     * @return bool
     */
    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    /**
     * Check if recipient failed
     *
     * @return bool
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Check if email was opened
     *
     * @return bool
     */
    public function wasOpened(): bool
    {
        return $this->opened_at !== null;
    }

    /**
     * Check if email was clicked
     *
     * @return bool
     */
    public function wasClicked(): bool
    {
        return $this->clicked_at !== null;
    }

    // =========================================================================
    // Labels
    // =========================================================================

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel(): string
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     *
     * @return array
     */
    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_QUEUED => T::t('Queued'),
            self::STATUS_SENT => T::t('Sent'),
            self::STATUS_FAILED => T::t('Failed'),
            self::STATUS_BOUNCED => T::t('Bounced'),
            self::STATUS_UNSUBSCRIBED => T::t('Unsubscribed'),
        ];
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass(): string
    {
        $classes = [
            self::STATUS_PENDING => 'bg-secondary',
            self::STATUS_QUEUED => 'bg-info',
            self::STATUS_SENT => 'bg-success',
            self::STATUS_FAILED => 'bg-danger',
            self::STATUS_BOUNCED => 'bg-warning',
            self::STATUS_UNSUBSCRIBED => 'bg-dark',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get source type label
     *
     * @return string
     */
    public function getSourceLabel(): string
    {
        if ($this->subscriber_id) {
            return T::t('Subscriber');
        }
        if ($this->contact_id) {
            return T::t('Contact');
        }
        if ($this->user_id) {
            return T::t('User');
        }
        return T::t('Manual');
    }

    // =========================================================================
    // Batch Operations
    // =========================================================================

    /**
     * Create recipients from list for a campaign
     *
     * @param int $campaignId
     * @param array $recipients Array from EmailCampaignList::getRecipients()
     * @return int Number of recipients created
     */
    public static function createFromList(int $campaignId, array $recipients): int
    {
        $count = 0;
        $existingEmails = static::findByCampaign($campaignId)
            ->select('email')
            ->column();
        $existingEmails = array_map('strtolower', $existingEmails);

        foreach ($recipients as $data) {
            $email = strtolower($data['email']);
            if (in_array($email, $existingEmails)) {
                continue; // Skip duplicates
            }

            $recipient = new static();
            $recipient->campaign_id = $campaignId;
            $recipient->email = $data['email'];
            $recipient->name = $data['name'] ?? null;
            $recipient->subscriber_id = $data['subscriber_id'] ?? null;
            $recipient->contact_id = $data['contact_id'] ?? null;
            $recipient->user_id = $data['user_id'] ?? null;
            $recipient->status = self::STATUS_PENDING;

            // Build and set merge data
            $recipient->setMergeDataArray($recipient->buildMergeData());

            if ($recipient->save(false)) {
                $count++;
                $existingEmails[] = $email;
            }
        }

        return $count;
    }
}
