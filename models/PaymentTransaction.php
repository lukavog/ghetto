<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * PaymentTransaction model for payment transaction logs
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int $provider_id
 * @property string|null $external_id
 * @property string $type
 * @property string $status
 * @property float $amount
 * @property string $currency
 * @property float|null $fee
 * @property float|null $net_amount
 * @property string|null $payment_method
 * @property string|null $payment_method_details
 * @property string|null $description
 * @property string|null $metadata
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property string|null $customer_email
 * @property string|null $customer_name
 * @property string|null $billing_address
 * @property string|null $refund_reason
 * @property float $refunded_amount
 * @property string|null $failure_code
 * @property string|null $failure_message
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int|null $completed_at
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property PaymentProvider $provider
 */
class PaymentTransaction extends ActiveRecord
{
    /**
     * Type constants
     */
    const TYPE_PAYMENT = 'payment';
    const TYPE_REFUND = 'refund';
    const TYPE_SUBSCRIPTION = 'subscription';
    const TYPE_PAYOUT = 'payout';

    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SUCCEEDED = 'succeeded';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELED = 'canceled';
    const STATUS_REFUNDED = 'refunded';
    const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%payment_transaction}}';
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
            [['provider_id', 'amount', 'currency'], 'required'],
            [['organization_id', 'provider_id', 'entity_id', 'completed_at', 'created_at', 'updated_at'], 'integer'],
            [['amount', 'fee', 'net_amount', 'refunded_amount'], 'number'],
            [['payment_method_details', 'description', 'metadata', 'billing_address', 'failure_message'], 'string'],
            [['external_id', 'customer_email', 'customer_name', 'user_agent'], 'string', 'max' => 255],
            [['payment_method', 'entity_type', 'failure_code'], 'string', 'max' => 100],
            [['refund_reason'], 'string', 'max' => 500],
            [['currency'], 'string', 'max' => 3],
            [['ip_address'], 'string', 'max' => 45],
            ['type', 'default', 'value' => self::TYPE_PAYMENT],
            ['status', 'default', 'value' => self::STATUS_PENDING],
            ['currency', 'default', 'value' => 'EUR'],
            ['refunded_amount', 'default', 'value' => 0],
            ['type', 'in', 'range' => [
                self::TYPE_PAYMENT,
                self::TYPE_REFUND,
                self::TYPE_SUBSCRIPTION,
                self::TYPE_PAYOUT,
            ]],
            ['status', 'in', 'range' => [
                self::STATUS_PENDING,
                self::STATUS_PROCESSING,
                self::STATUS_SUCCEEDED,
                self::STATUS_FAILED,
                self::STATUS_CANCELED,
                self::STATUS_REFUNDED,
                self::STATUS_PARTIALLY_REFUNDED,
            ]],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['provider_id'], 'exist', 'skipOnError' => true, 'targetClass' => PaymentProvider::class, 'targetAttribute' => ['provider_id' => 'id']],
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
            'provider_id' => T::t('Provider'),
            'external_id' => T::t('External ID'),
            'type' => T::t('Type'),
            'status' => T::t('Status'),
            'amount' => T::t('Amount'),
            'currency' => T::t('Currency'),
            'fee' => T::t('Fee'),
            'net_amount' => T::t('Net Amount'),
            'payment_method' => T::t('Payment Method'),
            'payment_method_details' => T::t('Payment Details'),
            'description' => T::t('Description'),
            'metadata' => T::t('Metadata'),
            'entity_type' => T::t('Entity Type'),
            'entity_id' => T::t('Entity ID'),
            'customer_email' => T::t('Customer Email'),
            'customer_name' => T::t('Customer Name'),
            'billing_address' => T::t('Billing Address'),
            'refund_reason' => T::t('Refund Reason'),
            'refunded_amount' => T::t('Refunded Amount'),
            'failure_code' => T::t('Failure Code'),
            'failure_message' => T::t('Failure Message'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
            'completed_at' => T::t('Completed At'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * Gets query for [[Organization]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * Gets query for [[Provider]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProvider()
    {
        return $this->hasOne(PaymentProvider::class, ['id' => 'provider_id']);
    }

    /**
     * Find by external ID
     *
     * @param int $providerId
     * @param string $externalId
     * @return static|null
     */
    public static function findByExternalId($providerId, $externalId)
    {
        return static::findOne([
            'provider_id' => $providerId,
            'external_id' => $externalId,
        ]);
    }

    /**
     * Find transactions for entity
     *
     * @param string $entityType
     * @param int $entityId
     * @return static[]
     */
    public static function findByEntity($entityType, $entityId)
    {
        return static::find()
            ->where([
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        return self::getTypeLabels()[$this->type] ?? T::t('Unknown');
    }

    /**
     * Get all type labels
     *
     * @return array
     */
    public static function getTypeLabels()
    {
        return [
            self::TYPE_PAYMENT => T::t('Payment'),
            self::TYPE_REFUND => T::t('Refund'),
            self::TYPE_SUBSCRIPTION => T::t('Subscription'),
            self::TYPE_PAYOUT => T::t('Payout'),
        ];
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     *
     * @return array
     */
    public static function getStatusLabels()
    {
        return [
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_PROCESSING => T::t('Processing'),
            self::STATUS_SUCCEEDED => T::t('Succeeded'),
            self::STATUS_FAILED => T::t('Failed'),
            self::STATUS_CANCELED => T::t('Canceled'),
            self::STATUS_REFUNDED => T::t('Refunded'),
            self::STATUS_PARTIALLY_REFUNDED => T::t('Partially Refunded'),
        ];
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_PENDING => 'warning',
            self::STATUS_PROCESSING => 'info',
            self::STATUS_SUCCEEDED => 'success',
            self::STATUS_FAILED => 'danger',
            self::STATUS_CANCELED => 'secondary',
            self::STATUS_REFUNDED => 'dark',
            self::STATUS_PARTIALLY_REFUNDED => 'warning',
        ];

        return $classes[$this->status] ?? 'secondary';
    }

    /**
     * Get formatted amount
     *
     * @return string
     */
    public function getFormattedAmount()
    {
        $currencySymbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'CHF' => 'CHF ',
        ];

        $symbol = $currencySymbols[$this->currency] ?? $this->currency . ' ';
        return $symbol . number_format($this->amount, 2);
    }

    /**
     * Get formatted net amount
     *
     * @return string|null
     */
    public function getFormattedNetAmount()
    {
        if ($this->net_amount === null) {
            return null;
        }

        $currencySymbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'CHF' => 'CHF ',
        ];

        $symbol = $currencySymbols[$this->currency] ?? $this->currency . ' ';
        return $symbol . number_format($this->net_amount, 2);
    }

    /**
     * Get metadata as array
     *
     * @return array
     */
    public function getMetadataArray()
    {
        if (empty($this->metadata)) {
            return [];
        }

        $decoded = Json::decode($this->metadata);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set metadata from array
     *
     * @param array $metadata
     */
    public function setMetadataArray($metadata)
    {
        $this->metadata = Json::encode($metadata);
    }

    /**
     * Get payment method details as array
     *
     * @return array
     */
    public function getPaymentMethodDetailsArray()
    {
        if (empty($this->payment_method_details)) {
            return [];
        }

        $decoded = Json::decode($this->payment_method_details);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set payment method details from array
     *
     * @param array $details
     */
    public function setPaymentMethodDetailsArray($details)
    {
        $this->payment_method_details = Json::encode($details);
    }

    /**
     * Get billing address as array
     *
     * @return array
     */
    public function getBillingAddressArray()
    {
        if (empty($this->billing_address)) {
            return [];
        }

        $decoded = Json::decode($this->billing_address);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set billing address from array
     *
     * @param array $address
     */
    public function setBillingAddressArray($address)
    {
        $this->billing_address = Json::encode($address);
    }

    /**
     * Check if transaction is successful
     *
     * @return bool
     */
    public function isSuccessful()
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }

    /**
     * Check if transaction is pending
     *
     * @return bool
     */
    public function isPending()
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }

    /**
     * Check if transaction failed
     *
     * @return bool
     */
    public function isFailed()
    {
        return in_array($this->status, [self::STATUS_FAILED, self::STATUS_CANCELED]);
    }

    /**
     * Check if transaction is refundable
     *
     * @return bool
     */
    public function isRefundable()
    {
        return $this->status === self::STATUS_SUCCEEDED
            && $this->type === self::TYPE_PAYMENT
            && $this->refunded_amount < $this->amount;
    }

    /**
     * Get remaining refundable amount
     *
     * @return float
     */
    public function getRemainingRefundableAmount()
    {
        return max(0, $this->amount - $this->refunded_amount);
    }

    /**
     * Mark as processing
     *
     * @return bool
     */
    public function markProcessing()
    {
        $this->status = self::STATUS_PROCESSING;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Mark as succeeded
     *
     * @param float|null $fee
     * @return bool
     */
    public function markSucceeded($fee = null)
    {
        $this->status = self::STATUS_SUCCEEDED;
        $this->completed_at = time();

        if ($fee !== null) {
            $this->fee = $fee;
            $this->net_amount = $this->amount - $fee;
        }

        return $this->save(false, ['status', 'completed_at', 'fee', 'net_amount', 'updated_at']);
    }

    /**
     * Mark as failed
     *
     * @param string|null $code
     * @param string|null $message
     * @return bool
     */
    public function markFailed($code = null, $message = null)
    {
        $this->status = self::STATUS_FAILED;
        $this->failure_code = $code;
        $this->failure_message = $message;
        return $this->save(false, ['status', 'failure_code', 'failure_message', 'updated_at']);
    }

    /**
     * Mark as canceled
     *
     * @return bool
     */
    public function markCanceled()
    {
        $this->status = self::STATUS_CANCELED;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Record refund
     *
     * @param float $amount
     * @param string|null $reason
     * @return bool
     */
    public function recordRefund($amount, $reason = null)
    {
        $this->refunded_amount += $amount;
        $this->refund_reason = $reason;

        if ($this->refunded_amount >= $this->amount) {
            $this->status = self::STATUS_REFUNDED;
        } else {
            $this->status = self::STATUS_PARTIALLY_REFUNDED;
        }

        return $this->save(false, ['refunded_amount', 'refund_reason', 'status', 'updated_at']);
    }

    /**
     * Get payment method display
     *
     * @return string
     */
    public function getPaymentMethodDisplay()
    {
        $details = $this->getPaymentMethodDetailsArray();

        if ($this->payment_method === 'card' && !empty($details)) {
            $brand = $details['brand'] ?? 'Card';
            $last4 = $details['last4'] ?? '****';
            return ucfirst($brand) . ' •••• ' . $last4;
        }

        if ($this->payment_method === 'paypal') {
            $email = $details['email'] ?? '';
            return $email ? "PayPal ({$email})" : 'PayPal';
        }

        return ucfirst($this->payment_method ?? T::t('Unknown'));
    }

    /**
     * Create payment transaction
     *
     * @param array $data
     * @return static|null
     */
    public static function createPayment($data)
    {
        $transaction = new static();
        $transaction->type = self::TYPE_PAYMENT;
        $transaction->status = self::STATUS_PENDING;

        $transaction->setAttributes($data, false);

        // Capture request info
        if (Yii::$app instanceof \yii\web\Application) {
            $transaction->ip_address = Yii::$app->request->userIP;
            $transaction->user_agent = substr(Yii::$app->request->userAgent ?? '', 0, 255);
        }

        return $transaction->save() ? $transaction : null;
    }
}
