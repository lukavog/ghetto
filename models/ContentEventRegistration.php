<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ContentEventRegistration model for event registrations
 *
 * @property int $id
 * @property int $event_id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property string|null $guest_name
 * @property string|null $guest_email
 * @property string|null $guest_phone
 * @property int $quantity
 * @property string $status
 * @property string $payment_status
 * @property string|null $payment_method
 * @property string|null $payment_reference
 * @property float|null $amount_paid
 * @property string $currency
 * @property string|null $custom_answers
 * @property int|null $seat_id
 * @property string|null $confirmation_token
 * @property int|null $confirmation_sent_at
 * @property int|null $confirmed_at
 * @property string|null $check_in_token
 * @property int|null $checked_in_at
 * @property int|null $checked_in_by
 * @property string|null $notes
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $cancelled_at
 * @property string|null $cancellation_reason
 *
 * @property ContentEvent $event
 * @property ContentEventTicket $ticket
 * @property User $user
 * @property User $checkedInBy
 * @property EventSeat $seat
 */
class ContentEventRegistration extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_WAITLIST = 'waitlist';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_ATTENDED = 'attended';
    const STATUS_NO_SHOW = 'no_show';

    /**
     * Payment status constants
     */
    const PAYMENT_NA = 'na';
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_REFUNDED = 'refunded';
    const PAYMENT_FAILED = 'failed';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content_event_registration}}';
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
            [['event_id', 'ticket_id'], 'required'],
            [['event_id', 'ticket_id', 'user_id', 'quantity', 'seat_id', 'confirmation_sent_at', 'confirmed_at', 'checked_in_at', 'checked_in_by', 'created_at', 'updated_at', 'cancelled_at'], 'integer'],
            [['amount_paid'], 'number', 'min' => 0],
            [['custom_answers', 'notes', 'cancellation_reason'], 'string'],
            [['guest_name', 'payment_method'], 'string', 'max' => 100],
            [['guest_email', 'payment_reference'], 'string', 'max' => 255],
            [['guest_phone'], 'string', 'max' => 50],
            [['currency'], 'string', 'max' => 3],
            [['confirmation_token'], 'string', 'max' => 64],
            [['check_in_token'], 'string', 'max' => 32],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent'], 'string', 'max' => 255],
            ['status', 'in', 'range' => [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_WAITLIST, self::STATUS_CANCELLED, self::STATUS_ATTENDED, self::STATUS_NO_SHOW]],
            ['payment_status', 'in', 'range' => [self::PAYMENT_NA, self::PAYMENT_PENDING, self::PAYMENT_PAID, self::PAYMENT_REFUNDED, self::PAYMENT_FAILED]],
            ['status', 'default', 'value' => self::STATUS_PENDING],
            ['payment_status', 'default', 'value' => self::PAYMENT_NA],
            ['quantity', 'default', 'value' => 1],
            ['currency', 'default', 'value' => 'EUR'],
            [['confirmation_token', 'check_in_token'], 'unique'],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContentEvent::class, 'targetAttribute' => ['event_id' => 'id']],
            [['ticket_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContentEventTicket::class, 'targetAttribute' => ['ticket_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['seat_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSeat::class, 'targetAttribute' => ['seat_id' => 'id']],
            [['guest_email'], 'email'],
            // Guest info required if no user
            ['guest_name', 'required', 'when' => function ($model) {
                return empty($model->user_id);
            }, 'message' => T::t('Name is required for guest registration.')],
            ['guest_email', 'required', 'when' => function ($model) {
                return empty($model->user_id);
            }, 'message' => T::t('Email is required for guest registration.')],
            [['custom_answers'], 'validateJson'],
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
            'event_id' => T::t('Event'),
            'ticket_id' => T::t('Ticket'),
            'user_id' => T::t('User'),
            'guest_name' => T::t('Name'),
            'guest_email' => T::t('Email'),
            'guest_phone' => T::t('Phone'),
            'quantity' => T::t('Quantity'),
            'status' => T::t('Status'),
            'payment_status' => T::t('Payment Status'),
            'payment_method' => T::t('Payment Method'),
            'payment_reference' => T::t('Payment Reference'),
            'amount_paid' => T::t('Amount Paid'),
            'currency' => T::t('Currency'),
            'custom_answers' => T::t('Additional Information'),
            'confirmation_token' => T::t('Confirmation Token'),
            'confirmation_sent_at' => T::t('Confirmation Sent'),
            'confirmed_at' => T::t('Confirmed At'),
            'check_in_token' => T::t('Check-in Token'),
            'checked_in_at' => T::t('Checked In At'),
            'checked_in_by' => T::t('Checked In By'),
            'notes' => T::t('Notes'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
            'created_at' => T::t('Registered At'),
            'updated_at' => T::t('Updated At'),
            'cancelled_at' => T::t('Cancelled At'),
            'cancellation_reason' => T::t('Cancellation Reason'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($insert) {
            // Generate tokens
            if (empty($this->confirmation_token)) {
                $this->confirmation_token = Yii::$app->security->generateRandomString(64);
            }
            if (empty($this->check_in_token)) {
                $this->check_in_token = Yii::$app->security->generateRandomString(32);
            }

            // Capture IP and user agent
            if (!Yii::$app instanceof \yii\console\Application) {
                if (empty($this->ip_address)) {
                    $this->ip_address = Yii::$app->request->userIP;
                }
                if (empty($this->user_agent)) {
                    $this->user_agent = substr(Yii::$app->request->userAgent, 0, 255);
                }
            }
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // Update ticket sold count on confirmation
        if (isset($changedAttributes['status'])) {
            $oldStatus = $changedAttributes['status'];
            $newStatus = $this->status;

            $confirmedStatuses = [self::STATUS_CONFIRMED, self::STATUS_ATTENDED];

            $wasConfirmed = in_array($oldStatus, $confirmedStatuses);
            $isConfirmed = in_array($newStatus, $confirmedStatuses);

            if (!$wasConfirmed && $isConfirmed) {
                // Newly confirmed
                $this->ticket->incrementSold($this->quantity);
            } elseif ($wasConfirmed && !$isConfirmed) {
                // Unconfirmed (cancelled, etc.)
                $this->ticket->decrementSold($this->quantity);
            }
        } elseif ($insert && in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_ATTENDED])) {
            // New confirmed registration
            $this->ticket->incrementSold($this->quantity);
        }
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
     * Gets query for [[Ticket]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTicket()
    {
        return $this->hasOne(ContentEventTicket::class, ['id' => 'ticket_id']);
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
     * Gets query for [[CheckedInBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCheckedInBy()
    {
        return $this->hasOne(User::class, ['id' => 'checked_in_by']);
    }

    /**
     * Gets query for [[Seat]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeat()
    {
        return $this->hasOne(EventSeat::class, ['id' => 'seat_id']);
    }

    /**
     * Get attendee name (user or guest)
     *
     * @return string
     */
    public function getAttendeeName()
    {
        if ($this->user) {
            return $this->user->username;
        }

        return $this->guest_name ?: T::t('Unknown');
    }

    /**
     * Get attendee email (user or guest)
     *
     * @return string
     */
    public function getAttendeeEmail()
    {
        if ($this->user) {
            return $this->user->email;
        }

        return $this->guest_email ?: '';
    }

    /**
     * Get custom answers as array
     *
     * @return array
     */
    public function getCustomAnswersArray()
    {
        if (empty($this->custom_answers)) {
            return [];
        }

        try {
            return Json::decode($this->custom_answers);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set custom answers from array
     *
     * @param array $answers
     */
    public function setCustomAnswersArray(array $answers)
    {
        $this->custom_answers = Json::encode($answers);
    }

    /**
     * Confirm registration
     *
     * @return bool
     */
    public function confirm()
    {
        $this->status = self::STATUS_CONFIRMED;
        $this->confirmed_at = time();
        return $this->save(false);
    }

    /**
     * Cancel registration
     *
     * @param string|null $reason
     * @return bool
     */
    public function cancel($reason = null)
    {
        $this->status = self::STATUS_CANCELLED;
        $this->cancelled_at = time();
        if ($reason) {
            $this->cancellation_reason = $reason;
        }
        return $this->save(false);
    }

    /**
     * Add to waitlist
     *
     * @return bool
     */
    public function addToWaitlist()
    {
        $this->status = self::STATUS_WAITLIST;
        return $this->save(false);
    }

    /**
     * Check in attendee
     *
     * @param int|null $staffId
     * @return bool
     */
    public function checkIn($staffId = null)
    {
        $this->status = self::STATUS_ATTENDED;
        $this->checked_in_at = time();
        if ($staffId) {
            $this->checked_in_by = $staffId;
        } elseif (!Yii::$app->user->isGuest) {
            $this->checked_in_by = Yii::$app->user->id;
        }
        return $this->save(false);
    }

    /**
     * Mark as no-show
     *
     * @return bool
     */
    public function markNoShow()
    {
        $this->status = self::STATUS_NO_SHOW;
        return $this->save(false);
    }

    /**
     * Check if registration is confirmed
     *
     * @return bool
     */
    public function isConfirmed()
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_ATTENDED]);
    }

    /**
     * Check if registration is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if registration is cancelled
     *
     * @return bool
     */
    public function isCancelled()
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Check if registration can be cancelled
     *
     * @return bool
     */
    public function canBeCancelled()
    {
        // Cannot cancel if already cancelled or attended
        if (in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_ATTENDED, self::STATUS_NO_SHOW])) {
            return false;
        }

        // Cannot cancel if event has started
        if ($this->event && strtotime($this->event->start_datetime) <= time()) {
            return false;
        }

        return true;
    }

    /**
     * Get confirmation URL
     *
     * @param bool $absolute
     * @return string
     */
    public function getConfirmationUrl($absolute = true)
    {
        $params = ['/event/confirm', 'token' => $this->confirmation_token];

        return $absolute
            ? Yii::$app->urlManager->createAbsoluteUrl($params)
            : Yii::$app->urlManager->createUrl($params);
    }

    /**
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_CONFIRMED => T::t('Confirmed'),
            self::STATUS_WAITLIST => T::t('Waitlist'),
            self::STATUS_CANCELLED => T::t('Cancelled'),
            self::STATUS_ATTENDED => T::t('Attended'),
            self::STATUS_NO_SHOW => T::t('No Show'),
        ];
    }

    /**
     * Get payment status options
     *
     * @return array
     */
    public static function getPaymentStatusOptions()
    {
        return [
            self::PAYMENT_NA => T::t('N/A'),
            self::PAYMENT_PENDING => T::t('Pending'),
            self::PAYMENT_PAID => T::t('Paid'),
            self::PAYMENT_REFUNDED => T::t('Refunded'),
            self::PAYMENT_FAILED => T::t('Failed'),
        ];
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
     * Get payment status label
     *
     * @return string
     */
    public function getPaymentStatusLabel()
    {
        $options = self::getPaymentStatusOptions();
        return $options[$this->payment_status] ?? T::t('Unknown');
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_PENDING => 'bg-warning',
            self::STATUS_CONFIRMED => 'bg-success',
            self::STATUS_WAITLIST => 'bg-info',
            self::STATUS_CANCELLED => 'bg-danger',
            self::STATUS_ATTENDED => 'bg-primary',
            self::STATUS_NO_SHOW => 'bg-secondary',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get payment status badge class
     *
     * @return string
     */
    public function getPaymentStatusBadgeClass()
    {
        $classes = [
            self::PAYMENT_NA => 'bg-secondary',
            self::PAYMENT_PENDING => 'bg-warning',
            self::PAYMENT_PAID => 'bg-success',
            self::PAYMENT_REFUNDED => 'bg-info',
            self::PAYMENT_FAILED => 'bg-danger',
        ];

        return $classes[$this->payment_status] ?? 'bg-secondary';
    }

    /**
     * Find by confirmation token
     *
     * @param string $token
     * @return static|null
     */
    public static function findByConfirmationToken($token)
    {
        if (empty($token)) {
            return null;
        }

        return static::findOne(['confirmation_token' => $token]);
    }

    /**
     * Find by check-in token
     *
     * @param string $token
     * @return static|null
     */
    public static function findByCheckInToken($token)
    {
        if (empty($token)) {
            return null;
        }

        return static::findOne(['check_in_token' => $token]);
    }

    /**
     * Scope: For event
     *
     * @param int $eventId
     * @return \yii\db\ActiveQuery
     */
    public static function forEvent($eventId)
    {
        return static::find()->where(['event_id' => $eventId]);
    }

    /**
     * Scope: Confirmed
     *
     * @return \yii\db\ActiveQuery
     */
    public static function confirmed()
    {
        return static::find()->where(['status' => [self::STATUS_CONFIRMED, self::STATUS_ATTENDED]]);
    }

    /**
     * Scope: Pending
     *
     * @return \yii\db\ActiveQuery
     */
    public static function pending()
    {
        return static::find()->where(['status' => self::STATUS_PENDING]);
    }
}
