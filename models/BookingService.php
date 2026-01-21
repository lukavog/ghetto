<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\SluggableBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * BookingService model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $product_id
 * @property string $name
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $meta_keywords
 * @property int $duration
 * @property int $buffer_before
 * @property int $buffer_after
 * @property float $price
 * @property string $currency
 * @property string $price_type
 * @property float|null $min_price
 * @property int $max_participants
 * @property int $min_advance
 * @property int $max_advance
 * @property string $cancellation_policy
 * @property int $cancellation_hours
 * @property int $requires_confirmation
 * @property int $requires_payment
 * @property float|null $deposit_amount
 * @property string|null $color
 * @property string|null $image
 * @property string|null $location
 * @property string $location_type
 * @property string|null $online_meeting_url
 * @property string|null $notification_email
 * @property string|null $confirmation_message
 * @property string|null $reminder_hours
 * @property string|null $custom_questions
 * @property string|null $metadata
 * @property int $sort_order
 * @property int $is_featured
 * @property int $is_visible
 * @property int $status
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property Product $product
 * @property User $createdBy
 * @property User $updatedBy
 * @property BookingAvailability[] $availabilities
 * @property BookingException[] $exceptions
 * @property Booking[] $bookings
 */
class BookingService extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Price type constants
     */
    const PRICE_FIXED = 'fixed';
    const PRICE_HOURLY = 'hourly';
    const PRICE_FREE = 'free';
    const PRICE_DONATION = 'donation';

    /**
     * Location type constants
     */
    const LOCATION_PHYSICAL = 'physical';
    const LOCATION_ONLINE = 'online';
    const LOCATION_HYBRID = 'hybrid';

    /**
     * Cancellation policy constants
     */
    const CANCEL_FLEXIBLE = 'flexible';
    const CANCEL_MODERATE = 'moderate';
    const CANCEL_STRICT = 'strict';
    const CANCEL_NONE = 'none';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%booking_service}}';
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
                'updatedByAttribute' => 'updated_by',
            ],
            [
                'class' => SluggableBehavior::class,
                'attribute' => 'name',
                'slugAttribute' => 'slug',
                'ensureUnique' => true,
                'immutable' => true,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'duration'], 'required'],
            [['organization_id', 'product_id', 'duration', 'buffer_before', 'buffer_after', 'max_participants'], 'integer'],
            [['min_advance', 'max_advance', 'cancellation_hours', 'sort_order', 'status'], 'integer'],
            [['requires_confirmation', 'requires_payment', 'is_featured', 'is_visible'], 'integer'],
            [['created_by', 'updated_by', 'created_at', 'updated_at'], 'integer'],
            [['price', 'min_price', 'deposit_amount'], 'number', 'min' => 0],
            [['description', 'confirmation_message', 'meta_description'], 'string'],
            [['name', 'slug', 'notification_email', 'meta_title', 'meta_keywords'], 'string', 'max' => 255],
            [['short_description', 'location', 'online_meeting_url', 'image'], 'string', 'max' => 500],
            [['currency'], 'string', 'max' => 3],
            [['color'], 'string', 'max' => 7],
            [['reminder_hours', 'custom_questions', 'metadata'], 'safe'],
            [['price_type'], 'in', 'range' => array_keys(self::getPriceTypeOptions())],
            [['location_type'], 'in', 'range' => array_keys(self::getLocationTypeOptions())],
            [['cancellation_policy'], 'in', 'range' => array_keys(self::getCancellationPolicyOptions())],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['price'], 'default', 'value' => 0],
            [['currency'], 'default', 'value' => 'EUR'],
            [['price_type'], 'default', 'value' => self::PRICE_FIXED],
            [['location_type'], 'default', 'value' => self::LOCATION_PHYSICAL],
            [['cancellation_policy'], 'default', 'value' => self::CANCEL_FLEXIBLE],
            [['max_participants'], 'default', 'value' => 1],
            [['buffer_before', 'buffer_after', 'min_advance'], 'default', 'value' => 0],
            [['max_advance'], 'default', 'value' => 720],
            [['cancellation_hours'], 'default', 'value' => 24],
            [['requires_confirmation', 'requires_payment', 'is_featured'], 'default', 'value' => 0],
            [['is_visible'], 'default', 'value' => 1],
            [['sort_order'], 'default', 'value' => 0],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'organization_id']],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => Product::class, 'targetAttribute' => ['product_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'product_id' => T::t('Product'),
            'name' => T::t('Name'),
            'slug' => T::t('Slug'),
            'short_description' => T::t('Short Description'),
            'description' => T::t('Description'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'meta_keywords' => T::t('Meta Keywords'),
            'duration' => T::t('Duration (minutes)'),
            'buffer_before' => T::t('Buffer Before'),
            'buffer_after' => T::t('Buffer After'),
            'price' => T::t('Price'),
            'currency' => T::t('Currency'),
            'price_type' => T::t('Price Type'),
            'min_price' => T::t('Minimum Price'),
            'max_participants' => T::t('Max Participants'),
            'min_advance' => T::t('Min Advance (hours)'),
            'max_advance' => T::t('Max Advance (hours)'),
            'cancellation_policy' => T::t('Cancellation Policy'),
            'cancellation_hours' => T::t('Cancellation Hours'),
            'requires_confirmation' => T::t('Requires Confirmation'),
            'requires_payment' => T::t('Requires Payment'),
            'deposit_amount' => T::t('Deposit Amount'),
            'color' => T::t('Color'),
            'image' => T::t('Image'),
            'location' => T::t('Location'),
            'location_type' => T::t('Location Type'),
            'online_meeting_url' => T::t('Online Meeting URL'),
            'notification_email' => T::t('Notification Email'),
            'confirmation_message' => T::t('Confirmation Message'),
            'reminder_hours' => T::t('Reminder Hours'),
            'custom_questions' => T::t('Custom Questions'),
            'metadata' => T::t('Metadata'),
            'sort_order' => T::t('Sort Order'),
            'is_featured' => T::t('Featured'),
            'is_visible' => T::t('Visible'),
            'status' => T::t('Status'),
            'created_by' => T::t('Created By'),
            'updated_by' => T::t('Updated By'),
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
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAvailabilities()
    {
        return $this->hasMany(BookingAvailability::class, ['service_id' => 'id'])
            ->orderBy(['day_of_week' => SORT_ASC, 'start_time' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getExceptions()
    {
        return $this->hasMany(BookingException::class, ['service_id' => 'id'])
            ->orderBy(['date' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getBookings()
    {
        return $this->hasMany(Booking::class, ['service_id' => 'id'])
            ->orderBy(['date' => SORT_DESC, 'start_time' => SORT_DESC]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active services
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find visible services
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findVisible()
    {
        return self::findActive()->andWhere(['is_visible' => 1]);
    }

    /**
     * Find featured services
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findFeatured()
    {
        return self::findVisible()->andWhere(['is_featured' => 1]);
    }

    /**
     * Find by slug
     *
     * @param string $slug
     * @param int|null $organizationId
     * @return static|null
     */
    public static function findBySlug($slug, $organizationId = null)
    {
        return self::findVisible()
            ->andWhere(['slug' => $slug])
            ->andFilterWhere(['organization_id' => $organizationId])
            ->one();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if service is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if service is free
     *
     * @return bool
     */
    public function isFree()
    {
        return $this->price_type === self::PRICE_FREE || $this->price <= 0;
    }

    /**
     * Check if service is online
     *
     * @return bool
     */
    public function isOnline()
    {
        return in_array($this->location_type, [self::LOCATION_ONLINE, self::LOCATION_HYBRID]);
    }

    /**
     * Check if service is physical
     *
     * @return bool
     */
    public function isPhysical()
    {
        return in_array($this->location_type, [self::LOCATION_PHYSICAL, self::LOCATION_HYBRID]);
    }

    /**
     * Get total slot duration including buffers
     *
     * @return int
     */
    public function getTotalSlotDuration()
    {
        return $this->duration + $this->buffer_before + $this->buffer_after;
    }

    /**
     * Get formatted price
     *
     * @return string
     */
    public function getFormattedPrice()
    {
        if ($this->isFree()) {
            return T::t('Free');
        }

        $formatted = Yii::$app->formatter->asCurrency($this->price, $this->currency);

        if ($this->price_type === self::PRICE_HOURLY) {
            return strtr(T::t('{price}/hour'), ['{price}' => $formatted]);
        }

        return $formatted;
    }

    /**
     * Get formatted duration
     *
     * @return string
     */
    public function getFormattedDuration()
    {
        if ($this->duration >= 60) {
            $hours = floor($this->duration / 60);
            $minutes = $this->duration % 60;

            if ($minutes > 0) {
                return strtr(T::t('{hours}h {minutes}min'), [
                    '{hours}' => $hours,
                    '{minutes}' => $minutes,
                ]);
            }

            return strtr(T::t('{hours} hour(s)'), ['{hours}' => $hours]);
        }

        return strtr(T::t('{minutes} minutes'), ['{minutes}' => $this->duration]);
    }

    /**
     * Get reminder hours array
     *
     * @return array
     */
    public function getReminderHoursArray()
    {
        if (empty($this->reminder_hours)) {
            return [24];
        }

        if (is_string($this->reminder_hours)) {
            $decoded = Json::decode($this->reminder_hours);
            return is_array($decoded) ? $decoded : [24];
        }

        return is_array($this->reminder_hours) ? $this->reminder_hours : [24];
    }

    /**
     * Get custom questions array
     *
     * @return array
     */
    public function getCustomQuestionsArray()
    {
        if (empty($this->custom_questions)) {
            return [];
        }

        if (is_string($this->custom_questions)) {
            $decoded = Json::decode($this->custom_questions);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->custom_questions) ? $this->custom_questions : [];
    }

    /**
     * Get metadata array
     *
     * @return array
     */
    public function getMetadataArray()
    {
        if (empty($this->metadata)) {
            return [];
        }

        if (is_string($this->metadata)) {
            $decoded = Json::decode($this->metadata);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->metadata) ? $this->metadata : [];
    }

    /**
     * Check if date/time can be booked
     *
     * @param string $date Date in Y-m-d format
     * @param string $time Time in H:i format
     * @param int $participants Number of participants
     * @return array ['available' => bool, 'message' => string]
     */
    public function checkAvailability($date, $time, $participants = 1)
    {
        // Check if service is active
        if (!$this->isActive()) {
            return ['available' => false, 'message' => T::t('This service is not available.')];
        }

        // Check advance booking limits
        $bookingTime = strtotime("$date $time");
        $now = time();
        $hoursUntilBooking = ($bookingTime - $now) / 3600;

        if ($hoursUntilBooking < $this->min_advance) {
            return ['available' => false, 'message' => strtr(T::t('Bookings must be made at least {hours} hours in advance.'), ['{hours}' => $this->min_advance])];
        }

        if ($hoursUntilBooking > $this->max_advance) {
            return ['available' => false, 'message' => strtr(T::t('Bookings cannot be made more than {hours} hours in advance.'), ['{hours}' => $this->max_advance])];
        }

        // Check capacity
        if ($participants > $this->max_participants) {
            return ['available' => false, 'message' => strtr(T::t('Maximum {max} participants allowed.'), ['{max}' => $this->max_participants])];
        }

        // Check for exceptions on this date
        $exception = BookingException::find()
            ->where(['date' => $date])
            ->andWhere([
                'or',
                ['service_id' => $this->id],
                ['and', ['service_id' => null], ['organization_id' => $this->organization_id]],
            ])
            ->one();

        if ($exception && $exception->type === 'closed') {
            $message = $exception->reason ?: T::t('This date is not available.');
            return ['available' => false, 'message' => $message];
        }

        // Check regular availability
        $dayOfWeek = date('w', strtotime($date));
        $availability = BookingAvailability::find()
            ->where(['service_id' => $this->id])
            ->andWhere(['day_of_week' => $dayOfWeek])
            ->andWhere(['is_active' => 1])
            ->andWhere(['<=', 'start_time', $time])
            ->andWhere(['>=', 'end_time', date('H:i', strtotime($time) + $this->duration * 60)])
            ->one();

        if (!$availability && !($exception && $exception->type === 'special')) {
            return ['available' => false, 'message' => T::t('This time slot is not available.')];
        }

        // Check existing bookings
        $existingCount = Booking::find()
            ->where(['service_id' => $this->id])
            ->andWhere(['date' => $date])
            ->andWhere(['start_time' => $time])
            ->andWhere(['not in', 'status', ['canceled', 'rescheduled']])
            ->sum('participants') ?? 0;

        $maxCapacity = $availability ? ($availability->max_participants ?? $this->max_participants) : $this->max_participants;

        if (($existingCount + $participants) > $maxCapacity) {
            return ['available' => false, 'message' => T::t('This time slot is fully booked.')];
        }

        return ['available' => true, 'message' => T::t('Available')];
    }

    /**
     * Get available time slots for a date
     *
     * @param string $date Date in Y-m-d format
     * @param int $participants Number of participants
     * @return array
     */
    public function getAvailableSlots($date, $participants = 1)
    {
        $slots = [];
        $dayOfWeek = date('w', strtotime($date));

        // Check for exceptions
        $exception = BookingException::find()
            ->where(['date' => $date])
            ->andWhere([
                'or',
                ['service_id' => $this->id],
                ['and', ['service_id' => null], ['organization_id' => $this->organization_id]],
            ])
            ->one();

        if ($exception && $exception->type === 'closed' && $exception->all_day) {
            return $slots;
        }

        // Get availability for this day
        $availabilities = BookingAvailability::find()
            ->where(['service_id' => $this->id])
            ->andWhere(['day_of_week' => $dayOfWeek])
            ->andWhere(['is_active' => 1])
            ->all();

        if ($exception && $exception->type === 'modified' && $exception->start_time && $exception->end_time) {
            $availabilities = [[
                'start_time' => $exception->start_time,
                'end_time' => $exception->end_time,
                'max_participants' => $exception->max_participants ?? $this->max_participants,
            ]];
        }

        foreach ($availabilities as $avail) {
            $startTime = is_object($avail) ? $avail->start_time : $avail['start_time'];
            $endTime = is_object($avail) ? $avail->end_time : $avail['end_time'];
            $maxCap = is_object($avail) ? ($avail->max_participants ?? $this->max_participants) : ($avail['max_participants'] ?? $this->max_participants);

            $currentTime = strtotime($startTime);
            $endTimeTs = strtotime($endTime);
            $slotDuration = $this->getTotalSlotDuration() * 60;

            while ($currentTime + ($this->duration * 60) <= $endTimeTs) {
                $timeStr = date('H:i', $currentTime);
                $result = $this->checkAvailability($date, $timeStr, $participants);

                if ($result['available']) {
                    $slots[] = [
                        'time' => $timeStr,
                        'formatted' => date('g:i A', $currentTime),
                        'available' => true,
                    ];
                }

                $currentTime += $slotDuration;
            }
        }

        return $slots;
    }

    /**
     * Calculate price for booking
     *
     * @param int $participants
     * @param float|null $donationAmount For donation price type
     * @return float
     */
    public function calculatePrice($participants = 1, $donationAmount = null)
    {
        if ($this->isFree()) {
            return 0;
        }

        if ($this->price_type === self::PRICE_DONATION) {
            $amount = max($donationAmount ?? 0, $this->min_price ?? 0);
            return $amount * $participants;
        }

        if ($this->price_type === self::PRICE_HOURLY) {
            $hours = $this->duration / 60;
            return $this->price * $hours * $participants;
        }

        return $this->price * $participants;
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get price type label
     *
     * @return string
     */
    public function getPriceTypeLabel()
    {
        $types = self::getPriceTypeOptions();
        return $types[$this->price_type] ?? $this->price_type;
    }

    /**
     * Get location type label
     *
     * @return string
     */
    public function getLocationTypeLabel()
    {
        $types = self::getLocationTypeOptions();
        return $types[$this->location_type] ?? $this->location_type;
    }

    /**
     * Get cancellation policy label
     *
     * @return string
     */
    public function getCancellationPolicyLabel()
    {
        $policies = self::getCancellationPolicyOptions();
        return $policies[$this->cancellation_policy] ?? $this->cancellation_policy;
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_DELETED => 'bg-danger',
            self::STATUS_INACTIVE => 'bg-secondary',
            self::STATUS_ACTIVE => 'bg-success',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_INACTIVE => T::t('Inactive'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get price type options
     *
     * @return array
     */
    public static function getPriceTypeOptions()
    {
        return [
            self::PRICE_FIXED => T::t('Fixed'),
            self::PRICE_HOURLY => T::t('Hourly'),
            self::PRICE_FREE => T::t('Free'),
            self::PRICE_DONATION => T::t('Donation'),
        ];
    }

    /**
     * Get location type options
     *
     * @return array
     */
    public static function getLocationTypeOptions()
    {
        return [
            self::LOCATION_PHYSICAL => T::t('Physical'),
            self::LOCATION_ONLINE => T::t('Online'),
            self::LOCATION_HYBRID => T::t('Hybrid'),
        ];
    }

    /**
     * Get cancellation policy options
     *
     * @return array
     */
    public static function getCancellationPolicyOptions()
    {
        return [
            self::CANCEL_FLEXIBLE => T::t('Flexible'),
            self::CANCEL_MODERATE => T::t('Moderate'),
            self::CANCEL_STRICT => T::t('Strict'),
            self::CANCEL_NONE => T::t('No cancellation'),
        ];
    }

    /**
     * Get dropdown list
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getDropdownList($organizationId = null)
    {
        return self::findActive()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->select(['name', 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->indexBy('id')
            ->column();
    }
}
