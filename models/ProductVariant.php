<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ProductVariant model
 *
 * @property int $id
 * @property int $product_id
 * @property string|null $sku
 * @property string $name
 * @property string $options
 * @property float|null $price
 * @property float|null $compare_price
 * @property float|null $cost_price
 * @property int $quantity
 * @property float|null $weight
 * @property string|null $image
 * @property int $is_default
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Product $product
 */
class ProductVariant extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 5;
    const STATUS_ACTIVE = 10;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%product_variant}}';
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
            [['product_id', 'name', 'options'], 'required'],
            [['product_id', 'quantity', 'is_default', 'sort_order', 'status'], 'integer'],
            [['price', 'compare_price', 'cost_price', 'weight'], 'number'],
            [['sku'], 'string', 'max' => 100],
            [['name'], 'string', 'max' => 255],
            [['image'], 'string', 'max' => 500],
            [['options'], 'safe'],
            [['sku'], 'unique', 'when' => function ($model) {
                return !empty($model->sku);
            }],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['quantity'], 'default', 'value' => 0],
            [['sort_order'], 'default', 'value' => 0],
            [['is_default'], 'default', 'value' => 0],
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
            'product_id' => T::t('Product'),
            'sku' => T::t('SKU'),
            'name' => T::t('Name'),
            'options' => T::t('Options'),
            'price' => T::t('Price'),
            'compare_price' => T::t('Compare Price'),
            'cost_price' => T::t('Cost Price'),
            'quantity' => T::t('Quantity'),
            'weight' => T::t('Weight'),
            'image' => T::t('Image'),
            'is_default' => T::t('Default'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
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
    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active variants
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find by SKU
     *
     * @param string $sku
     * @return static|null
     */
    public static function findBySku($sku)
    {
        return self::findActive()->andWhere(['sku' => $sku])->one();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status == self::STATUS_ACTIVE;
    }

    /**
     * Check if in stock
     *
     * @param int $qty
     * @return bool
     */
    public function isInStock($qty = 1)
    {
        $product = $this->product;
        if (!$product || !$product->track_inventory) {
            return true;
        }

        if ($product->allow_backorder) {
            return true;
        }

        return $this->quantity >= $qty;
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
     * Set options array
     *
     * @param array $options
     */
    public function setOptionsArray($options)
    {
        $this->options = is_array($options) ? Json::encode($options) : null;
    }

    /**
     * Get effective price
     *
     * @return float
     */
    public function getEffectivePrice()
    {
        if ($this->price !== null) {
            return $this->price;
        }

        return $this->product ? $this->product->price : 0;
    }

    /**
     * Get formatted price
     *
     * @return string
     */
    public function getFormattedPrice()
    {
        $price = $this->getEffectivePrice();
        $currency = $this->product ? $this->product->currency : 'EUR';
        return Yii::$app->formatter->asCurrency($price, $currency);
    }

    /**
     * Check if on sale
     *
     * @return bool
     */
    public function isOnSale()
    {
        $effectivePrice = $this->getEffectivePrice();
        $comparePrice = $this->compare_price ?? ($this->product ? $this->product->compare_price : null);

        return $comparePrice !== null && $comparePrice > $effectivePrice;
    }

    /**
     * Generate name from options
     *
     * @param array $options
     * @return string
     */
    public static function generateNameFromOptions($options)
    {
        if (empty($options)) {
            return '';
        }

        return implode(' / ', array_values($options));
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
}
