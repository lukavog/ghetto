<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * Booking model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int $service_id
 * @property string $booking_number
 * @property int|null $user_id
 * @property string $customer_email
 * @property string $customer_name
 * @property string|null $customer_phone
 * @property string|null $customer_notes
 * @property string|null $custom_answers
 * @property string $date
 * @property string $start_time
 * @property string $end_time
 * @property int $duration
 * @property int $participants
 * @property float $price
 * @property string $currency
 * @property string $payment_status
 * @property string|null $payment_method
 * @property int|null $transaction_id
 * @property float|null $deposit_paid
 * @property string $status
 * @property string|null $confirmation_token
 * @property int|null $confirmed_at
 * @property int|null $canceled_at
 * @property string|null $cancel_reason
 * @property string|null $canceled_by
 * @property float|null $refund_amount
 * @property int|null $completed_at
 * @property int|null $check_in_at
 * @property string|null $check_in_token
 * @property string|null $admin_notes
 * @property string|null $location
 * @property string|null $online_meeting_url
 * @property int|null $reminder_sent_at
 * @property int|null $feedback_sent_at
 * @property int|null $rating
 * @property string|null $feedback
 * @property int|null $original_booking_id
 * @property int|null $rescheduled_to_id
 * @property int $ics_generated
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $metadata
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property BookingService $service
 * @property User $user
 * @property PaymentTransaction $transaction
 * @property Booking $originalBooking
 * @property Booking $rescheduledTo
 */
class Booking extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CANCELED = 'canceled';
    const STATUS_COMPLETED = 'completed';
    const STATUS_NO_SHOW = 'no_show';
    const STATUS_RESCHEDULED = 'rescheduled';

    /**
     * Payment status constants
     */
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_PARTIALLY_PAID = 'partially_paid';
    const PAYMENT_REFUNDED = 'refunded';
    const PAYMENT_FREE = 'free';

    /**
     * Canceled by constants
     */
    const CANCELED_BY_CUSTOMER = 'customer';
    const CANCELED_BY_ADMIN = 'admin';
    const CANCELED_BY_SYSTEM = 'system';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%booking}}';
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
            [['service_id', 'customer_email', 'customer_name', 'date', 'start_time', 'end_time', 'duration'], 'required'],
            [['organization_id', 'service_id', 'user_id', 'duration', 'participants', 'transaction_id'], 'integer'],
            [['confirmed_at', 'canceled_at', 'completed_at', 'check_in_at', 'reminder_sent_at', 'feedback_sent_at'], 'integer'],
            [['original_booking_id', 'rescheduled_to_id', 'ics_generated', 'created_at', 'updated_at'], 'integer'],
            [['rating'], 'integer', 'min' => 1, 'max' => 5],
            [['price', 'deposit_paid', 'refund_amount'], 'number', 'min' => 0],
            [['customer_notes', 'admin_notes', 'feedback'], 'string'],
            [['date'], 'safe'],
            [['start_time', 'end_time'], 'string'],
            [['booking_number', 'customer_email', 'customer_name'], 'string', 'max' => 255],
            [['customer_phone', 'payment_method'], 'string', 'max' => 50],
            [['location', 'online_meeting_url', 'cancel_reason'], 'string', 'max' => 500],
            [['confirmation_token', 'check_in_token'], 'string', 'max' => 64],
            [['currency'], 'string', 'max' => 3],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent'], 'string', 'max' => 255],
            [['custom_answers', 'metadata'], 'safe'],
            [['customer_email'], 'email'],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['payment_status'], 'in', 'range' => array_keys(self::getPaymentStatusOptions())],
            [['canceled_by'], 'in', 'range' => [self::CANCELED_BY_CUSTOMER, self::CANCELED_BY_ADMIN, self::CANCELED_BY_SYSTEM]],
            [['status'], 'default', 'value' => self::STATUS_PENDING],
            [['payment_status'], 'default', 'value' => self::PAYMENT_PENDING],
            [['participants'], 'default', 'value' => 1],
            [['currency'], 'default', 'value' => 'EUR'],
            [['ics_generated'], 'default', 'value' => 0],
            [['booking_number'], 'unique'],
            [['confirmation_token'], 'unique'],
            [['check_in_token'], 'unique'],
            [['service_id'], 'exist', 'skipOnError' => true, 'targetClass' => BookingService::class, 'targetAttribute' => ['service_id' => 'id']],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            // Generate booking number if not set
            if ($this->isNewRecord && empty($this->booking_number)) {
                $this->booking_number = $this->generateBookingNumber();
            }

            // Generate confirmation token if not set
            if ($this->isNewRecord && empty($this->confirmation_token)) {
                $this->confirmation_token = Yii::$app->security->generateRandomString(32);
            }

            // Generate check-in token if not set
            if ($this->isNewRecord && empty($this->check_in_token)) {
                $this->check_in_token = Yii::$app->security->generateRandomString(32);
            }

            // Set organization from service if not set
            if ($this->isNewRecord && empty($this->organization_id) && $this->service_id) {
                $service = BookingService::findOne($this->service_id);
                if ($service) {
                    $this->organization_id = $service->organization_id;
                }
            }

            return true;
        }
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'service_id' => T::t('Service'),
            'booking_number' => T::t('Booking Number'),
            'user_id' => T::t('User'),
            'customer_email' => T::t('Email'),
            'customer_name' => T::t('Name'),
            'customer_phone' => T::t('Phone'),
            'customer_notes' => T::t('Notes'),
            'custom_answers' => T::t('Additional Information'),
            'date' => T::t('Date'),
            'start_time' => T::t('Start Time'),
            'end_time' => T::t('End Time'),
            'duration' => T::t('Duration'),
            'participants' => T::t('Participants'),
            'price' => T::t('Price'),
            'currency' => T::t('Currency'),
            'payment_status' => T::t('Payment Status'),
            'payment_method' => T::t('Payment Method'),
            'transaction_id' => T::t('Transaction'),
            'deposit_paid' => T::t('Deposit Paid'),
            'status' => T::t('Status'),
            'confirmation_token' => T::t('Confirmation Token'),
            'confirmed_at' => T::t('Confirmed At'),
            'canceled_at' => T::t('Canceled At'),
            'cancel_reason' => T::t('Cancel Reason'),
            'canceled_by' => T::t('Canceled By'),
            'refund_amount' => T::t('Refund Amount'),
            'completed_at' => T::t('Completed At'),
            'check_in_at' => T::t('Check-in At'),
            'check_in_token' => T::t('Check-in Token'),
            'admin_notes' => T::t('Admin Notes'),
            'location' => T::t('Location'),
            'online_meeting_url' => T::t('Meeting URL'),
            'reminder_sent_at' => T::t('Reminder Sent'),
            'feedback_sent_at' => T::t('Feedback Request Sent'),
            'rating' => T::t('Rating'),
            'feedback' => T::t('Feedback'),
            'original_booking_id' => T::t('Original Booking'),
            'rescheduled_to_id' => T::t('Rescheduled To'),
            'ics_generated' => T::t('ICS Generated'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
            'metadata' => T::t('Metadata'),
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
    public function getService()
    {
        return $this->hasOne(BookingService::class, ['id' => 'service_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getTransaction()
    {
        return $this->hasOne(PaymentTransaction::class, ['id' => 'transaction_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getOriginalBooking()
    {
        return $this->hasOne(self::class, ['id' => 'original_booking_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getRescheduledTo()
    {
        return $this->hasOne(self::class, ['id' => 'rescheduled_to_id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active bookings (not canceled)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['not in', 'status', [self::STATUS_CANCELED, self::STATUS_RESCHEDULED]]);
    }

    /**
     * Find upcoming bookings
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findUpcoming()
    {
        return self::findActive()
            ->andWhere(['>=', 'date', date('Y-m-d')])
            ->orderBy(['date' => SORT_ASC, 'start_time' => SORT_ASC]);
    }

    /**
     * Find by booking number
     *
     * @param string $bookingNumber
     * @return static|null
     */
    public static function findByBookingNumber($bookingNumber)
    {
        return self::find()->where(['booking_number' => $bookingNumber])->one();
    }

    /**
     * Find by confirmation token
     *
     * @param string $token
     * @return static|null
     */
    public static function findByConfirmationToken($token)
    {
        return self::find()->where(['confirmation_token' => $token])->one();
    }

    /**
     * Find by check-in token
     *
     * @param string $token
     * @return static|null
     */
    public static function findByCheckInToken($token)
    {
        return self::find()->where(['check_in_token' => $token])->one();
    }

    /**
     * Find by user
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findByUser($userId)
    {
        return self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['date' => SORT_DESC, 'start_time' => SORT_DESC]);
    }

    /**
     * Find by email
     *
     * @param string $email
     * @return \yii\db\ActiveQuery
     */
    public static function findByEmail($email)
    {
        return self::find()
            ->where(['customer_email' => $email])
            ->orderBy(['date' => SORT_DESC, 'start_time' => SORT_DESC]);
    }

    /**
     * Find for service on date
     *
     * @param int $serviceId
     * @param string $date
     * @return \yii\db\ActiveQuery
     */
    public static function findForServiceDate($serviceId, $date)
    {
        return self::findActive()
            ->andWhere(['service_id' => $serviceId])
            ->andWhere(['date' => $date])
            ->orderBy(['start_time' => SORT_ASC]);
    }

    /**
     * Find pending confirmation
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findPendingConfirmation()
    {
        return self::find()
            ->where(['status' => self::STATUS_PENDING])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Generate booking number
     *
     * @return string
     */
    protected function generateBookingNumber()
    {
        $prefix = 'BK';
        $date = date('Ymd');
        $random = strtoupper(Yii::$app->security->generateRandomString(4));

        return "{$prefix}-{$date}-{$random}";
    }

    /**
     * Check if booking is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if booking is confirmed
     *
     * @return bool
     */
    public function isConfirmed()
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    /**
     * Check if booking is canceled
     *
     * @return bool
     */
    public function isCanceled()
    {
        return $this->status === self::STATUS_CANCELED;
    }

    /**
     * Check if booking is completed
     *
     * @return bool
     */
    public function isCompleted()
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if booking is in the past
     *
     * @return bool
     */
    public function isPast()
    {
        $bookingEnd = strtotime("{$this->date} {$this->end_time}");
        return $bookingEnd < time();
    }

    /**
     * Check if booking is today
     *
     * @return bool
     */
    public function isToday()
    {
        return $this->date === date('Y-m-d');
    }

    /**
     * Check if booking can be canceled by customer
     *
     * @return bool
     */
    public function canBeCanceledByCustomer()
    {
        if ($this->isCanceled() || $this->isCompleted() || $this->isPast()) {
            return false;
        }

        $service = $this->service;
        if (!$service) {
            return false;
        }

        if ($service->cancellation_policy === BookingService::CANCEL_NONE) {
            return false;
        }

        $bookingTime = strtotime("{$this->date} {$this->start_time}");
        $hoursUntil = ($bookingTime - time()) / 3600;

        return $hoursUntil >= $service->cancellation_hours;
    }

    /**
     * Check if customer is eligible for refund
     *
     * @return bool
     */
    public function isEligibleForRefund()
    {
        if ($this->payment_status !== self::PAYMENT_PAID) {
            return false;
        }

        return $this->canBeCanceledByCustomer();
    }

    /**
     * Confirm booking
     *
     * @return bool
     */
    public function confirm()
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $this->status = self::STATUS_CONFIRMED;
        $this->confirmed_at = time();

        return $this->save(false, ['status', 'confirmed_at', 'updated_at']);
    }

    /**
     * Cancel booking
     *
     * @param string $reason
     * @param string $canceledBy
     * @param float|null $refundAmount
     * @return bool
     */
    public function cancel($reason = null, $canceledBy = self::CANCELED_BY_CUSTOMER, $refundAmount = null)
    {
        if ($this->isCanceled()) {
            return false;
        }

        $this->status = self::STATUS_CANCELED;
        $this->canceled_at = time();
        $this->cancel_reason = $reason;
        $this->canceled_by = $canceledBy;
        $this->refund_amount = $refundAmount;

        return $this->save(false, ['status', 'canceled_at', 'cancel_reason', 'canceled_by', 'refund_amount', 'updated_at']);
    }

    /**
     * Mark as completed
     *
     * @return bool
     */
    public function complete()
    {
        if ($this->isCanceled() || $this->isCompleted()) {
            return false;
        }

        $this->status = self::STATUS_COMPLETED;
        $this->completed_at = time();

        return $this->save(false, ['status', 'completed_at', 'updated_at']);
    }

    /**
     * Mark as no-show
     *
     * @return bool
     */
    public function markNoShow()
    {
        if ($this->isCanceled() || $this->isCompleted()) {
            return false;
        }

        $this->status = self::STATUS_NO_SHOW;

        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Check in attendee
     *
     * @return bool
     */
    public function checkIn()
    {
        if ($this->check_in_at) {
            return false;
        }

        $this->check_in_at = time();

        return $this->save(false, ['check_in_at', 'updated_at']);
    }

    /**
     * Record payment
     *
     * @param string $method
     * @param int|null $transactionId
     * @return bool
     */
    public function recordPayment($method, $transactionId = null)
    {
        $this->payment_status = self::PAYMENT_PAID;
        $this->payment_method = $method;
        $this->transaction_id = $transactionId;

        return $this->save(false, ['payment_status', 'payment_method', 'transaction_id', 'updated_at']);
    }

    /**
     * Reschedule to new date/time
     *
     * @param string $newDate
     * @param string $newStartTime
     * @return Booking|null New booking on success
     */
    public function reschedule($newDate, $newStartTime)
    {
        $service = $this->service;
        if (!$service) {
            return null;
        }

        // Calculate new end time
        $newEndTime = date('H:i', strtotime($newStartTime) + $service->duration * 60);

        // Check availability
        $result = $service->checkAvailability($newDate, $newStartTime, $this->participants);
        if (!$result['available']) {
            return null;
        }

        // Create new booking
        $newBooking = new self();
        $newBooking->attributes = $this->attributes;
        $newBooking->id = null;
        $newBooking->booking_number = null;
        $newBooking->date = $newDate;
        $newBooking->start_time = $newStartTime;
        $newBooking->end_time = $newEndTime;
        $newBooking->status = self::STATUS_CONFIRMED;
        $newBooking->confirmed_at = time();
        $newBooking->original_booking_id = $this->original_booking_id ?: $this->id;
        $newBooking->confirmation_token = null;
        $newBooking->check_in_token = null;
        $newBooking->check_in_at = null;
        $newBooking->reminder_sent_at = null;
        $newBooking->ics_generated = 0;
        $newBooking->created_at = null;
        $newBooking->updated_at = null;

        if (!$newBooking->save()) {
            return null;
        }

        // Mark this booking as rescheduled
        $this->status = self::STATUS_RESCHEDULED;
        $this->rescheduled_to_id = $newBooking->id;
        $this->save(false, ['status', 'rescheduled_to_id', 'updated_at']);

        return $newBooking;
    }

    /**
     * Submit feedback
     *
     * @param int $rating
     * @param string|null $feedbackText
     * @return bool
     */
    public function submitFeedback($rating, $feedbackText = null)
    {
        $this->rating = $rating;
        $this->feedback = $feedbackText;

        return $this->save(false, ['rating', 'feedback', 'updated_at']);
    }

    /**
     * Get formatted date
     *
     * @return string
     */
    public function getFormattedDate()
    {
        return Yii::$app->formatter->asDate($this->date, 'long');
    }

    /**
     * Get formatted time range
     *
     * @return string
     */
    public function getFormattedTimeRange()
    {
        $start = date('g:i A', strtotime($this->start_time));
        $end = date('g:i A', strtotime($this->end_time));

        return "$start - $end";
    }

    /**
     * Get formatted datetime
     *
     * @return string
     */
    public function getFormattedDatetime()
    {
        return $this->getFormattedDate() . ' ' . $this->getFormattedTimeRange();
    }

    /**
     * Get formatted price
     *
     * @return string
     */
    public function getFormattedPrice()
    {
        if ($this->price <= 0) {
            return T::t('Free');
        }

        return Yii::$app->formatter->asCurrency($this->price, $this->currency);
    }

    /**
     * Get custom answers array
     *
     * @return array
     */
    public function getCustomAnswersArray()
    {
        if (empty($this->custom_answers)) {
            return [];
        }

        if (is_string($this->custom_answers)) {
            $decoded = Json::decode($this->custom_answers);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->custom_answers) ? $this->custom_answers : [];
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
     * Get effective location
     *
     * @return string|null
     */
    public function getEffectiveLocation()
    {
        if ($this->location) {
            return $this->location;
        }

        return $this->service ? $this->service->location : null;
    }

    /**
     * Get effective meeting URL
     *
     * @return string|null
     */
    public function getEffectiveMeetingUrl()
    {
        if ($this->online_meeting_url) {
            return $this->online_meeting_url;
        }

        return $this->service ? $this->service->online_meeting_url : null;
    }

    /**
     * Get star rating HTML
     *
     * @return string
     */
    public function getStarRating()
    {
        if (!$this->rating) {
            return '';
        }

        $stars = '';
        for ($i = 1; $i <= 5; $i++) {
            $stars .= $i <= $this->rating ? '★' : '☆';
        }

        return $stars;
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
     * Get payment status label
     *
     * @return string
     */
    public function getPaymentStatusLabel()
    {
        $statuses = self::getPaymentStatusOptions();
        return $statuses[$this->payment_status] ?? T::t('Unknown');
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
            self::STATUS_CANCELED => 'bg-danger',
            self::STATUS_COMPLETED => 'bg-info',
            self::STATUS_NO_SHOW => 'bg-secondary',
            self::STATUS_RESCHEDULED => 'bg-primary',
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
            self::PAYMENT_PENDING => 'bg-warning',
            self::PAYMENT_PAID => 'bg-success',
            self::PAYMENT_PARTIALLY_PAID => 'bg-info',
            self::PAYMENT_REFUNDED => 'bg-secondary',
            self::PAYMENT_FREE => 'bg-light text-dark',
        ];

        return $classes[$this->payment_status] ?? 'bg-secondary';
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
            self::STATUS_CANCELED => T::t('Canceled'),
            self::STATUS_COMPLETED => T::t('Completed'),
            self::STATUS_NO_SHOW => T::t('No Show'),
            self::STATUS_RESCHEDULED => T::t('Rescheduled'),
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
            self::PAYMENT_PENDING => T::t('Pending'),
            self::PAYMENT_PAID => T::t('Paid'),
            self::PAYMENT_PARTIALLY_PAID => T::t('Partially Paid'),
            self::PAYMENT_REFUNDED => T::t('Refunded'),
            self::PAYMENT_FREE => T::t('Free'),
        ];
    }

    /**
     * Create booking from service
     *
     * @param BookingService $service
     * @param array $data Booking data
     * @return static|null
     */
    public static function createFromService($service, $data)
    {
        $booking = new self();
        $booking->service_id = $service->id;
        $booking->organization_id = $service->organization_id;
        $booking->customer_email = $data['customer_email'];
        $booking->customer_name = $data['customer_name'];
        $booking->customer_phone = $data['customer_phone'] ?? null;
        $booking->customer_notes = $data['customer_notes'] ?? null;
        $booking->date = $data['date'];
        $booking->start_time = $data['start_time'];
        $booking->duration = $service->duration;
        $booking->end_time = date('H:i', strtotime($data['start_time']) + $service->duration * 60);
        $booking->participants = $data['participants'] ?? 1;
        $booking->price = $service->calculatePrice($booking->participants, $data['donation_amount'] ?? null);
        $booking->currency = $service->currency;
        $booking->user_id = $data['user_id'] ?? (Yii::$app->user->id ?? null);
        $booking->custom_answers = isset($data['custom_answers']) ? Json::encode($data['custom_answers']) : null;
        $booking->location = $data['location'] ?? null;
        $booking->online_meeting_url = $data['online_meeting_url'] ?? null;

        // Set payment status
        if ($booking->price <= 0) {
            $booking->payment_status = self::PAYMENT_FREE;
        }

        // Set status based on service settings
        if (!$service->requires_confirmation && !$service->requires_payment) {
            $booking->status = self::STATUS_CONFIRMED;
            $booking->confirmed_at = time();
        }

        // Track request info
        $request = Yii::$app->request;
        $booking->ip_address = $request->userIP ?? null;
        $booking->user_agent = $request->userAgent ?? null;

        if ($booking->save()) {
            return $booking;
        }

        return null;
    }
}
