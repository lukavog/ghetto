<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ContentEvent model for event metadata (extends Content)
 *
 * @property int $id
 * @property int $content_id
 * @property string $start_datetime
 * @property string|null $end_datetime
 * @property string $timezone
 * @property string|null $location_name
 * @property string|null $location_address
 * @property string|null $location_city
 * @property string|null $location_country
 * @property float|null $location_lat
 * @property float|null $location_lng
 * @property int $is_online
 * @property string|null $online_url
 * @property string|null $online_platform
 * @property string $visibility
 * @property string|null $password
 * @property string $registration_type
 * @property string|null $registration_deadline
 * @property int|null $capacity
 * @property int $waitlist_enabled
 * @property string|null $post_register_message
 * @property string|null $attendee_instructions
 * @property string $instructions_reveal
 * @property string|null $registration_questions
 * @property int|null $seat_layout_id
 * @property string|null $organizer_name
 * @property string|null $organizer_email
 * @property string|null $organizer_phone
 * @property string $event_status
 * @property string|null $cancellation_reason
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Content $content
 * @property ContentEventTicket[] $tickets
 * @property ContentEventRegistration[] $registrations
 * @property EventSeatLayout $seatLayout
 */
class ContentEvent extends ActiveRecord
{
    /**
     * Visibility constants
     */
    const VISIBILITY_PUBLIC = 'public';
    const VISIBILITY_UNLISTED = 'unlisted';
    const VISIBILITY_PRIVATE = 'private';

    /**
     * Registration type constants
     */
    const REGISTRATION_OPEN = 'open';
    const REGISTRATION_APPROVAL = 'approval';
    const REGISTRATION_INVITE_ONLY = 'invite_only';
    const REGISTRATION_DISABLED = 'disabled';

    /**
     * Event status constants
     */
    const EVENT_STATUS_SCHEDULED = 'scheduled';
    const EVENT_STATUS_POSTPONED = 'postponed';
    const EVENT_STATUS_CANCELLED = 'cancelled';
    const EVENT_STATUS_COMPLETED = 'completed';

    /**
     * Instructions reveal constants
     */
    const REVEAL_IMMEDIATELY = 'immediately';
    const REVEAL_24H_BEFORE = '24h_before';
    const REVEAL_1H_BEFORE = '1h_before';
    const REVEAL_ON_CHECKIN = 'on_checkin';

    /**
     * Online platform constants
     */
    const PLATFORM_ZOOM = 'zoom';
    const PLATFORM_MEET = 'meet';
    const PLATFORM_TEAMS = 'teams';
    const PLATFORM_CUSTOM = 'custom';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content_event}}';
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
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['content_id', 'start_datetime'], 'required'],
            [['content_id', 'is_online', 'capacity', 'waitlist_enabled', 'seat_layout_id', 'created_at', 'updated_at'], 'integer'],
            [['start_datetime', 'end_datetime', 'registration_deadline'], 'safe'],
            [['location_lat', 'location_lng'], 'number'],
            [['post_register_message', 'attendee_instructions', 'cancellation_reason', 'registration_questions'], 'string'],
            [['timezone', 'online_platform'], 'string', 'max' => 50],
            [['location_name', 'organizer_name'], 'string', 'max' => 255],
            [['location_address', 'online_url'], 'string', 'max' => 500],
            [['location_city', 'location_country'], 'string', 'max' => 100],
            [['password', 'organizer_email'], 'string', 'max' => 255],
            [['organizer_phone'], 'string', 'max' => 50],
            ['visibility', 'in', 'range' => [self::VISIBILITY_PUBLIC, self::VISIBILITY_UNLISTED, self::VISIBILITY_PRIVATE]],
            ['registration_type', 'in', 'range' => [self::REGISTRATION_OPEN, self::REGISTRATION_APPROVAL, self::REGISTRATION_INVITE_ONLY, self::REGISTRATION_DISABLED]],
            ['event_status', 'in', 'range' => [self::EVENT_STATUS_SCHEDULED, self::EVENT_STATUS_POSTPONED, self::EVENT_STATUS_CANCELLED, self::EVENT_STATUS_COMPLETED]],
            ['instructions_reveal', 'in', 'range' => [self::REVEAL_IMMEDIATELY, self::REVEAL_24H_BEFORE, self::REVEAL_1H_BEFORE, self::REVEAL_ON_CHECKIN]],
            ['visibility', 'default', 'value' => self::VISIBILITY_PUBLIC],
            ['registration_type', 'default', 'value' => self::REGISTRATION_OPEN],
            ['event_status', 'default', 'value' => self::EVENT_STATUS_SCHEDULED],
            ['instructions_reveal', 'default', 'value' => self::REVEAL_IMMEDIATELY],
            ['timezone', 'default', 'value' => function() { return Yii::$app->timeZone ?? 'UTC'; }],
            ['is_online', 'default', 'value' => 0],
            ['waitlist_enabled', 'default', 'value' => 0],
            [['content_id'], 'unique'],
            [['content_id'], 'exist', 'skipOnError' => true, 'targetClass' => Content::class, 'targetAttribute' => ['content_id' => 'id']],
            [['seat_layout_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSeatLayout::class, 'targetAttribute' => ['seat_layout_id' => 'id']],
            [['organizer_email'], 'email'],
            [['online_url'], 'url', 'skipOnEmpty' => true],
            [['registration_questions'], 'validateJson'],
        ];
    }

    /**
     * Validate JSON fields
     *
     * @param string $attribute
     */
    public function validateJson($attribute)
    {
        if (!empty($this->$attribute)) {
            try {
                Json::decode($this->$attribute);
            } catch (\Exception $e) {
                $this->addError($attribute, T::t('Invalid JSON format'));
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
            'content_id' => T::t('Content'),
            'start_datetime' => T::t('Start Date & Time'),
            'end_datetime' => T::t('End Date & Time'),
            'timezone' => T::t('Timezone'),
            'location_name' => T::t('Venue Name'),
            'location_address' => T::t('Address'),
            'location_city' => T::t('City'),
            'location_country' => T::t('Country'),
            'location_lat' => T::t('Latitude'),
            'location_lng' => T::t('Longitude'),
            'is_online' => T::t('Online Event'),
            'online_url' => T::t('Event URL'),
            'online_platform' => T::t('Platform'),
            'visibility' => T::t('Visibility'),
            'password' => T::t('Event Password'),
            'registration_type' => T::t('Registration Type'),
            'registration_deadline' => T::t('Registration Deadline'),
            'capacity' => T::t('Capacity'),
            'waitlist_enabled' => T::t('Enable Waitlist'),
            'post_register_message' => T::t('Post-Registration Message'),
            'attendee_instructions' => T::t('Attendee Instructions'),
            'instructions_reveal' => T::t('Reveal Instructions'),
            'registration_questions' => T::t('Custom Questions'),
            'organizer_name' => T::t('Organizer Name'),
            'organizer_email' => T::t('Organizer Email'),
            'organizer_phone' => T::t('Organizer Phone'),
            'event_status' => T::t('Event Status'),
            'cancellation_reason' => T::t('Cancellation Reason'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * Gets query for [[Content]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContent()
    {
        return $this->hasOne(Content::class, ['id' => 'content_id']);
    }

    /**
     * Gets query for [[Attachments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAttachments()
    {
        return $this->hasMany(EntityAttachment::class, ['entity_id' => 'id'])
            ->andWhere(['entity_type' => 'ContentEvent'])
            ->orderBy(['sort_order' => SORT_ASC]);
    }

    /**
     * Gets public attachments only.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPublicAttachments()
    {
        return $this->getAttachments()->andWhere(['is_public' => 1]);
    }

    /**
     * Gets query for [[Tickets]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTickets()
    {
        return $this->hasMany(ContentEventTicket::class, ['event_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Gets query for [[ActiveTickets]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getActiveTickets()
    {
        return $this->hasMany(ContentEventTicket::class, ['event_id' => 'id'])
            ->where(['status' => ContentEventTicket::STATUS_ACTIVE])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Gets query for [[AvailableTickets]] - tickets currently available for purchase
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAvailableTickets()
    {
        $now = date('Y-m-d H:i:s');
        return $this->hasMany(ContentEventTicket::class, ['event_id' => 'id'])
            ->where(['status' => ContentEventTicket::STATUS_ACTIVE])
            ->andWhere(['visibility' => ContentEventTicket::VISIBILITY_VISIBLE])
            ->andWhere(['or',
                ['available_from' => null],
                ['<=', 'available_from', $now]
            ])
            ->andWhere(['or',
                ['available_until' => null],
                ['>=', 'available_until', $now]
            ])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Gets query for [[Registrations]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRegistrations()
    {
        return $this->hasMany(ContentEventRegistration::class, ['event_id' => 'id']);
    }

    /**
     * Gets confirmed registrations
     *
     * @return \yii\db\ActiveQuery
     */
    public function getConfirmedRegistrations()
    {
        return $this->hasMany(ContentEventRegistration::class, ['event_id' => 'id'])
            ->where(['status' => ContentEventRegistration::STATUS_CONFIRMED]);
    }

    /**
     * Gets query for [[SeatLayout]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeatLayout()
    {
        return $this->hasOne(EventSeatLayout::class, ['id' => 'seat_layout_id']);
    }

    /**
     * Check if event has seat selection enabled
     *
     * @return bool
     */
    public function hasSeatLayout()
    {
        return $this->seat_layout_id !== null;
    }

    /**
     * Get available seats for selection
     *
     * @return EventSeat[]
     */
    public function getAvailableSeatsForSelection()
    {
        if (!$this->hasSeatLayout()) {
            return [];
        }

        return EventSeat::find()
            ->where(['layout_id' => $this->seat_layout_id])
            ->andWhere(['is_blocked' => false, 'status' => EventSeat::STATUS_ACTIVE])
            ->andWhere(['not in', 'id',
                ContentEventRegistration::find()
                    ->select('seat_id')
                    ->where(['event_id' => $this->id])
                    ->andWhere(['not', ['seat_id' => null]])
                    ->andWhere(['not in', 'status', [
                        ContentEventRegistration::STATUS_CANCELLED,
                        ContentEventRegistration::STATUS_NO_SHOW
                    ]])
            ])
            ->all();
    }

    /**
     * Get registration questions as array
     *
     * @return array
     */
    public function getRegistrationQuestionsArray()
    {
        if (empty($this->registration_questions)) {
            return [];
        }

        try {
            return Json::decode($this->registration_questions);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set registration questions from array
     *
     * @param array $questions
     */
    public function setRegistrationQuestionsArray(array $questions)
    {
        $this->registration_questions = Json::encode($questions);
    }

    /**
     * Get total registration count
     *
     * @param bool $confirmedOnly
     * @return int
     */
    public function getRegistrationCount($confirmedOnly = true)
    {
        $query = ContentEventRegistration::find()
            ->where(['event_id' => $this->id]);

        if ($confirmedOnly) {
            $query->andWhere(['status' => [
                ContentEventRegistration::STATUS_CONFIRMED,
                ContentEventRegistration::STATUS_ATTENDED
            ]]);
        }

        return (int) $query->sum('quantity') ?: 0;
    }

    /**
     * Get remaining capacity
     *
     * @return int|null Null if unlimited
     */
    public function getRemainingCapacity()
    {
        if ($this->capacity === null) {
            return null;
        }

        $registered = $this->getRegistrationCount(true);
        return max(0, $this->capacity - $registered);
    }

    /**
     * Check if event is sold out
     *
     * @return bool
     */
    public function isSoldOut()
    {
        $remaining = $this->getRemainingCapacity();
        return $remaining !== null && $remaining <= 0;
    }

    /**
     * Check if registration is open
     *
     * @return bool
     */
    public function isRegistrationOpen()
    {
        // Check registration type
        if ($this->registration_type === self::REGISTRATION_DISABLED) {
            return false;
        }

        // Check event status
        if (in_array($this->event_status, [self::EVENT_STATUS_CANCELLED, self::EVENT_STATUS_COMPLETED])) {
            return false;
        }

        // Check if event has started
        if (strtotime($this->start_datetime) <= time()) {
            return false;
        }

        // Check registration deadline
        if ($this->registration_deadline && strtotime($this->registration_deadline) <= time()) {
            return false;
        }

        return true;
    }

    /**
     * Check if event is upcoming
     *
     * @return bool
     */
    public function isUpcoming()
    {
        return strtotime($this->start_datetime) > time()
            && $this->event_status === self::EVENT_STATUS_SCHEDULED;
    }

    /**
     * Check if event is ongoing
     *
     * @return bool
     */
    public function isOngoing()
    {
        $now = time();
        $start = strtotime($this->start_datetime);
        $end = $this->end_datetime ? strtotime($this->end_datetime) : $start + 3600;

        return $start <= $now && $now <= $end
            && $this->event_status === self::EVENT_STATUS_SCHEDULED;
    }

    /**
     * Check if event is past
     *
     * @return bool
     */
    public function isPast()
    {
        $end = $this->end_datetime ? strtotime($this->end_datetime) : strtotime($this->start_datetime);
        return $end < time();
    }

    /**
     * Check if attendee can see instructions
     *
     * @param ContentEventRegistration|null $registration
     * @return bool
     */
    public function canSeeInstructions($registration = null)
    {
        if (empty($this->attendee_instructions)) {
            return false;
        }

        if ($registration && $registration->status !== ContentEventRegistration::STATUS_CONFIRMED) {
            return false;
        }

        $now = time();
        $start = strtotime($this->start_datetime);

        switch ($this->instructions_reveal) {
            case self::REVEAL_IMMEDIATELY:
                return true;
            case self::REVEAL_24H_BEFORE:
                return ($start - $now) <= 86400;
            case self::REVEAL_1H_BEFORE:
                return ($start - $now) <= 3600;
            case self::REVEAL_ON_CHECKIN:
                return $registration && $registration->checked_in_at !== null;
            default:
                return false;
        }
    }

    /**
     * Get formatted location
     *
     * @return string
     */
    public function getFormattedLocation()
    {
        if ($this->is_online) {
            return T::t('Online Event') . ($this->online_platform ? ' (' . ucfirst($this->online_platform) . ')' : '');
        }

        $parts = array_filter([
            $this->location_name,
            $this->location_address,
            $this->location_city,
            $this->location_country,
        ]);

        return implode(', ', $parts) ?: T::t('Location TBA');
    }

    /**
     * Get formatted date range
     *
     * @param string $format
     * @return string
     */
    public function getFormattedDateRange($format = 'M j, Y g:i A')
    {
        $start = Yii::$app->formatter->asDatetime($this->start_datetime, 'php:' . $format);

        if ($this->end_datetime) {
            $startDate = date('Y-m-d', strtotime($this->start_datetime));
            $endDate = date('Y-m-d', strtotime($this->end_datetime));

            if ($startDate === $endDate) {
                // Same day
                $end = Yii::$app->formatter->asDatetime($this->end_datetime, 'php:g:i A');
                return $start . ' - ' . $end;
            } else {
                $end = Yii::$app->formatter->asDatetime($this->end_datetime, 'php:' . $format);
                return $start . ' - ' . $end;
            }
        }

        return $start;
    }

    /**
     * Get visibility options
     *
     * @return array
     */
    public static function getVisibilityOptions()
    {
        return [
            self::VISIBILITY_PUBLIC => T::t('Public'),
            self::VISIBILITY_UNLISTED => T::t('Unlisted'),
            self::VISIBILITY_PRIVATE => T::t('Private'),
        ];
    }

    /**
     * Get registration type options
     *
     * @return array
     */
    public static function getRegistrationTypeOptions()
    {
        return [
            self::REGISTRATION_OPEN => T::t('Open Registration'),
            self::REGISTRATION_APPROVAL => T::t('Requires Approval'),
            self::REGISTRATION_INVITE_ONLY => T::t('Invite Only'),
            self::REGISTRATION_DISABLED => T::t('Disabled'),
        ];
    }

    /**
     * Get event status options
     *
     * @return array
     */
    public static function getEventStatusOptions()
    {
        return [
            self::EVENT_STATUS_SCHEDULED => T::t('Scheduled'),
            self::EVENT_STATUS_POSTPONED => T::t('Postponed'),
            self::EVENT_STATUS_CANCELLED => T::t('Cancelled'),
            self::EVENT_STATUS_COMPLETED => T::t('Completed'),
        ];
    }

    /**
     * Get instructions reveal options
     *
     * @return array
     */
    public static function getInstructionsRevealOptions()
    {
        return [
            self::REVEAL_IMMEDIATELY => T::t('Immediately after registration'),
            self::REVEAL_24H_BEFORE => T::t('24 hours before event'),
            self::REVEAL_1H_BEFORE => T::t('1 hour before event'),
            self::REVEAL_ON_CHECKIN => T::t('After check-in'),
        ];
    }

    /**
     * Get online platform options
     *
     * @return array
     */
    public static function getOnlinePlatformOptions()
    {
        return [
            self::PLATFORM_ZOOM => 'Zoom',
            self::PLATFORM_MEET => 'Google Meet',
            self::PLATFORM_TEAMS => 'Microsoft Teams',
            self::PLATFORM_CUSTOM => T::t('Other'),
        ];
    }

    /**
     * Get event status badge class
     *
     * @return string
     */
    public function getEventStatusBadgeClass()
    {
        $classes = [
            self::EVENT_STATUS_SCHEDULED => 'bg-success',
            self::EVENT_STATUS_POSTPONED => 'bg-warning',
            self::EVENT_STATUS_CANCELLED => 'bg-danger',
            self::EVENT_STATUS_COMPLETED => 'bg-secondary',
        ];

        return $classes[$this->event_status] ?? 'bg-secondary';
    }

    /**
     * Get visibility label
     *
     * @return string
     */
    public function getVisibilityLabel()
    {
        $options = self::getVisibilityOptions();
        return $options[$this->visibility] ?? T::t('Unknown');
    }

    /**
     * Get event status label
     *
     * @return string
     */
    public function getEventStatusLabel()
    {
        $options = self::getEventStatusOptions();
        return $options[$this->event_status] ?? T::t('Unknown');
    }

    /**
     * Get registration type label
     *
     * @return string
     */
    public function getRegistrationTypeLabel()
    {
        $options = self::getRegistrationTypeOptions();
        return $options[$this->registration_type] ?? T::t('Unknown');
    }

    /**
     * Get instructions reveal label
     *
     * @return string
     */
    public function getInstructionsRevealLabel()
    {
        $options = self::getInstructionsRevealOptions();
        return $options[$this->instructions_reveal] ?? T::t('Unknown');
    }

    /**
     * Find event by content
     *
     * @param Content $content
     * @return static|null
     */
    public static function findByContent($content)
    {
        return static::findOne(['content_id' => $content->id]);
    }

    /**
     * Scope: Upcoming events
     *
     * @return \yii\db\ActiveQuery
     */
    public static function upcoming()
    {
        return static::find()
            ->where(['>', 'start_datetime', date('Y-m-d H:i:s')])
            ->andWhere(['event_status' => self::EVENT_STATUS_SCHEDULED])
            ->orderBy(['start_datetime' => SORT_ASC]);
    }

    /**
     * Scope: Past events
     *
     * @return \yii\db\ActiveQuery
     */
    public static function past()
    {
        return static::find()
            ->where(['<', 'start_datetime', date('Y-m-d H:i:s')])
            ->orderBy(['start_datetime' => SORT_DESC]);
    }

    /**
     * Scope: Public events
     *
     * @return \yii\db\ActiveQuery
     */
    public static function publicEvents()
    {
        return static::find()
            ->where(['visibility' => self::VISIBILITY_PUBLIC])
            ->andWhere(['event_status' => self::EVENT_STATUS_SCHEDULED]);
    }
}
