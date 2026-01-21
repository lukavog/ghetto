<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use app\helpers\T;

/**
 * CRM Contact Activity model
 *
 * Activity log for contacts: calls, emails, meetings, notes, etc.
 *
 * @property int $id
 * @property int $contact_id
 * @property int|null $deal_id
 * @property string $type
 * @property string|null $direction
 * @property string|null $subject
 * @property string|null $description
 * @property string|null $outcome
 * @property int|null $scheduled_at
 * @property int|null $completed_at
 * @property int|null $duration_minutes
 * @property int $is_pinned
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property array|null $metadata
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property CrmContact $contact
 * @property CrmDeal $deal
 * @property User $createdBy
 */
class CrmContactActivity extends ActiveRecord
{
    /**
     * Activity type constants
     */
    const TYPE_NOTE = 'note';
    const TYPE_CALL = 'call';
    const TYPE_EMAIL = 'email';
    const TYPE_MEETING = 'meeting';
    const TYPE_TASK = 'task';
    const TYPE_ORDER = 'order';
    const TYPE_PAYMENT = 'payment';
    const TYPE_OTHER = 'other';

    /**
     * Direction constants
     */
    const DIRECTION_INBOUND = 'inbound';
    const DIRECTION_OUTBOUND = 'outbound';
    const DIRECTION_INTERNAL = 'internal';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%crm_contact_activity}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['contact_id'], 'required'],
            [['contact_id', 'deal_id', 'scheduled_at', 'completed_at', 'duration_minutes', 'entity_id', 'created_by'], 'integer'],
            [['created_at', 'updated_at'], 'integer'],
            [['is_pinned'], 'boolean'],
            [['is_pinned'], 'default', 'value' => 0],
            [['description'], 'string'],
            [['metadata'], 'safe'],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['type'], 'default', 'value' => self::TYPE_NOTE],
            [['direction'], 'in', 'range' => array_keys(self::getDirectionOptions())],
            [['direction'], 'default', 'value' => self::DIRECTION_INTERNAL],
            [['subject', 'outcome'], 'string', 'max' => 255],
            [['entity_type'], 'string', 'max' => 50],
            [['contact_id'], 'exist', 'skipOnError' => true, 'targetClass' => CrmContact::class, 'targetAttribute' => ['contact_id' => 'id']],
            [['deal_id'], 'exist', 'skipOnError' => true, 'targetClass' => CrmDeal::class, 'targetAttribute' => ['deal_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'contact_id' => T::t('Contact'),
            'deal_id' => T::t('Deal'),
            'type' => T::t('Type'),
            'direction' => T::t('Direction'),
            'subject' => T::t('Subject'),
            'description' => T::t('Description'),
            'outcome' => T::t('Outcome'),
            'scheduled_at' => T::t('Scheduled At'),
            'completed_at' => T::t('Completed At'),
            'duration_minutes' => T::t('Duration'),
            'is_pinned' => T::t('Pinned'),
            'entity_type' => T::t('Related Type'),
            'entity_id' => T::t('Related ID'),
            'metadata' => T::t('Metadata'),
            'created_by' => T::t('Created By'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getContact()
    {
        return $this->hasOne(CrmContact::class, ['id' => 'contact_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getDeal()
    {
        return $this->hasOne(CrmDeal::class, ['id' => 'deal_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find by contact
     *
     * @param int $contactId
     * @return \yii\db\ActiveQuery
     */
    public static function findByContact($contactId)
    {
        return self::find()
            ->where(['contact_id' => $contactId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find by deal
     *
     * @param int $dealId
     * @return \yii\db\ActiveQuery
     */
    public static function findByDeal($dealId)
    {
        return self::find()
            ->where(['deal_id' => $dealId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find by type
     *
     * @param string $type
     * @return \yii\db\ActiveQuery
     */
    public static function findByType($type)
    {
        return self::find()
            ->where(['type' => $type])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Find pinned
     *
     * @param int $contactId
     * @return \yii\db\ActiveQuery
     */
    public static function findPinned($contactId)
    {
        return self::findByContact($contactId)->andWhere(['is_pinned' => 1]);
    }

    /**
     * Find scheduled
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findScheduled()
    {
        return self::find()
            ->where(['is not', 'scheduled_at', null])
            ->andWhere(['completed_at' => null])
            ->andWhere(['>=', 'scheduled_at', time()])
            ->orderBy(['scheduled_at' => SORT_ASC]);
    }

    /**
     * Find overdue
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findOverdue()
    {
        return self::find()
            ->where(['is not', 'scheduled_at', null])
            ->andWhere(['completed_at' => null])
            ->andWhere(['<', 'scheduled_at', time()])
            ->orderBy(['scheduled_at' => SORT_ASC]);
    }

    /**
     * Find by related entity
     *
     * @param string $entityType
     * @param int $entityId
     * @return \yii\db\ActiveQuery
     */
    public static function findByEntity($entityType, $entityId)
    {
        return self::find()
            ->where(['entity_type' => $entityType, 'entity_id' => $entityId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $types = self::getTypeOptions();
        return $types[$this->type] ?? $this->type;
    }

    /**
     * Get type icon
     *
     * @return string
     */
    public function getTypeIcon()
    {
        $icons = [
            self::TYPE_NOTE => 'bi-sticky',
            self::TYPE_CALL => 'bi-telephone',
            self::TYPE_EMAIL => 'bi-envelope',
            self::TYPE_MEETING => 'bi-calendar-event',
            self::TYPE_TASK => 'bi-check2-square',
            self::TYPE_ORDER => 'bi-cart',
            self::TYPE_PAYMENT => 'bi-credit-card',
            self::TYPE_OTHER => 'bi-three-dots',
        ];
        return $icons[$this->type] ?? 'bi-circle';
    }

    /**
     * Get type badge class
     *
     * @return string
     */
    public function getTypeBadgeClass()
    {
        $classes = [
            self::TYPE_NOTE => 'bg-secondary',
            self::TYPE_CALL => 'bg-info',
            self::TYPE_EMAIL => 'bg-primary',
            self::TYPE_MEETING => 'bg-success',
            self::TYPE_TASK => 'bg-warning',
            self::TYPE_ORDER => 'bg-success',
            self::TYPE_PAYMENT => 'bg-success',
            self::TYPE_OTHER => 'bg-dark',
        ];
        return $classes[$this->type] ?? 'bg-secondary';
    }

    /**
     * Get direction label
     *
     * @return string
     */
    public function getDirectionLabel()
    {
        $directions = self::getDirectionOptions();
        return $directions[$this->direction] ?? $this->direction;
    }

    /**
     * Get direction icon
     *
     * @return string
     */
    public function getDirectionIcon()
    {
        $icons = [
            self::DIRECTION_INBOUND => 'bi-arrow-down-left',
            self::DIRECTION_OUTBOUND => 'bi-arrow-up-right',
            self::DIRECTION_INTERNAL => 'bi-arrow-left-right',
        ];
        return $icons[$this->direction] ?? 'bi-circle';
    }

    /**
     * Check if activity is scheduled
     *
     * @return bool
     */
    public function isScheduled()
    {
        return $this->scheduled_at !== null && $this->completed_at === null;
    }

    /**
     * Check if activity is overdue
     *
     * @return bool
     */
    public function isOverdue()
    {
        return $this->isScheduled() && $this->scheduled_at < time();
    }

    /**
     * Check if activity is completed
     *
     * @return bool
     */
    public function isCompleted()
    {
        return $this->completed_at !== null;
    }

    /**
     * Mark as completed
     *
     * @param string|null $outcome
     * @return bool
     */
    public function complete($outcome = null)
    {
        $this->completed_at = time();
        if ($outcome) {
            $this->outcome = $outcome;
        }
        return $this->save(false);
    }

    /**
     * Toggle pinned status
     *
     * @return bool
     */
    public function togglePin()
    {
        $this->is_pinned = $this->is_pinned ? 0 : 1;
        return $this->save(false);
    }

    /**
     * Get formatted duration
     *
     * @return string|null
     */
    public function getFormattedDuration()
    {
        if (!$this->duration_minutes) {
            return null;
        }

        $hours = floor($this->duration_minutes / 60);
        $minutes = $this->duration_minutes % 60;

        if ($hours > 0) {
            return $minutes > 0
                ? strtr(T::t('{h}h {m}min'), ['{h}' => $hours, '{m}' => $minutes])
                : strtr(T::t('{h}h'), ['{h}' => $hours]);
        }

        return strtr(T::t('{m}min'), ['{m}' => $minutes]);
    }

    /**
     * Get summary/preview of description
     *
     * @param int $length
     * @return string
     */
    public function getSummary($length = 100)
    {
        if (!$this->description) {
            return '';
        }

        $text = strip_tags($this->description);
        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return mb_substr($text, 0, $length) . '...';
    }

    /**
     * Get related entity
     *
     * @return ActiveRecord|null
     */
    public function getRelatedEntity()
    {
        if (!$this->entity_type || !$this->entity_id) {
            return null;
        }

        $modelMap = [
            'Order' => ShopOrder::class,
            'Invoice' => Invoice::class,
            'Booking' => Booking::class,
        ];

        $class = $modelMap[$this->entity_type] ?? null;
        if (!$class) {
            return null;
        }

        return $class::findOne($this->entity_id);
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_NOTE => T::t('Note'),
            self::TYPE_CALL => T::t('Call'),
            self::TYPE_EMAIL => T::t('Email'),
            self::TYPE_MEETING => T::t('Meeting'),
            self::TYPE_TASK => T::t('Task'),
            self::TYPE_ORDER => T::t('Order'),
            self::TYPE_PAYMENT => T::t('Payment'),
            self::TYPE_OTHER => T::t('Other'),
        ];
    }

    /**
     * Get direction options
     *
     * @return array
     */
    public static function getDirectionOptions()
    {
        return [
            self::DIRECTION_INBOUND => T::t('Inbound'),
            self::DIRECTION_OUTBOUND => T::t('Outbound'),
            self::DIRECTION_INTERNAL => T::t('Internal'),
        ];
    }

    /**
     * Create note activity
     *
     * @param int $contactId
     * @param string $description
     * @param array $options
     * @return static|null
     */
    public static function createNote($contactId, $description, $options = [])
    {
        $activity = new self();
        $activity->contact_id = $contactId;
        $activity->type = self::TYPE_NOTE;
        $activity->description = $description;

        if (isset($options['subject'])) {
            $activity->subject = $options['subject'];
        }
        if (isset($options['deal_id'])) {
            $activity->deal_id = $options['deal_id'];
        }
        if (isset($options['is_pinned'])) {
            $activity->is_pinned = $options['is_pinned'];
        }

        return $activity->save() ? $activity : null;
    }

    /**
     * Create call activity
     *
     * @param int $contactId
     * @param string $direction inbound|outbound
     * @param int|null $duration Duration in minutes
     * @param array $options
     * @return static|null
     */
    public static function createCall($contactId, $direction, $duration = null, $options = [])
    {
        $activity = new self();
        $activity->contact_id = $contactId;
        $activity->type = self::TYPE_CALL;
        $activity->direction = $direction;
        $activity->duration_minutes = $duration;
        $activity->completed_at = time();

        if (isset($options['subject'])) {
            $activity->subject = $options['subject'];
        }
        if (isset($options['description'])) {
            $activity->description = $options['description'];
        }
        if (isset($options['outcome'])) {
            $activity->outcome = $options['outcome'];
        }
        if (isset($options['deal_id'])) {
            $activity->deal_id = $options['deal_id'];
        }

        return $activity->save() ? $activity : null;
    }

    /**
     * Create email activity
     *
     * @param int $contactId
     * @param string $direction inbound|outbound
     * @param string $subject
     * @param array $options
     * @return static|null
     */
    public static function createEmail($contactId, $direction, $subject, $options = [])
    {
        $activity = new self();
        $activity->contact_id = $contactId;
        $activity->type = self::TYPE_EMAIL;
        $activity->direction = $direction;
        $activity->subject = $subject;
        $activity->completed_at = time();

        if (isset($options['description'])) {
            $activity->description = $options['description'];
        }
        if (isset($options['deal_id'])) {
            $activity->deal_id = $options['deal_id'];
        }

        return $activity->save() ? $activity : null;
    }

    /**
     * Schedule a meeting
     *
     * @param int $contactId
     * @param string $subject
     * @param int $scheduledAt
     * @param int|null $duration Duration in minutes
     * @param array $options
     * @return static|null
     */
    public static function scheduleMeeting($contactId, $subject, $scheduledAt, $duration = null, $options = [])
    {
        $activity = new self();
        $activity->contact_id = $contactId;
        $activity->type = self::TYPE_MEETING;
        $activity->subject = $subject;
        $activity->scheduled_at = $scheduledAt;
        $activity->duration_minutes = $duration;

        if (isset($options['description'])) {
            $activity->description = $options['description'];
        }
        if (isset($options['deal_id'])) {
            $activity->deal_id = $options['deal_id'];
        }

        return $activity->save() ? $activity : null;
    }

    /**
     * Create task
     *
     * @param int $contactId
     * @param string $subject
     * @param int|null $dueAt
     * @param array $options
     * @return static|null
     */
    public static function createTask($contactId, $subject, $dueAt = null, $options = [])
    {
        $activity = new self();
        $activity->contact_id = $contactId;
        $activity->type = self::TYPE_TASK;
        $activity->subject = $subject;
        $activity->scheduled_at = $dueAt;

        if (isset($options['description'])) {
            $activity->description = $options['description'];
        }
        if (isset($options['deal_id'])) {
            $activity->deal_id = $options['deal_id'];
        }

        return $activity->save() ? $activity : null;
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // Update contact's last activity timestamp
        if ($insert && $this->contact) {
            $this->contact->updateAttributes(['last_activity_at' => time()]);
        }

        // Update deal's last activity timestamp if linked
        if ($insert && $this->deal) {
            $this->deal->updateAttributes(['last_activity_at' => time()]);
        }
    }
}
