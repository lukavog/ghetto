<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * Cart model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $user_id
 * @property string|null $session_id
 * @property int $product_id
 * @property int|null $variant_id
 * @property int $quantity
 * @property float $price
 * @property string|null $options
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $user
 * @property Product $product
 * @property ProductVariant $variant
 */
class Cart extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%cart}}';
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
            [['product_id', 'quantity', 'price'], 'required'],
            [['organization_id', 'user_id', 'product_id', 'variant_id', 'quantity'], 'integer'],
            [['price'], 'number'],
            [['session_id'], 'string', 'max' => 64],
            [['options'], 'safe'],
            [['quantity'], 'integer', 'min' => 1],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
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
            'organization_id' => T::t('Organization'),
            'user_id' => T::t('User'),
            'session_id' => T::t('Session'),
            'product_id' => T::t('Product'),
            'variant_id' => T::t('Variant'),
            'quantity' => T::t('Quantity'),
            'price' => T::t('Price'),
            'options' => T::t('Options'),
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
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get cart items for current user/session
     *
     * @param int|null $organizationId
     * @return static[]
     */
    public static function getItems($organizationId = null)
    {
        $query = self::find()
            ->with(['product', 'variant'])
            ->orderBy(['created_at' => SORT_ASC]);

        if (!Yii::$app->user->isGuest) {
            $query->andWhere(['user_id' => Yii::$app->user->id]);
        } else {
            $sessionId = self::getSessionId();
            $query->andWhere(['session_id' => $sessionId]);
        }

        if ($organizationId !== null) {
            $query->andWhere(['organization_id' => $organizationId]);
        }

        return $query->all();
    }

    /**
     * Add item to cart
     *
     * @param int $productId
     * @param int $quantity
     * @param int|null $variantId
     * @param array $options
     * @param int|null $organizationId
     * @return static|null
     */
    public static function addItem($productId, $quantity = 1, $variantId = null, $options = [], $organizationId = null)
    {
        $product = Product::findOne($productId);
        if (!$product || !$product->isVisible()) {
            return null;
        }

        // Check stock
        if (!$product->isInStock($quantity)) {
            return null;
        }

        // Get price
        $price = $product->getEffectivePrice($variantId);

        // Check if item already exists
        $existing = self::findExisting($productId, $variantId, $options, $organizationId);

        if ($existing) {
            $existing->quantity += $quantity;
            $existing->price = $price;
            return $existing->save() ? $existing : null;
        }

        // Create new cart item
        $cart = new self();
        $cart->organization_id = $organizationId;
        $cart->product_id = $productId;
        $cart->variant_id = $variantId;
        $cart->quantity = $quantity;
        $cart->price = $price;
        $cart->options = !empty($options) ? Json::encode($options) : null;

        if (!Yii::$app->user->isGuest) {
            $cart->user_id = Yii::$app->user->id;
        } else {
            $cart->session_id = self::getSessionId();
        }

        return $cart->save() ? $cart : null;
    }

    /**
     * Find existing cart item
     *
     * @param int $productId
     * @param int|null $variantId
     * @param array $options
     * @param int|null $organizationId
     * @return static|null
     */
    public static function findExisting($productId, $variantId = null, $options = [], $organizationId = null)
    {
        $query = self::find()
            ->andWhere(['product_id' => $productId])
            ->andWhere(['variant_id' => $variantId])
            ->andWhere(['organization_id' => $organizationId]);

        if (!Yii::$app->user->isGuest) {
            $query->andWhere(['user_id' => Yii::$app->user->id]);
        } else {
            $query->andWhere(['session_id' => self::getSessionId()]);
        }

        $items = $query->all();

        // Check options match
        $optionsJson = !empty($options) ? Json::encode($options) : null;
        foreach ($items as $item) {
            if ($item->options === $optionsJson) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Update quantity
     *
     * @param int $cartId
     * @param int $quantity
     * @return bool
     */
    public static function updateQuantity($cartId, $quantity)
    {
        $cart = self::findUserCart($cartId);
        if (!$cart) {
            return false;
        }

        if ($quantity <= 0) {
            return $cart->delete() !== false;
        }

        // Check stock
        if (!$cart->product->isInStock($quantity)) {
            return false;
        }

        $cart->quantity = $quantity;
        return $cart->save();
    }

    /**
     * Remove item from cart
     *
     * @param int $cartId
     * @return bool
     */
    public static function removeItem($cartId)
    {
        $cart = self::findUserCart($cartId);
        if (!$cart) {
            return false;
        }

        return $cart->delete() !== false;
    }

    /**
     * Clear cart
     *
     * @param int|null $organizationId
     * @return int Number of deleted items
     */
    public static function clearCart($organizationId = null)
    {
        $condition = [];

        if (!Yii::$app->user->isGuest) {
            $condition['user_id'] = Yii::$app->user->id;
        } else {
            $condition['session_id'] = self::getSessionId();
        }

        if ($organizationId !== null) {
            $condition['organization_id'] = $organizationId;
        }

        return self::deleteAll($condition);
    }

    /**
     * Get cart count
     *
     * @param int|null $organizationId
     * @return int
     */
    public static function getCount($organizationId = null)
    {
        $query = self::find();

        if (!Yii::$app->user->isGuest) {
            $query->andWhere(['user_id' => Yii::$app->user->id]);
        } else {
            $query->andWhere(['session_id' => self::getSessionId()]);
        }

        if ($organizationId !== null) {
            $query->andWhere(['organization_id' => $organizationId]);
        }

        return (int) $query->sum('quantity');
    }

    /**
     * Get cart total
     *
     * @param int|null $organizationId
     * @return float
     */
    public static function getTotal($organizationId = null)
    {
        $items = self::getItems($organizationId);
        $total = 0;

        foreach ($items as $item) {
            $total += $item->getSubtotal();
        }

        return $total;
    }

    /**
     * Merge guest cart to user cart after login
     *
     * @param string $sessionId
     * @param int $userId
     */
    public static function mergeGuestCart($sessionId, $userId)
    {
        $guestItems = self::find()
            ->where(['session_id' => $sessionId])
            ->all();

        foreach ($guestItems as $item) {
            // Check if user already has this item
            $existing = self::find()
                ->where([
                    'user_id' => $userId,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'options' => $item->options,
                ])
                ->one();

            if ($existing) {
                $existing->quantity += $item->quantity;
                $existing->save(false);
                $item->delete();
            } else {
                $item->user_id = $userId;
                $item->session_id = null;
                $item->save(false);
            }
        }
    }

    /**
     * Clean old guest carts
     *
     * @param int $days
     * @return int
     */
    public static function cleanOldGuestCarts($days = 30)
    {
        $threshold = time() - ($days * 86400);
        return self::deleteAll([
            'and',
            ['user_id' => null],
            ['<', 'updated_at', $threshold],
        ]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Get subtotal
     *
     * @return float
     */
    public function getSubtotal()
    {
        return $this->price * $this->quantity;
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
        $name = $this->product ? $this->product->name : T::t('Unknown Product');

        if ($this->variant) {
            $name .= ' - ' . $this->variant->name;
        }

        return $name;
    }

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    /**
     * Get session ID
     *
     * @return string
     */
    protected static function getSessionId()
    {
        if (Yii::$app instanceof \yii\web\Application) {
            return Yii::$app->session->id;
        }
        return '';
    }

    /**
     * Find cart item belonging to current user
     *
     * @param int $cartId
     * @return static|null
     */
    protected static function findUserCart($cartId)
    {
        $query = self::find()->where(['id' => $cartId]);

        if (!Yii::$app->user->isGuest) {
            $query->andWhere(['user_id' => Yii::$app->user->id]);
        } else {
            $query->andWhere(['session_id' => self::getSessionId()]);
        }

        return $query->one();
    }
}
