<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ShopCoupon model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $code
 * @property string|null $name
 * @property string|null $description
 * @property string $type
 * @property float $value
 * @property string $currency
 * @property float|null $minimum_order
 * @property float|null $maximum_discount
 * @property int|null $usage_limit
 * @property int $usage_limit_per_user
 * @property int $used_count
 * @property string $applies_to
 * @property string|null $applicable_ids
 * @property int $exclude_sale_items
 * @property int $first_order_only
 * @property int|null $starts_at
 * @property int|null $expires_at
 * @property int $status
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $createdBy
 */
class ShopCoupon extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Type constants
     */
    const TYPE_PERCENTAGE = 'percentage';
    const TYPE_FIXED = 'fixed';
    const TYPE_FREE_SHIPPING = 'free_shipping';

    /**
     * Applies to constants
     */
    const APPLIES_ALL = 'all';
    const APPLIES_CATEGORIES = 'categories';
    const APPLIES_PRODUCTS = 'products';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%shop_coupon}}';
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
            [['code', 'type', 'value'], 'required'],
            [['organization_id', 'usage_limit', 'usage_limit_per_user', 'used_count'], 'integer'],
            [['exclude_sale_items', 'first_order_only', 'status', 'created_by'], 'integer'],
            [['starts_at', 'expires_at', 'created_at', 'updated_at'], 'integer'],
            [['value', 'minimum_order', 'maximum_discount'], 'number'],
            [['description'], 'string'],
            [['code'], 'string', 'max' => 50],
            [['name'], 'string', 'max' => 255],
            [['currency'], 'string', 'max' => 3],
            [['applicable_ids'], 'safe'],
            [['type'], 'in', 'range' => [self::TYPE_PERCENTAGE, self::TYPE_FIXED, self::TYPE_FREE_SHIPPING]],
            [['applies_to'], 'in', 'range' => [self::APPLIES_ALL, self::APPLIES_CATEGORIES, self::APPLIES_PRODUCTS]],
            [['code'], 'unique', 'targetAttribute' => ['code', 'organization_id']],
            [['code'], 'filter', 'filter' => 'strtoupper'],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['type'], 'default', 'value' => self::TYPE_PERCENTAGE],
            [['applies_to'], 'default', 'value' => self::APPLIES_ALL],
            [['currency'], 'default', 'value' => 'EUR'],
            [['usage_limit_per_user'], 'default', 'value' => 1],
            [['used_count'], 'default', 'value' => 0],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            ['value', 'validateValue'],
        ];
    }

    /**
     * Validate value based on type
     */
    public function validateValue($attribute)
    {
        if ($this->type === self::TYPE_PERCENTAGE) {
            if ($this->value < 0 || $this->value > 100) {
                $this->addError($attribute, T::t('Percentage must be between 0 and 100.'));
            }
        } elseif ($this->type === self::TYPE_FIXED) {
            if ($this->value < 0) {
                $this->addError($attribute, T::t('Amount must be positive.'));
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
            'organization_id' => T::t('Organization'),
            'code' => T::t('Code'),
            'name' => T::t('Name'),
            'description' => T::t('Description'),
            'type' => T::t('Type'),
            'value' => T::t('Value'),
            'currency' => T::t('Currency'),
            'minimum_order' => T::t('Minimum Order'),
            'maximum_discount' => T::t('Maximum Discount'),
            'usage_limit' => T::t('Usage Limit'),
            'usage_limit_per_user' => T::t('Limit Per User'),
            'used_count' => T::t('Times Used'),
            'applies_to' => T::t('Applies To'),
            'applicable_ids' => T::t('Applicable Items'),
            'exclude_sale_items' => T::t('Exclude Sale Items'),
            'first_order_only' => T::t('First Order Only'),
            'starts_at' => T::t('Starts At'),
            'expires_at' => T::t('Expires At'),
            'status' => T::t('Status'),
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
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active coupons
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find by code
     *
     * @param string $code
     * @param int|null $organizationId
     * @return static|null
     */
    public static function findByCode($code, $organizationId = null)
    {
        return self::findActive()
            ->andWhere(['code' => strtoupper($code), 'organization_id' => $organizationId])
            ->one();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if coupon is valid
     *
     * @param float $orderTotal
     * @param int|null $userId
     * @return bool|string True if valid, error message if not
     */
    public function validate($orderTotal = 0, $userId = null)
    {
        // Check status
        if ($this->status !== self::STATUS_ACTIVE) {
            return T::t('This coupon is no longer active.');
        }

        // Check date validity
        $now = time();
        if ($this->starts_at && $now < $this->starts_at) {
            return T::t('This coupon is not yet valid.');
        }

        if ($this->expires_at && $now > $this->expires_at) {
            return T::t('This coupon has expired.');
        }

        // Check usage limit
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return T::t('This coupon has reached its usage limit.');
        }

        // Check user usage limit
        if ($userId && $this->usage_limit_per_user > 0) {
            $userUsage = ShopOrder::find()
                ->where(['user_id' => $userId, 'coupon_id' => $this->id])
                ->andWhere(['not in', 'status', ['canceled', 'refunded']])
                ->count();

            if ($userUsage >= $this->usage_limit_per_user) {
                return T::t('You have already used this coupon the maximum number of times.');
            }
        }

        // Check minimum order
        if ($this->minimum_order !== null && $orderTotal < $this->minimum_order) {
            return strtr(T::t('Minimum order amount is {amount}.'), [
                '{amount}' => Yii::$app->formatter->asCurrency($this->minimum_order, $this->currency),
            ]);
        }

        // Check first order only
        if ($this->first_order_only && $userId) {
            $hasOrders = ShopOrder::find()
                ->where(['user_id' => $userId])
                ->andWhere(['not in', 'status', ['canceled', 'refunded']])
                ->exists();

            if ($hasOrders) {
                return T::t('This coupon is only valid for first orders.');
            }
        }

        return true;
    }

    /**
     * Calculate discount
     *
     * @param float $amount Subtotal or item price
     * @param array $items Cart items for product/category checking
     * @return float
     */
    public function calculateDiscount($amount, $items = [])
    {
        $discount = 0;

        switch ($this->type) {
            case self::TYPE_PERCENTAGE:
                $discount = $amount * ($this->value / 100);
                break;

            case self::TYPE_FIXED:
                $discount = $this->value;
                break;

            case self::TYPE_FREE_SHIPPING:
                // Shipping discount handled separately
                return 0;
        }

        // Apply maximum discount cap
        if ($this->maximum_discount !== null && $discount > $this->maximum_discount) {
            $discount = $this->maximum_discount;
        }

        // Don't exceed order amount
        if ($discount > $amount) {
            $discount = $amount;
        }

        return round($discount, 2);
    }

    /**
     * Check if coupon applies to product
     *
     * @param Product $product
     * @return bool
     */
    public function appliesToProduct($product)
    {
        if ($this->applies_to === self::APPLIES_ALL) {
            // Check exclude sale items
            if ($this->exclude_sale_items && $product->isOnSale()) {
                return false;
            }
            return true;
        }

        $applicableIds = $this->getApplicableIdsArray();
        if (empty($applicableIds)) {
            return false;
        }

        if ($this->applies_to === self::APPLIES_PRODUCTS) {
            return in_array($product->id, $applicableIds);
        }

        if ($this->applies_to === self::APPLIES_CATEGORIES) {
            return in_array($product->category_id, $applicableIds);
        }

        return false;
    }

    /**
     * Check if free shipping
     *
     * @return bool
     */
    public function isFreeShipping()
    {
        return $this->type === self::TYPE_FREE_SHIPPING;
    }

    /**
     * Increment usage count
     *
     * @return bool
     */
    public function incrementUsage()
    {
        return $this->updateCounters(['used_count' => 1]);
    }

    /**
     * Decrement usage count
     *
     * @return bool
     */
    public function decrementUsage()
    {
        if ($this->used_count > 0) {
            return $this->updateCounters(['used_count' => -1]);
        }
        return true;
    }

    /**
     * Get applicable IDs array
     *
     * @return array
     */
    public function getApplicableIdsArray()
    {
        if (empty($this->applicable_ids)) {
            return [];
        }

        if (is_string($this->applicable_ids)) {
            $decoded = Json::decode($this->applicable_ids);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->applicable_ids) ? $this->applicable_ids : [];
    }

    /**
     * Set applicable IDs array
     *
     * @param array $ids
     */
    public function setApplicableIdsArray($ids)
    {
        $this->applicable_ids = is_array($ids) ? Json::encode($ids) : null;
    }

    /**
     * Get discount display
     *
     * @return string
     */
    public function getDiscountDisplay()
    {
        switch ($this->type) {
            case self::TYPE_PERCENTAGE:
                return $this->value . '%';
            case self::TYPE_FIXED:
                return Yii::$app->formatter->asCurrency($this->value, $this->currency);
            case self::TYPE_FREE_SHIPPING:
                return T::t('Free Shipping');
            default:
                return '';
        }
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
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $types = self::getTypeOptions();
        return $types[$this->type] ?? T::t('Unknown');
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
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_PERCENTAGE => T::t('Percentage'),
            self::TYPE_FIXED => T::t('Fixed Amount'),
            self::TYPE_FREE_SHIPPING => T::t('Free Shipping'),
        ];
    }

    /**
     * Get applies to options
     *
     * @return array
     */
    public static function getAppliesToOptions()
    {
        return [
            self::APPLIES_ALL => T::t('All Products'),
            self::APPLIES_CATEGORIES => T::t('Specific Categories'),
            self::APPLIES_PRODUCTS => T::t('Specific Products'),
        ];
    }

    /**
     * Generate random code
     *
     * @param int $length
     * @return string
     */
    public static function generateCode($length = 8)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $code;
    }
}
