<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use app\helpers\T;
use app\components\ActivityLogBehavior;

/**
 * EmailCampaign model for email marketing campaigns
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $name
 * @property string $subject
 * @property string|null $preview_text
 * @property string|null $from_name
 * @property string|null $from_email
 * @property string|null $reply_to
 * @property string|null $content_blocks
 * @property string|null $content_html
 * @property string|null $content_text
 * @property string|null $linked_entity_type
 * @property int|null $linked_entity_id
 * @property string $type
 * @property string $status
 * @property int|null $scheduled_at
 * @property int|null $started_at
 * @property int|null $completed_at
 * @property int $total_recipients
 * @property int $sent_count
 * @property int $failed_count
 * @property int $opened_count
 * @property int $clicked_count
 * @property int $unsubscribed_count
 * @property int $bounced_count
 * @property string|null $settings
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_at
 *
 * @property Organization $organization
 * @property User $createdBy
 * @property User $updatedBy
 * @property EmailCampaignRecipient[] $recipients
 * @property EmailCampaignList[] $lists
 */
class EmailCampaign extends ActiveRecord
{
    /**
     * Campaign type constants
     */
    const TYPE_MANUAL = 'manual';
    const TYPE_SCHEDULED = 'scheduled';
    const TYPE_AUTOMATED = 'automated';

    /**
     * Campaign status constants
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_SENDING = 'sending';
    const STATUS_SENT = 'sent';
    const STATUS_PAUSED = 'paused';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Linked entity type constants
     */
    const ENTITY_EVENT = 'event';
    const ENTITY_PRODUCT = 'product';
    const ENTITY_CONTENT = 'content';

    /**
     * Selected list IDs for saving
     * @var array
     */
    public $listIds = [];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%email_campaign}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(),
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
            [
                'class' => ActivityLogBehavior::class,
                'actions' => ['insert', 'update', 'delete'],
                'ignoreAttributes' => ['updated_at', 'updated_by', 'sent_count', 'failed_count', 'opened_count', 'clicked_count'],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterFind()
    {
        parent::afterFind();

        // Ensure JSON fields are strings
        if (is_array($this->content_blocks)) {
            $this->content_blocks = Json::encode($this->content_blocks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        if (is_array($this->settings)) {
            $this->settings = Json::encode($this->settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'subject'], 'required'],
            [['organization_id', 'linked_entity_id', 'scheduled_at', 'started_at', 'completed_at', 'created_at', 'updated_at', 'created_by', 'updated_by', 'deleted_at'], 'integer'],
            [['total_recipients', 'sent_count', 'failed_count', 'opened_count', 'clicked_count', 'unsubscribed_count', 'bounced_count'], 'integer'],
            [['content_blocks', 'content_html', 'content_text', 'settings'], 'string'],
            [['name', 'subject', 'preview_text', 'from_name', 'from_email', 'reply_to'], 'string', 'max' => 255],
            [['linked_entity_type'], 'string', 'max' => 50],
            [['from_email', 'reply_to'], 'email'],
            ['type', 'default', 'value' => self::TYPE_MANUAL],
            ['status', 'default', 'value' => self::STATUS_DRAFT],
            ['type', 'in', 'range' => [self::TYPE_MANUAL, self::TYPE_SCHEDULED, self::TYPE_AUTOMATED]],
            ['status', 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_SCHEDULED, self::STATUS_SENDING, self::STATUS_SENT, self::STATUS_PAUSED, self::STATUS_CANCELLED]],
            ['linked_entity_type', 'in', 'range' => [self::ENTITY_EVENT, self::ENTITY_PRODUCT, self::ENTITY_CONTENT, null]],
            [['total_recipients', 'sent_count', 'failed_count', 'opened_count', 'clicked_count', 'unsubscribed_count', 'bounced_count'], 'default', 'value' => 0],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['content_blocks', 'settings'], 'validateJson'],
            [['listIds'], 'safe'],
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
            'organization_id' => T::t('Organization'),
            'name' => T::t('Campaign Name'),
            'subject' => T::t('Email Subject'),
            'preview_text' => T::t('Preview Text'),
            'from_name' => T::t('From Name'),
            'from_email' => T::t('From Email'),
            'reply_to' => T::t('Reply To'),
            'content_blocks' => T::t('Content'),
            'content_html' => T::t('HTML Content'),
            'content_text' => T::t('Plain Text Content'),
            'linked_entity_type' => T::t('Linked Entity Type'),
            'linked_entity_id' => T::t('Linked Entity'),
            'type' => T::t('Campaign Type'),
            'status' => T::t('Status'),
            'scheduled_at' => T::t('Scheduled For'),
            'started_at' => T::t('Started At'),
            'completed_at' => T::t('Completed At'),
            'total_recipients' => T::t('Total Recipients'),
            'sent_count' => T::t('Sent'),
            'failed_count' => T::t('Failed'),
            'opened_count' => T::t('Opened'),
            'clicked_count' => T::t('Clicked'),
            'unsubscribed_count' => T::t('Unsubscribed'),
            'bounced_count' => T::t('Bounced'),
            'settings' => T::t('Settings'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
            'updated_by' => T::t('Updated By'),
            'deleted_at' => T::t('Deleted At'),
        ];
    }

    // =========================================================================
    // Relations
    // =========================================================================

    /**
     * Gets query for [[Organization]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * Gets query for [[CreatedBy]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Gets query for [[UpdatedBy]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * Gets query for [[Recipients]]
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRecipients()
    {
        return $this->hasMany(EmailCampaignRecipient::class, ['campaign_id' => 'id']);
    }

    /**
     * Gets query for [[Lists]] via junction table
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLists()
    {
        return $this->hasMany(EmailCampaignList::class, ['id' => 'list_id'])
            ->viaTable('{{%email_campaign_list_campaign}}', ['campaign_id' => 'id']);
    }

    // =========================================================================
    // Finders
    // =========================================================================

    /**
     * Find active campaigns (not deleted)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['deleted_at' => null]);
    }

    /**
     * Find campaigns by organization
     *
     * @param int|null $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization(?int $organizationId)
    {
        return static::findActive()->andWhere(['organization_id' => $organizationId]);
    }

    /**
     * Find scheduled campaigns due for sending
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findDueForSending()
    {
        return static::findActive()
            ->andWhere(['status' => self::STATUS_SCHEDULED])
            ->andWhere(['<=', 'scheduled_at', time()]);
    }

    // =========================================================================
    // Status Checks
    // =========================================================================

    /**
     * Check if campaign is a draft
     *
     * @return bool
     */
    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Check if campaign is scheduled
     *
     * @return bool
     */
    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    /**
     * Check if campaign is currently sending
     *
     * @return bool
     */
    public function isSending(): bool
    {
        return $this->status === self::STATUS_SENDING;
    }

    /**
     * Check if campaign has been sent
     *
     * @return bool
     */
    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    /**
     * Check if campaign is paused
     *
     * @return bool
     */
    public function isPaused(): bool
    {
        return $this->status === self::STATUS_PAUSED;
    }

    /**
     * Check if campaign is cancelled
     *
     * @return bool
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Check if campaign can be edited
     *
     * @return bool
     */
    public function canEdit(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PAUSED]);
    }

    /**
     * Check if campaign can be sent
     *
     * @return bool
     */
    public function canSend(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SCHEDULED, self::STATUS_PAUSED])
            && $this->total_recipients > 0;
    }

    /**
     * Check if campaign can be scheduled
     *
     * @return bool
     */
    public function canSchedule(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PAUSED]);
    }

    /**
     * Check if campaign can be paused
     *
     * @return bool
     */
    public function canPause(): bool
    {
        return $this->status === self::STATUS_SENDING;
    }

    /**
     * Check if campaign can be resumed
     *
     * @return bool
     */
    public function canResume(): bool
    {
        return $this->status === self::STATUS_PAUSED;
    }

    /**
     * Check if campaign can be cancelled
     *
     * @return bool
     */
    public function canCancel(): bool
    {
        return in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_SENDING, self::STATUS_PAUSED]);
    }

    // =========================================================================
    // Content Methods
    // =========================================================================

    /**
     * Get content blocks as array
     *
     * @return array
     */
    public function getContentBlocksArray(): array
    {
        if (empty($this->content_blocks)) {
            return [];
        }

        if (is_array($this->content_blocks)) {
            return $this->content_blocks;
        }

        $decoded = Json::decode($this->content_blocks);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set content blocks from array
     *
     * @param array $blocks
     */
    public function setContentBlocksArray(array $blocks): void
    {
        $this->content_blocks = Json::encode($blocks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Get settings as array
     *
     * @return array
     */
    public function getSettingsArray(): array
    {
        if (empty($this->settings)) {
            return [];
        }

        if (is_array($this->settings)) {
            return $this->settings;
        }

        $decoded = Json::decode($this->settings);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set settings from array
     *
     * @param array $settings
     */
    public function setSettingsArray(array $settings): void
    {
        $this->settings = Json::encode($settings);
    }

    /**
     * Get a specific setting value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting(string $key, $default = null)
    {
        $settings = $this->getSettingsArray();
        return $settings[$key] ?? $default;
    }

    /**
     * Set a specific setting value
     *
     * @param string $key
     * @param mixed $value
     */
    public function setSetting(string $key, $value): void
    {
        $settings = $this->getSettingsArray();
        $settings[$key] = $value;
        $this->setSettingsArray($settings);
    }

    // =========================================================================
    // Entity Linking
    // =========================================================================

    /**
     * Get linked entity model
     *
     * @return ActiveRecord|null
     */
    public function getLinkedEntity(): ?ActiveRecord
    {
        if (!$this->linked_entity_type || !$this->linked_entity_id) {
            return null;
        }

        switch ($this->linked_entity_type) {
            case self::ENTITY_EVENT:
                return ContentEvent::findOne($this->linked_entity_id);
            case self::ENTITY_PRODUCT:
                return Product::findOne($this->linked_entity_id);
            case self::ENTITY_CONTENT:
                return Content::findOne($this->linked_entity_id);
            default:
                return null;
        }
    }

    /**
     * Link campaign to an entity
     *
     * @param string $type Entity type (event, product, content)
     * @param int $id Entity ID
     * @return bool
     */
    public function linkToEntity(string $type, int $id): bool
    {
        $this->linked_entity_type = $type;
        $this->linked_entity_id = $id;
        return $this->save(false, ['linked_entity_type', 'linked_entity_id']);
    }

    /**
     * Unlink entity from campaign
     *
     * @return bool
     */
    public function unlinkEntity(): bool
    {
        $this->linked_entity_type = null;
        $this->linked_entity_id = null;
        return $this->save(false, ['linked_entity_type', 'linked_entity_id']);
    }

    // =========================================================================
    // Actions
    // =========================================================================

    /**
     * Schedule campaign for future sending
     *
     * @param int $timestamp Unix timestamp to send at
     * @return bool
     */
    public function schedule(int $timestamp): bool
    {
        if (!$this->canSchedule()) {
            return false;
        }

        $this->type = self::TYPE_SCHEDULED;
        $this->status = self::STATUS_SCHEDULED;
        $this->scheduled_at = $timestamp;

        return $this->save(false, ['type', 'status', 'scheduled_at', 'updated_at']);
    }

    /**
     * Start sending campaign (mark as sending)
     *
     * @return bool
     */
    public function startSending(): bool
    {
        if (!$this->canSend()) {
            return false;
        }

        $this->status = self::STATUS_SENDING;
        $this->started_at = time();

        return $this->save(false, ['status', 'started_at', 'updated_at']);
    }

    /**
     * Mark campaign as completed
     *
     * @return bool
     */
    public function markComplete(): bool
    {
        $this->status = self::STATUS_SENT;
        $this->completed_at = time();

        return $this->save(false, ['status', 'completed_at', 'updated_at']);
    }

    /**
     * Pause sending campaign
     *
     * @return bool
     */
    public function pause(): bool
    {
        if (!$this->canPause()) {
            return false;
        }

        $this->status = self::STATUS_PAUSED;

        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Resume paused campaign
     *
     * @return bool
     */
    public function resume(): bool
    {
        if (!$this->canResume()) {
            return false;
        }

        $this->status = self::STATUS_SENDING;

        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Cancel campaign
     *
     * @return bool
     */
    public function cancel(): bool
    {
        if (!$this->canCancel()) {
            return false;
        }

        $this->status = self::STATUS_CANCELLED;

        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Soft delete campaign
     *
     * @return bool
     */
    public function softDelete(): bool
    {
        $this->deleted_at = time();
        return $this->save(false, ['deleted_at', 'updated_at']);
    }

    /**
     * Restore soft-deleted campaign
     *
     * @return bool
     */
    public function restore(): bool
    {
        $this->deleted_at = null;
        return $this->save(false, ['deleted_at', 'updated_at']);
    }

    /**
     * Duplicate campaign
     *
     * @return static|null
     */
    public function duplicate(): ?self
    {
        $copy = new static();
        $copy->attributes = $this->attributes;
        $copy->id = null;
        $copy->name = $this->name . ' ' . T::t('(Copy)');
        $copy->status = self::STATUS_DRAFT;
        $copy->scheduled_at = null;
        $copy->started_at = null;
        $copy->completed_at = null;
        $copy->total_recipients = 0;
        $copy->sent_count = 0;
        $copy->failed_count = 0;
        $copy->opened_count = 0;
        $copy->clicked_count = 0;
        $copy->unsubscribed_count = 0;
        $copy->bounced_count = 0;
        $copy->created_at = null;
        $copy->updated_at = null;
        $copy->deleted_at = null;

        if ($copy->save()) {
            // Copy list associations
            foreach ($this->lists as $list) {
                Yii::$app->db->createCommand()->insert('{{%email_campaign_list_campaign}}', [
                    'campaign_id' => $copy->id,
                    'list_id' => $list->id,
                ])->execute();
            }
            return $copy;
        }

        return null;
    }

    // =========================================================================
    // Statistics
    // =========================================================================

    /**
     * Get campaign statistics
     *
     * @return array
     */
    public function getStats(): array
    {
        $total = $this->total_recipients ?: 1; // Avoid division by zero

        return [
            'total_recipients' => $this->total_recipients,
            'sent_count' => $this->sent_count,
            'failed_count' => $this->failed_count,
            'opened_count' => $this->opened_count,
            'clicked_count' => $this->clicked_count,
            'unsubscribed_count' => $this->unsubscribed_count,
            'bounced_count' => $this->bounced_count,
            'delivery_rate' => round(($this->sent_count / $total) * 100, 2),
            'open_rate' => $this->sent_count ? round(($this->opened_count / $this->sent_count) * 100, 2) : 0,
            'click_rate' => $this->opened_count ? round(($this->clicked_count / $this->opened_count) * 100, 2) : 0,
            'bounce_rate' => $this->sent_count ? round(($this->bounced_count / $this->sent_count) * 100, 2) : 0,
            'unsubscribe_rate' => $this->sent_count ? round(($this->unsubscribed_count / $this->sent_count) * 100, 2) : 0,
        ];
    }

    /**
     * Update recipient count
     *
     * @return int New count
     */
    public function updateRecipientCount(): int
    {
        $count = $this->getRecipients()->count();
        $this->total_recipients = $count;
        $this->save(false, ['total_recipients', 'updated_at']);
        return $count;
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
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_SCHEDULED => T::t('Scheduled'),
            self::STATUS_SENDING => T::t('Sending'),
            self::STATUS_SENT => T::t('Sent'),
            self::STATUS_PAUSED => T::t('Paused'),
            self::STATUS_CANCELLED => T::t('Cancelled'),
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
            self::STATUS_DRAFT => 'bg-secondary',
            self::STATUS_SCHEDULED => 'bg-info',
            self::STATUS_SENDING => 'bg-primary',
            self::STATUS_SENT => 'bg-success',
            self::STATUS_PAUSED => 'bg-warning',
            self::STATUS_CANCELLED => 'bg-danger',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel(): string
    {
        return self::getTypeLabels()[$this->type] ?? T::t('Unknown');
    }

    /**
     * Get all type labels
     *
     * @return array
     */
    public static function getTypeLabels(): array
    {
        return [
            self::TYPE_MANUAL => T::t('Manual'),
            self::TYPE_SCHEDULED => T::t('Scheduled'),
            self::TYPE_AUTOMATED => T::t('Automated'),
        ];
    }

    /**
     * Get entity type labels
     *
     * @return array
     */
    public static function getEntityTypeLabels(): array
    {
        return [
            self::ENTITY_EVENT => T::t('Event'),
            self::ENTITY_PRODUCT => T::t('Product'),
            self::ENTITY_CONTENT => T::t('Content'),
        ];
    }

    // =========================================================================
    // List Management
    // =========================================================================

    /**
     * Save list associations after campaign save
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // Update list associations if listIds is set
        if (is_array($this->listIds)) {
            // Remove existing associations
            Yii::$app->db->createCommand()
                ->delete('{{%email_campaign_list_campaign}}', ['campaign_id' => $this->id])
                ->execute();

            // Add new associations
            foreach ($this->listIds as $listId) {
                if ($listId) {
                    Yii::$app->db->createCommand()->insert('{{%email_campaign_list_campaign}}', [
                        'campaign_id' => $this->id,
                        'list_id' => $listId,
                    ])->execute();
                }
            }
        }
    }

    /**
     * Load list IDs for form binding
     */
    public function loadListIds(): void
    {
        $this->listIds = $this->getLists()->select('id')->column();
    }
}
