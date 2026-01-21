<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * ContentEventTicket model for event ticket types
 *
 * @property int $id
 * @property int $event_id
 * @property string $name
 * @property string|null $description
 * @property string $type
 * @property float|null $price
 * @property string $currency
 * @property float|null $min_donation
 * @property string|null $exchange_description
 * @property int|null $quantity_total
 * @property int $quantity_sold
 * @property int $per_order_min
 * @property int|null $per_order_max
 * @property string|null $available_from
 * @property string|null $available_until
 * @property int $requires_approval
 * @property string $visibility
 * @property string|null $invite_code
 * @property int|null $seat_category_id
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property ContentEvent $event
 * @property EventSeatCategory $seatCategory
 * @property ContentEventRegistration[] $registrations
 */
class ContentEventTicket extends ActiveRecord
{
    /**
     * Type constants
     */
    const TYPE_FREE = 'free';
    const TYPE_FIXED = 'fixed';
    const TYPE_DONATION = 'donation';
    const TYPE_EXCHANGE = 'exchange';

    /**
     * Visibility constants
     */
    const VISIBILITY_VISIBLE = 'visible';
    const VISIBILITY_HIDDEN = 'hidden';
    const VISIBILITY_INVITE_ONLY = 'invite_only';

    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 9;
    const STATUS_ACTIVE = 10;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content_event_ticket}}';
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
            [['event_id', 'name', 'type'], 'required'],
            [['event_id', 'quantity_total', 'quantity_sold', 'per_order_min', 'per_order_max', 'requires_approval', 'sort_order', 'status', 'seat_category_id', 'created_at', 'updated_at'], 'integer'],
            [['description', 'exchange_description'], 'string'],
            [['price', 'min_donation'], 'number', 'min' => 0],
            [['available_from', 'available_until'], 'safe'],
            [['name'], 'string', 'max' => 100],
            [['currency'], 'string', 'max' => 3],
            [['invite_code'], 'string', 'max' => 50],
            ['type', 'in', 'range' => [self::TYPE_FREE, self::TYPE_FIXED, self::TYPE_DONATION, self::TYPE_EXCHANGE]],
            ['visibility', 'in', 'range' => [self::VISIBILITY_VISIBLE, self::VISIBILITY_HIDDEN, self::VISIBILITY_INVITE_ONLY]],
            ['type', 'default', 'value' => self::TYPE_FREE],
            ['visibility', 'default', 'value' => self::VISIBILITY_VISIBLE],
            ['currency', 'default', 'value' => 'EUR'],
            ['quantity_sold', 'default', 'value' => 0],
            ['per_order_min', 'default', 'value' => 1],
            ['requires_approval', 'default', 'value' => 0],
            ['sort_order', 'default', 'value' => 0],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContentEvent::class, 'targetAttribute' => ['event_id' => 'id']],
            [['seat_category_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSeatCategory::class, 'targetAttribute' => ['seat_category_id' => 'id']],
            // Conditional validation
            ['price', 'required', 'when' => function ($model) {
                return $model->type === self::TYPE_FIXED;
            }, 'whenClient' => "function (attribute, value) {
                return $('#type').val() == 'fixed';
            }"],
            ['exchange_description', 'required', 'when' => function ($model) {
                return $model->type === self::TYPE_EXCHANGE;
            }, 'whenClient' => "function (attribute, value) {
                return $('#type').val() == 'exchange';
            }"],
            ['invite_code', 'required', 'when' => function ($model) {
                return $model->visibility === self::VISIBILITY_INVITE_ONLY;
            }],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'event_id' => T::t('Event'),
            'name' => T::t('Ticket Name'),
            'description' => T::t('Description'),
            'type' => T::t('Pricing Type'),
            'price' => T::t('Price'),
            'currency' => T::t('Currency'),
            'min_donation' => T::t('Minimum Donation'),
            'exchange_description' => T::t('Exchange Description'),
            'quantity_total' => T::t('Total Quantity'),
            'quantity_sold' => T::t('Sold'),
            'per_order_min' => T::t('Min per Order'),
            'per_order_max' => T::t('Max per Order'),
            'available_from' => T::t('Available From'),
            'available_until' => T::t('Available Until'),
            'requires_approval' => T::t('Requires Approval'),
            'visibility' => T::t('Visibility'),
            'invite_code' => T::t('Invite Code'),
            'seat_category_id' => T::t('Seat Category'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * Gets query for [[Event]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEvent()
    {
        return $this->hasOne(ContentEvent::class, ['id' => 'event_id']);
    }

    /**
     * Gets query for [[Registrations]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRegistrations()
    {
        return $this->hasMany(ContentEventRegistration::class, ['ticket_id' => 'id']);
    }

    /**
     * Gets query for [[SeatCategory]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeatCategory()
    {
        return $this->hasOne(EventSeatCategory::class, ['id' => 'seat_category_id']);
    }

    /**
     * Check if ticket has seat category restriction
     *
     * @return bool
     */
    public function hasSeatCategory()
    {
        return $this->seat_category_id !== null;
    }

    /**
     * Get available seats for this ticket type
     *
     * @param int $eventId
     * @return EventSeat[]|null Null if no seat restriction
     */
    public function getAvailableSeats($eventId)
    {
        if (!$this->seat_category_id) {
            return null; // No seat restriction, all seats available
        }

        $event = ContentEvent::findOne($eventId);
        if (!$event || !$event->seat_layout_id) {
            return null;
        }

        return EventSeat::find()
            ->where([
                'layout_id' => $event->seat_layout_id,
                'category_id' => $this->seat_category_id,
                'is_blocked' => false,
                'status' => EventSeat::STATUS_ACTIVE,
            ])
            ->andWhere(['not in', 'id',
                ContentEventRegistration::find()
                    ->select('seat_id')
                    ->where(['event_id' => $eventId])
                    ->andWhere(['not', ['seat_id' => null]])
                    ->andWhere(['not in', 'status', [
                        ContentEventRegistration::STATUS_CANCELLED,
                        ContentEventRegistration::STATUS_NO_SHOW
                    ]])
            ])
            ->all();
    }

    /**
     * Get remaining quantity
     *
     * @return int|null Null if unlimited
     */
    public function getRemainingQuantity()
    {
        if ($this->quantity_total === null) {
            return null;
        }

        return max(0, $this->quantity_total - $this->quantity_sold);
    }

    /**
     * Check if ticket is sold out
     *
     * @return bool
     */
    public function isSoldOut()
    {
        $remaining = $this->getRemainingQuantity();
        return $remaining !== null && $remaining <= 0;
    }

    /**
     * Check if ticket is currently available
     *
     * @return bool
     */
    public function isAvailable()
    {
        // Check status
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        // Check visibility
        if ($this->visibility === self::VISIBILITY_HIDDEN) {
            return false;
        }

        // Check sold out
        if ($this->isSoldOut()) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        // Check available_from
        if ($this->available_from && $this->available_from > $now) {
            return false;
        }

        // Check available_until
        if ($this->available_until && $this->available_until < $now) {
            return false;
        }

        return true;
    }

    /**
     * Check if ticket is accessible with invite code
     *
     * @param string|null $code
     * @return bool
     */
    public function isAccessibleWithCode($code = null)
    {
        if ($this->visibility !== self::VISIBILITY_INVITE_ONLY) {
            return true;
        }

        return $code !== null && $this->invite_code === $code;
    }

    /**
     * Get formatted price
     *
     * @return string
     */
    public function getFormattedPrice()
    {
        switch ($this->type) {
            case self::TYPE_FREE:
                return T::t('Free');

            case self::TYPE_FIXED:
                return Yii::$app->formatter->asCurrency($this->price, $this->currency);

            case self::TYPE_DONATION:
                if ($this->min_donation > 0) {
                    return T::t('Donation (min {amount})', [
                        'amount' => Yii::$app->formatter->asCurrency($this->min_donation, $this->currency)
                    ]);
                }
                return T::t('Pay what you wish');

            case self::TYPE_EXCHANGE:
                return T::t('Energy Exchange');

            default:
                return T::t('Contact organizer');
        }
    }

    /**
     * Get availability label
     *
     * @return string
     */
    public function getAvailabilityLabel()
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return T::t('Unavailable');
        }

        if ($this->isSoldOut()) {
            return T::t('Sold Out');
        }

        $remaining = $this->getRemainingQuantity();
        if ($remaining !== null && $remaining <= 5) {
            return T::t('Only {n} left!', ['n' => $remaining]);
        }

        $now = date('Y-m-d H:i:s');

        if ($this->available_from && $this->available_from > $now) {
            return T::t('Available from {date}', [
                'date' => Yii::$app->formatter->asDatetime($this->available_from, 'medium')
            ]);
        }

        if ($this->available_until && $this->available_until < $now) {
            return T::t('Sales ended');
        }

        return T::t('Available');
    }

    /**
     * Increment sold count
     *
     * @param int $quantity
     * @return bool
     */
    public function incrementSold($quantity = 1)
    {
        $this->quantity_sold = $this->quantity_sold + $quantity;
        return $this->updateAttributes(['quantity_sold']);
    }

    /**
     * Decrement sold count
     *
     * @param int $quantity
     * @return bool
     */
    public function decrementSold($quantity = 1)
    {
        $this->quantity_sold = max(0, $this->quantity_sold - $quantity);
        return $this->updateAttributes(['quantity_sold']);
    }

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_FREE => T::t('Free'),
            self::TYPE_FIXED => T::t('Fixed Price'),
            self::TYPE_DONATION => T::t('Donation'),
            self::TYPE_EXCHANGE => T::t('Energy Exchange'),
        ];
    }

    /**
     * Get visibility options
     *
     * @return array
     */
    public static function getVisibilityOptions()
    {
        return [
            self::VISIBILITY_VISIBLE => T::t('Visible'),
            self::VISIBILITY_HIDDEN => T::t('Hidden'),
            self::VISIBILITY_INVITE_ONLY => T::t('Invite Only'),
        ];
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_INACTIVE => T::t('Inactive'),
            self::STATUS_DELETED => T::t('Deleted'),
        ];
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $options = self::getTypeOptions();
        return $options[$this->type] ?? T::t('Unknown');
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
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $options = self::getStatusOptions();
        return $options[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get type badge class
     *
     * @return string
     */
    public function getTypeBadgeClass()
    {
        $classes = [
            self::TYPE_FREE => 'bg-success',
            self::TYPE_FIXED => 'bg-primary',
            self::TYPE_DONATION => 'bg-info',
            self::TYPE_EXCHANGE => 'bg-warning',
        ];

        return $classes[$this->type] ?? 'bg-secondary';
    }

    /**
     * Scope: Active tickets
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }
}
