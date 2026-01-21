<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * Invoice model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $invoice_number
 * @property string|null $reference
 * @property int|null $user_id
 * @property int|null $order_id
 * @property int|null $subscription_id
 * @property string $customer_email
 * @property string|null $customer_name
 * @property string|null $customer_company
 * @property string|null $customer_tax_id
 * @property string $billing_address
 * @property float $subtotal
 * @property float $discount_amount
 * @property float $tax_amount
 * @property float $total
 * @property string $currency
 * @property float $paid_amount
 * @property float $due_amount
 * @property string $status
 * @property string|null $notes
 * @property string|null $terms
 * @property string|null $footer
 * @property int $issue_date
 * @property int|null $due_date
 * @property int|null $sent_at
 * @property int|null $viewed_at
 * @property int|null $paid_at
 * @property int|null $canceled_at
 * @property string|null $pdf_path
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $user
 * @property ShopOrder $order
 * @property Subscription $subscription
 * @property User $createdBy
 * @property InvoiceItem[] $items
 * @property InvoicePayment[] $payments
 */
class Invoice extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_SENT = 'sent';
    const STATUS_VIEWED = 'viewed';
    const STATUS_PAID = 'paid';
    const STATUS_PARTIALLY_PAID = 'partially_paid';
    const STATUS_OVERDUE = 'overdue';
    const STATUS_CANCELED = 'canceled';
    const STATUS_VOID = 'void';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%invoice}}';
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
            [['invoice_number', 'customer_email', 'billing_address', 'subtotal', 'total', 'due_amount', 'issue_date'], 'required'],
            [['organization_id', 'user_id', 'order_id', 'subscription_id', 'created_by'], 'integer'],
            [['issue_date', 'due_date', 'sent_at', 'viewed_at', 'paid_at', 'canceled_at', 'created_at', 'updated_at'], 'integer'],
            [['subtotal', 'discount_amount', 'tax_amount', 'total', 'paid_amount', 'due_amount'], 'number'],
            [['billing_address', 'notes', 'terms', 'footer'], 'safe'],
            [['invoice_number'], 'string', 'max' => 50],
            [['reference'], 'string', 'max' => 100],
            [['customer_email', 'customer_name', 'customer_company'], 'string', 'max' => 255],
            [['customer_tax_id'], 'string', 'max' => 50],
            [['pdf_path'], 'string', 'max' => 500],
            [['currency'], 'string', 'max' => 3],
            [['customer_email'], 'email'],
            [['invoice_number'], 'unique', 'targetAttribute' => ['invoice_number', 'organization_id']],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['status'], 'default', 'value' => self::STATUS_DRAFT],
            [['currency'], 'default', 'value' => 'EUR'],
            [['discount_amount', 'tax_amount', 'paid_amount'], 'default', 'value' => 0],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['order_id'], 'exist', 'skipOnError' => true, 'targetClass' => ShopOrder::class, 'targetAttribute' => ['order_id' => 'id']],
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
            'invoice_number' => T::t('Invoice Number'),
            'reference' => T::t('Reference'),
            'user_id' => T::t('Customer'),
            'order_id' => T::t('Order'),
            'subscription_id' => T::t('Subscription'),
            'customer_email' => T::t('Email'),
            'customer_name' => T::t('Name'),
            'customer_company' => T::t('Company'),
            'customer_tax_id' => T::t('Tax ID'),
            'billing_address' => T::t('Billing Address'),
            'subtotal' => T::t('Subtotal'),
            'discount_amount' => T::t('Discount'),
            'tax_amount' => T::t('Tax'),
            'total' => T::t('Total'),
            'currency' => T::t('Currency'),
            'paid_amount' => T::t('Paid Amount'),
            'due_amount' => T::t('Amount Due'),
            'status' => T::t('Status'),
            'notes' => T::t('Notes'),
            'terms' => T::t('Payment Terms'),
            'footer' => T::t('Footer'),
            'issue_date' => T::t('Issue Date'),
            'due_date' => T::t('Due Date'),
            'sent_at' => T::t('Sent At'),
            'viewed_at' => T::t('Viewed At'),
            'paid_at' => T::t('Paid At'),
            'canceled_at' => T::t('Canceled At'),
            'pdf_path' => T::t('PDF'),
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
    public function getOrder()
    {
        return $this->hasOne(ShopOrder::class, ['id' => 'order_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSubscription()
    {
        return $this->hasOne(Subscription::class, ['id' => 'subscription_id']);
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
    public function getItems()
    {
        return $this->hasMany(InvoiceItem::class, ['invoice_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPayments()
    {
        return $this->hasMany(InvoicePayment::class, ['invoice_id' => 'id'])
            ->orderBy(['paid_at' => SORT_DESC]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find by invoice number
     *
     * @param string $invoiceNumber
     * @param int|null $organizationId
     * @return static|null
     */
    public static function findByNumber($invoiceNumber, $organizationId = null)
    {
        return self::find()
            ->where(['invoice_number' => $invoiceNumber, 'organization_id' => $organizationId])
            ->one();
    }

    /**
     * Find overdue invoices
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findOverdue()
    {
        return self::find()
            ->where(['status' => [self::STATUS_SENT, self::STATUS_VIEWED, self::STATUS_PARTIALLY_PAID]])
            ->andWhere(['<', 'due_date', time()])
            ->andWhere(['>', 'due_amount', 0]);
    }

    /**
     * Find unpaid invoices
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findUnpaid()
    {
        return self::find()
            ->where(['not in', 'status', [self::STATUS_PAID, self::STATUS_CANCELED, self::STATUS_VOID]])
            ->andWhere(['>', 'due_amount', 0]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if is draft
     *
     * @return bool
     */
    public function isDraft()
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Check if is paid
     *
     * @return bool
     */
    public function isPaid()
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Check if is overdue
     *
     * @return bool
     */
    public function isOverdue()
    {
        if ($this->isPaid() || $this->status === self::STATUS_CANCELED || $this->status === self::STATUS_VOID) {
            return false;
        }

        return $this->due_date && time() > $this->due_date;
    }

    /**
     * Check if can be edited
     *
     * @return bool
     */
    public function canEdit()
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Check if can be sent
     *
     * @return bool
     */
    public function canSend()
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SENT]);
    }

    /**
     * Check if can record payment
     *
     * @return bool
     */
    public function canRecordPayment()
    {
        return !in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELED, self::STATUS_VOID]);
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
     * Get item count
     *
     * @return int
     */
    public function getItemCount()
    {
        return count($this->items);
    }

    /**
     * Recalculate totals
     *
     * @return bool
     */
    public function recalculateTotals()
    {
        $subtotal = 0;
        $taxAmount = 0;

        foreach ($this->items as $item) {
            $subtotal += $item->subtotal;
            $taxAmount += $item->tax_amount;
        }

        $this->subtotal = $subtotal;
        $this->tax_amount = $taxAmount;
        $this->total = $subtotal - $this->discount_amount + $taxAmount;
        $this->due_amount = $this->total - $this->paid_amount;

        return $this->save(false, ['subtotal', 'tax_amount', 'total', 'due_amount', 'updated_at']);
    }

    /**
     * Mark as sent
     *
     * @return bool
     */
    public function markSent()
    {
        if (!$this->canSend()) {
            return false;
        }

        $this->status = self::STATUS_SENT;
        $this->sent_at = time();
        return $this->save(false, ['status', 'sent_at', 'updated_at']);
    }

    /**
     * Mark as viewed
     *
     * @return bool
     */
    public function markViewed()
    {
        if ($this->status === self::STATUS_SENT) {
            $this->status = self::STATUS_VIEWED;
        }

        if (!$this->viewed_at) {
            $this->viewed_at = time();
        }

        return $this->save(false, ['status', 'viewed_at', 'updated_at']);
    }

    /**
     * Record payment
     *
     * @param float $amount
     * @param string $method
     * @param array $data Additional data (reference, notes, transaction_id)
     * @return InvoicePayment|null
     */
    public function recordPayment($amount, $method, $data = [])
    {
        if (!$this->canRecordPayment()) {
            return null;
        }

        $payment = new InvoicePayment();
        $payment->invoice_id = $this->id;
        $payment->amount = $amount;
        $payment->currency = $this->currency;
        $payment->method = $method;
        $payment->paid_at = $data['paid_at'] ?? time();
        $payment->reference = $data['reference'] ?? null;
        $payment->notes = $data['notes'] ?? null;
        $payment->transaction_id = $data['transaction_id'] ?? null;
        $payment->recorded_by = Yii::$app->user->id ?? null;

        if (!$payment->save()) {
            return null;
        }

        // Update invoice
        $this->paid_amount += $amount;
        $this->due_amount = max(0, $this->total - $this->paid_amount);

        if ($this->due_amount <= 0) {
            $this->status = self::STATUS_PAID;
            $this->paid_at = time();
        } else {
            $this->status = self::STATUS_PARTIALLY_PAID;
        }

        $this->save(false, ['paid_amount', 'due_amount', 'status', 'paid_at', 'updated_at']);

        return $payment;
    }

    /**
     * Cancel invoice
     *
     * @return bool
     */
    public function cancel()
    {
        if ($this->status === self::STATUS_PAID) {
            return false;
        }

        $this->status = self::STATUS_CANCELED;
        $this->canceled_at = time();
        return $this->save(false, ['status', 'canceled_at', 'updated_at']);
    }

    /**
     * Void invoice
     *
     * @return bool
     */
    public function void()
    {
        $this->status = self::STATUS_VOID;
        return $this->save(false, ['status', 'updated_at']);
    }

    /**
     * Update overdue status
     *
     * @return bool
     */
    public function updateOverdueStatus()
    {
        if ($this->isOverdue() && !in_array($this->status, [self::STATUS_OVERDUE, self::STATUS_PAID, self::STATUS_CANCELED, self::STATUS_VOID])) {
            $this->status = self::STATUS_OVERDUE;
            return $this->save(false, ['status', 'updated_at']);
        }
        return true;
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
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_DRAFT => 'bg-secondary',
            self::STATUS_SENT => 'bg-info',
            self::STATUS_VIEWED => 'bg-info',
            self::STATUS_PAID => 'bg-success',
            self::STATUS_PARTIALLY_PAID => 'bg-warning',
            self::STATUS_OVERDUE => 'bg-danger',
            self::STATUS_CANCELED => 'bg-secondary',
            self::STATUS_VOID => 'bg-dark',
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
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_SENT => T::t('Sent'),
            self::STATUS_VIEWED => T::t('Viewed'),
            self::STATUS_PAID => T::t('Paid'),
            self::STATUS_PARTIALLY_PAID => T::t('Partially Paid'),
            self::STATUS_OVERDUE => T::t('Overdue'),
            self::STATUS_CANCELED => T::t('Canceled'),
            self::STATUS_VOID => T::t('Void'),
        ];
    }

    /**
     * Generate invoice number
     *
     * @param int|null $organizationId
     * @return string
     */
    public static function generateInvoiceNumber($organizationId = null)
    {
        $prefix = 'INV';
        if ($organizationId) {
            $prefix = 'I' . $organizationId;
        }

        $year = date('Y');
        $month = date('m');

        // Get next sequence number for this month
        $lastInvoice = self::find()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['like', 'invoice_number', $prefix . '-' . $year . $month])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if ($lastInvoice) {
            $parts = explode('-', $lastInvoice->invoice_number);
            $sequence = (int) end($parts) + 1;
        } else {
            $sequence = 1;
        }

        return sprintf('%s-%s%s-%04d', $prefix, $year, $month, $sequence);
    }

    /**
     * Create from order
     *
     * @param ShopOrder $order
     * @return static|null
     */
    public static function createFromOrder($order)
    {
        $invoice = new self();
        $invoice->organization_id = $order->organization_id;
        $invoice->invoice_number = self::generateInvoiceNumber($order->organization_id);
        $invoice->user_id = $order->user_id;
        $invoice->order_id = $order->id;
        $invoice->customer_email = $order->customer_email;
        $invoice->customer_name = $order->customer_name;
        $invoice->billing_address = $order->billing_address;
        $invoice->subtotal = $order->subtotal;
        $invoice->discount_amount = $order->discount_amount;
        $invoice->tax_amount = $order->tax_amount;
        $invoice->total = $order->total;
        $invoice->currency = $order->currency;
        $invoice->due_amount = $order->total;
        $invoice->issue_date = time();
        $invoice->due_date = time() + (30 * 86400); // 30 days

        if (!$invoice->save()) {
            return null;
        }

        // Create items from order items
        foreach ($order->items as $orderItem) {
            $item = new InvoiceItem();
            $item->invoice_id = $invoice->id;
            $item->product_id = $orderItem->product_id;
            $item->description = $orderItem->getDisplayName();
            $item->quantity = $orderItem->quantity;
            $item->unit_price = $orderItem->unit_price;
            $item->discount = $orderItem->discount;
            $item->tax_rate = $orderItem->tax_rate;
            $item->tax_amount = $orderItem->tax_amount;
            $item->subtotal = $orderItem->subtotal;
            $item->total = $orderItem->total;
            $item->save();
        }

        return $invoice;
    }
}
