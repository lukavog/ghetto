<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ShopOrderItem model
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property int|null $variant_id
 * @property string|null $sku
 * @property string $name
 * @property string|null $variant_name
 * @property int $quantity
 * @property float $unit_price
 * @property float $discount
 * @property float|null $tax_rate
 * @property float $tax_amount
 * @property float $subtotal
 * @property float $total
 * @property string|null $options
 * @property string $type
 * @property string|null $digital_file
 * @property int $download_count
 * @property int|null $download_expires_at
 * @property string $fulfillment_status
 * @property int $created_at
 *
 * @property ShopOrder $order
 * @property Product $product
 * @property ProductVariant $variant
 */
class ShopOrderItem extends ActiveRecord
{
    /**
     * Fulfillment status constants
     */
    const FULFILLMENT_PENDING = 'pending';
    const FULFILLMENT_PROCESSING = 'processing';
    const FULFILLMENT_SHIPPED = 'shipped';
    const FULFILLMENT_DELIVERED = 'delivered';
    const FULFILLMENT_CANCELED = 'canceled';

    /**
     * Type constants
     */
    const TYPE_PHYSICAL = 'physical';
    const TYPE_DIGITAL = 'digital';
    const TYPE_SERVICE = 'service';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%shop_order_item}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'updatedAtAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['order_id', 'name', 'quantity', 'unit_price', 'subtotal', 'total'], 'required'],
            [['order_id', 'product_id', 'variant_id', 'quantity', 'download_count', 'download_expires_at', 'created_at'], 'integer'],
            [['unit_price', 'discount', 'tax_rate', 'tax_amount', 'subtotal', 'total'], 'number'],
            [['sku'], 'string', 'max' => 100],
            [['name', 'variant_name'], 'string', 'max' => 255],
            [['digital_file'], 'string', 'max' => 500],
            [['options'], 'safe'],
            [['type'], 'in', 'range' => [self::TYPE_PHYSICAL, self::TYPE_DIGITAL, self::TYPE_SERVICE]],
            [['fulfillment_status'], 'in', 'range' => array_keys(self::getFulfillmentStatusOptions())],
            [['type'], 'default', 'value' => self::TYPE_PHYSICAL],
            [['fulfillment_status'], 'default', 'value' => self::FULFILLMENT_PENDING],
            [['quantity'], 'default', 'value' => 1],
            [['discount', 'tax_amount', 'download_count'], 'default', 'value' => 0],
            [['order_id'], 'exist', 'skipOnError' => true, 'targetClass' => ShopOrder::class, 'targetAttribute' => ['order_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => Product::class, 'targetAttribute' => ['product_id' => 'id']],
            [['variant_id'], 'exist', 'skipOnError' => true, 'targetClass' => ProductVariant::class, 'targetAttribute' => ['variant_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'order_id' => T::t('Order'),
            'product_id' => T::t('Product'),
            'variant_id' => T::t('Variant'),
            'sku' => T::t('SKU'),
            'name' => T::t('Name'),
            'variant_name' => T::t('Variant'),
            'quantity' => T::t('Quantity'),
            'unit_price' => T::t('Unit Price'),
            'discount' => T::t('Discount'),
            'tax_rate' => T::t('Tax Rate'),
            'tax_amount' => T::t('Tax'),
            'subtotal' => T::t('Subtotal'),
            'total' => T::t('Total'),
            'options' => T::t('Options'),
            'type' => T::t('Type'),
            'digital_file' => T::t('Digital File'),
            'download_count' => T::t('Downloads'),
            'download_expires_at' => T::t('Download Expires'),
            'fulfillment_status' => T::t('Fulfillment'),
            'created_at' => T::t('Created At'),
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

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
    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getVariant()
    {
        return $this->hasOne(ProductVariant::class, ['id' => 'variant_id']);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if is physical product
     *
     * @return bool
     */
    public function isPhysical()
    {
        return $this->type === self::TYPE_PHYSICAL;
    }

    /**
     * Check if is digital product
     *
     * @return bool
     */
    public function isDigital()
    {
        return $this->type === self::TYPE_DIGITAL;
    }

    /**
     * Check if is service
     *
     * @return bool
     */
    public function isService()
    {
        return $this->type === self::TYPE_SERVICE;
    }

    /**
     * Check if can download
     *
     * @return bool
     */
    public function canDownload()
    {
        if (!$this->isDigital() || empty($this->digital_file)) {
            return false;
        }

        // Check order is paid
        if (!$this->order || !$this->order->isPaid()) {
            return false;
        }

        // Check download limit
        $product = $this->product;
        if ($product && $product->download_limit !== null) {
            if ($this->download_count >= $product->download_limit) {
                return false;
            }
        }

        // Check expiry
        if ($this->download_expires_at !== null && time() > $this->download_expires_at) {
            return false;
        }

        return true;
    }

    /**
     * Increment download count
     *
     * @return bool
     */
    public function incrementDownload()
    {
        return $this->updateCounters(['download_count' => 1]);
    }

    /**
     * Get options array
     *
     * @return array
     */
    public function getOptionsArray()
    {
        if (empty($this->options)) {
            return [];
        }

        if (is_string($this->options)) {
            $decoded = Json::decode($this->options);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->options) ? $this->options : [];
    }

    /**
     * Get display name
     *
     * @return string
     */
    public function getDisplayName()
    {
        $name = $this->name;
        if ($this->variant_name) {
            $name .= ' - ' . $this->variant_name;
        }
        return $name;
    }

    /**
     * Get formatted unit price
     *
     * @return string
     */
    public function getFormattedUnitPrice()
    {
        $currency = $this->order ? $this->order->currency : 'EUR';
        return Yii::$app->formatter->asCurrency($this->unit_price, $currency);
    }

    /**
     * Get formatted total
     *
     * @return string
     */
    public function getFormattedTotal()
    {
        $currency = $this->order ? $this->order->currency : 'EUR';
        return Yii::$app->formatter->asCurrency($this->total, $currency);
    }

    /**
     * Mark as shipped
     *
     * @return bool
     */
    public function markShipped()
    {
        $this->fulfillment_status = self::FULFILLMENT_SHIPPED;
        return $this->save(false, ['fulfillment_status']);
    }

    /**
     * Mark as delivered
     *
     * @return bool
     */
    public function markDelivered()
    {
        $this->fulfillment_status = self::FULFILLMENT_DELIVERED;
        return $this->save(false, ['fulfillment_status']);
    }

    /**
     * Get fulfillment status label
     *
     * @return string
     */
    public function getFulfillmentStatusLabel()
    {
        $statuses = self::getFulfillmentStatusOptions();
        return $statuses[$this->fulfillment_status] ?? T::t('Unknown');
    }

    /**
     * Get fulfillment status options
     *
     * @return array
     */
    public static function getFulfillmentStatusOptions()
    {
        return [
            self::FULFILLMENT_PENDING => T::t('Pending'),
            self::FULFILLMENT_PROCESSING => T::t('Processing'),
            self::FULFILLMENT_SHIPPED => T::t('Shipped'),
            self::FULFILLMENT_DELIVERED => T::t('Delivered'),
            self::FULFILLMENT_CANCELED => T::t('Canceled'),
        ];
    }

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_PHYSICAL => T::t('Physical'),
            self::TYPE_DIGITAL => T::t('Digital'),
            self::TYPE_SERVICE => T::t('Service'),
        ];
    }

    /**
     * Create from cart item
     *
     * @param int $orderId
     * @param Cart $cartItem
     * @return static|null
     */
    public static function createFromCart($orderId, $cartItem)
    {
        $product = $cartItem->product;
        $variant = $cartItem->variant;

        if (!$product) {
            return null;
        }

        $item = new self();
        $item->order_id = $orderId;
        $item->product_id = $product->id;
        $item->variant_id = $variant ? $variant->id : null;
        $item->sku = $variant ? $variant->sku : $product->sku;
        $item->name = $product->name;
        $item->variant_name = $variant ? $variant->name : null;
        $item->quantity = $cartItem->quantity;
        $item->unit_price = $cartItem->price;
        $item->discount = 0;
        $item->tax_rate = $product->tax_rate;
        $item->tax_amount = 0; // Calculate based on tax settings
        $item->subtotal = $cartItem->price * $cartItem->quantity;
        $item->total = $item->subtotal + $item->tax_amount;
        $item->options = $cartItem->options;
        $item->type = $product->type;

        // Digital product settings
        if ($product->isDigital()) {
            $item->digital_file = $product->digital_file;

            if ($product->download_expiry) {
                $item->download_expires_at = time() + ($product->download_expiry * 86400);
            }
        }

        return $item->save() ? $item : null;
    }
}
