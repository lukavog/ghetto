<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ShopOrder model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $order_number
 * @property int|null $user_id
 * @property string $customer_email
 * @property string|null $customer_name
 * @property string|null $customer_phone
 * @property string $billing_address
 * @property string|null $shipping_address
 * @property string|null $shipping_method
 * @property float $shipping_cost
 * @property float $subtotal
 * @property float $discount_amount
 * @property float $tax_amount
 * @property float $total
 * @property string $currency
 * @property string|null $coupon_code
 * @property int|null $coupon_id
 * @property string $payment_status
 * @property string|null $payment_method
 * @property int|null $transaction_id
 * @property string $status
 * @property string|null $notes
 * @property string|null $admin_notes
 * @property string|null $tracking_number
 * @property string|null $tracking_url
 * @property int|null $shipped_at
 * @property int|null $delivered_at
 * @property int|null $completed_at
 * @property int|null $canceled_at
 * @property string|null $cancel_reason
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $user
 * @property ShopCoupon $coupon
 * @property PaymentTransaction $transaction
 * @property ShopOrderItem[] $items
 */
class ShopOrder extends ActiveRecord
{
    /**
     * Order status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SHIPPED = 'shipped';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELED = 'canceled';
    const STATUS_REFUNDED = 'refunded';

    /**
     * Payment status constants
     */
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_PARTIALLY_PAID = 'partially_paid';
    const PAYMENT_REFUNDED = 'refunded';
    const PAYMENT_FAILED = 'failed';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%shop_order}}';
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
            [['order_number', 'customer_email', 'billing_address', 'subtotal', 'total'], 'required'],
            [['organization_id', 'user_id', 'coupon_id', 'transaction_id'], 'integer'],
            [['shipped_at', 'delivered_at', 'completed_at', 'canceled_at', 'created_at', 'updated_at'], 'integer'],
            [['shipping_cost', 'subtotal', 'discount_amount', 'tax_amount', 'total'], 'number'],
            [['billing_address', 'shipping_address', 'notes', 'admin_notes'], 'safe'],
            [['order_number', 'coupon_code', 'payment_method'], 'string', 'max' => 50],
            [['customer_email', 'customer_name', 'tracking_number', 'user_agent'], 'string', 'max' => 255],
            [['customer_phone'], 'string', 'max' => 50],
            [['shipping_method'], 'string', 'max' => 100],
            [['tracking_url', 'cancel_reason'], 'string', 'max' => 500],
            [['ip_address'], 'string', 'max' => 45],
            [['currency'], 'string', 'max' => 3],
            [['customer_email'], 'email'],
            [['order_number'], 'unique'],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['payment_status'], 'in', 'range' => array_keys(self::getPaymentStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_PENDING],
            [['payment_status'], 'default', 'value' => self::PAYMENT_PENDING],
            [['currency'], 'default', 'value' => 'EUR'],
            [['shipping_cost', 'discount_amount', 'tax_amount'], 'default', 'value' => 0],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['coupon_id'], 'exist', 'skipOnError' => true, 'targetClass' => ShopCoupon::class, 'targetAttribute' => ['coupon_id' => 'id']],
            [['transaction_id'], 'exist', 'skipOnError' => true, 'targetClass' => PaymentTransaction::class, 'targetAttribute' => ['transaction_id' => 'id']],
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
            'order_number' => T::t('Order Number'),
            'user_id' => T::t('User'),
            'customer_email' => T::t('Email'),
            'customer_name' => T::t('Name'),
            'customer_phone' => T::t('Phone'),
            'billing_address' => T::t('Billing Address'),
            'shipping_address' => T::t('Shipping Address'),
            'shipping_method' => T::t('Shipping Method'),
            'shipping_cost' => T::t('Shipping Cost'),
            'subtotal' => T::t('Subtotal'),
            'discount_amount' => T::t('Discount'),
            'tax_amount' => T::t('Tax'),
            'total' => T::t('Total'),
            'currency' => T::t('Currency'),
            'coupon_code' => T::t('Coupon Code'),
            'coupon_id' => T::t('Coupon'),
            'payment_status' => T::t('Payment Status'),
            'payment_method' => T::t('Payment Method'),
            'transaction_id' => T::t('Transaction'),
            'status' => T::t('Status'),
            'notes' => T::t('Notes'),
            'admin_notes' => T::t('Admin Notes'),
            'tracking_number' => T::t('Tracking Number'),
            'tracking_url' => T::t('Tracking URL'),
            'shipped_at' => T::t('Shipped At'),
            'delivered_at' => T::t('Delivered At'),
            'completed_at' => T::t('Completed At'),
            'canceled_at' => T::t('Canceled At'),
            'cancel_reason' => T::t('Cancel Reason'),
            'ip_address' => T::t('IP Address'),
            'user_agent' => T::t('User Agent'),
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
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCoupon()
    {
        return $this->hasOne(ShopCoupon::class, ['id' => 'coupon_id']);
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
    public function getItems()
    {
        return $this->hasMany(ShopOrderItem::class, ['order_id' => 'id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find by order number
     *
     * @param string $orderNumber
     * @return static|null
     */
    public static function findByOrderNumber($orderNumber)
    {
        return self::find()->where(['order_number' => $orderNumber])->one();
    }

    /**
     * Find user orders
     *
     * @param int $userId
     * @return \yii\db\ActiveQuery
     */
    public static function findByUser($userId)
    {
        return self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if order is paid
     *
     * @return bool
     */
    public function isPaid()
    {
        return in_array($this->payment_status, [self::PAYMENT_PAID, self::PAYMENT_PARTIALLY_PAID]);
    }

    /**
     * Check if order can be canceled
     *
     * @return bool
     */
    public function canCancel()
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED]);
    }

    /**
     * Check if order can be refunded
     *
     * @return bool
     */
    public function canRefund()
    {
        return $this->isPaid() && !in_array($this->status, [self::STATUS_REFUNDED, self::STATUS_CANCELED]);
    }

    /**
     * Check if order has physical products
     *
     * @return bool
     */
    public function hasPhysicalProducts()
    {
        foreach ($this->items as $item) {
            if ($item->type === 'physical') {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if order has digital products
     *
     * @return bool
     */
    public function hasDigitalProducts()
    {
        foreach ($this->items as $item) {
            if ($item->type === 'digital') {
                return true;
            }
        }
        return false;
    }

    /**
     * Get billing address array
     *
     * @return array
     */
    public function getBillingAddressArray()
    {
        if (empty($this->billing_address)) {
            return [];
        }

        if (is_string($this->billing_address)) {
            $decoded = Json::decode($this->billing_address);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->billing_address) ? $this->billing_address : [];
    }

    /**
     * Get shipping address array
     *
     * @return array
     */
    public function getShippingAddressArray()
    {
        if (empty($this->shipping_address)) {
            return $this->getBillingAddressArray();
        }

        if (is_string($this->shipping_address)) {
            $decoded = Json::decode($this->shipping_address);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->shipping_address) ? $this->shipping_address : [];
    }

    /**
     * Get formatted address
     *
     * @param array $address
     * @return string
     */
    public function formatAddress($address)
    {
        $parts = [];

        if (!empty($address['name'])) {
            $parts[] = $address['name'];
        }
        if (!empty($address['company'])) {
            $parts[] = $address['company'];
        }
        if (!empty($address['address1'])) {
            $parts[] = $address['address1'];
        }
        if (!empty($address['address2'])) {
            $parts[] = $address['address2'];
        }

        $cityLine = [];
        if (!empty($address['city'])) {
            $cityLine[] = $address['city'];
        }
        if (!empty($address['state'])) {
            $cityLine[] = $address['state'];
        }
        if (!empty($address['postal_code'])) {
            $cityLine[] = $address['postal_code'];
        }
        if (!empty($cityLine)) {
            $parts[] = implode(', ', $cityLine);
        }

        if (!empty($address['country'])) {
            $parts[] = $address['country'];
        }

        return implode("\n", $parts);
    }

    /**
     * Get item count
     *
     * @return int
     */
    public function getItemCount()
    {
        $count = 0;
        foreach ($this->items as $item) {
            $count += $item->quantity;
        }
        return $count;
    }

    /**
     * Confirm order
     *
     * @return bool
     */
    public function confirm()
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $this->status = self::STATUS_CONFIRMED;
        return $this->save(false, ['status', 'updated_at']);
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
     * Mark as shipped
     *
     * @param string|null $trackingNumber
     * @param string|null $trackingUrl
     * @return bool
     */
    public function markShipped($trackingNumber = null, $trackingUrl = null)
    {
        $this->status = self::STATUS_SHIPPED;
        $this->shipped_at = time();

        if ($trackingNumber) {
            $this->tracking_number = $trackingNumber;
        }
        if ($trackingUrl) {
            $this->tracking_url = $trackingUrl;
        }

        return $this->save(false, ['status', 'shipped_at', 'tracking_number', 'tracking_url', 'updated_at']);
    }

    /**
     * Mark as delivered
     *
     * @return bool
     */
    public function markDelivered()
    {
        $this->status = self::STATUS_DELIVERED;
        $this->delivered_at = time();
        return $this->save(false, ['status', 'delivered_at', 'updated_at']);
    }

    /**
     * Mark as completed
     *
     * @return bool
     */
    public function markCompleted()
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completed_at = time();
        return $this->save(false, ['status', 'completed_at', 'updated_at']);
    }

    /**
     * Cancel order
     *
     * @param string|null $reason
     * @return bool
     */
    public function cancel($reason = null)
    {
        if (!$this->canCancel()) {
            return false;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $this->status = self::STATUS_CANCELED;
            $this->canceled_at = time();
            $this->cancel_reason = $reason;

            if (!$this->save(false)) {
                throw new \Exception('Failed to save order');
            }

            // Restore inventory
            foreach ($this->items as $item) {
                if ($item->product) {
                    $item->product->increaseInventory($item->quantity, $item->variant_id);
                }
            }

            // Decrement coupon usage
            if ($this->coupon) {
                $this->coupon->decrementUsage();
            }

            $transaction->commit();
            return true;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Failed to cancel order: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Mark as paid
     *
     * @param int|null $transactionId
     * @param string|null $paymentMethod
     * @return bool
     */
    public function markPaid($transactionId = null, $paymentMethod = null)
    {
        $this->payment_status = self::PAYMENT_PAID;

        if ($transactionId) {
            $this->transaction_id = $transactionId;
        }
        if ($paymentMethod) {
            $this->payment_method = $paymentMethod;
        }

        // Auto-confirm if pending
        if ($this->status === self::STATUS_PENDING) {
            $this->status = self::STATUS_CONFIRMED;
        }

        return $this->save(false, ['payment_status', 'transaction_id', 'payment_method', 'status', 'updated_at']);
    }

    /**
     * Mark as refunded
     *
     * @return bool
     */
    public function markRefunded()
    {
        $this->payment_status = self::PAYMENT_REFUNDED;
        $this->status = self::STATUS_REFUNDED;
        return $this->save(false, ['payment_status', 'status', 'updated_at']);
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
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_PENDING => T::t('Pending'),
            self::STATUS_CONFIRMED => T::t('Confirmed'),
            self::STATUS_PROCESSING => T::t('Processing'),
            self::STATUS_SHIPPED => T::t('Shipped'),
            self::STATUS_DELIVERED => T::t('Delivered'),
            self::STATUS_COMPLETED => T::t('Completed'),
            self::STATUS_CANCELED => T::t('Canceled'),
            self::STATUS_REFUNDED => T::t('Refunded'),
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
            self::PAYMENT_FAILED => T::t('Failed'),
        ];
    }

    /**
     * Generate order number
     *
     * @param int|null $organizationId
     * @return string
     */
    public static function generateOrderNumber($organizationId = null)
    {
        $prefix = 'ORD';
        if ($organizationId) {
            $prefix = 'O' . $organizationId;
        }

        $date = date('Ymd');
        $random = strtoupper(substr(uniqid(), -4));

        return $prefix . '-' . $date . '-' . $random;
    }

    /**
     * Create order from cart
     *
     * @param array $cartItems
     * @param array $orderData
     * @return static|null
     */
    public static function createFromCart($cartItems, $orderData)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $order = new self();
            $order->setAttributes($orderData, false);
            $order->order_number = self::generateOrderNumber($orderData['organization_id'] ?? null);

            // Calculate totals
            $subtotal = 0;
            foreach ($cartItems as $cartItem) {
                $subtotal += $cartItem->getSubtotal();
            }

            $order->subtotal = $subtotal;
            $order->total = $subtotal + $order->shipping_cost - $order->discount_amount + $order->tax_amount;

            // Set IP and user agent
            if (Yii::$app instanceof \yii\web\Application) {
                $order->ip_address = Yii::$app->request->userIP;
                $order->user_agent = substr(Yii::$app->request->userAgent ?? '', 0, 255);
            }

            if (!$order->save()) {
                throw new \Exception('Failed to save order');
            }

            // Create order items
            foreach ($cartItems as $cartItem) {
                $item = ShopOrderItem::createFromCart($order->id, $cartItem);
                if (!$item) {
                    throw new \Exception('Failed to create order item');
                }

                // Reduce inventory
                if ($cartItem->product) {
                    $cartItem->product->reduceInventory($cartItem->quantity, $cartItem->variant_id);
                    $cartItem->product->incrementSalesCount($cartItem->quantity);
                }
            }

            // Increment coupon usage
            if ($order->coupon_id && $order->coupon) {
                $order->coupon->incrementUsage();
            }

            $transaction->commit();
            return $order;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Failed to create order: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }
}
