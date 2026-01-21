<?php

namespace app\helpers;

use Yii;
use app\models\Product;
use app\models\ProductCategory;
use app\models\Cart;
use app\models\ShopOrder;
use app\models\ShopCoupon;
use app\helpers\ActivityLogHelper;
use app\helpers\FlashHelper;

/**
 * ShopHelper
 *
 * Helper class for shop functionality.
 *
 * Usage:
 *   // Check if shop is enabled
 *   if (ShopHelper::isEnabled()) { ... }
 *
 *   // Get products
 *   $products = ShopHelper::getProducts(12);
 *   $featured = ShopHelper::getFeatured(4);
 *
 *   // Cart operations
 *   ShopHelper::addToCart($productId, 1, $variantId);
 *   $cartItems = ShopHelper::getCart();
 *   $total = ShopHelper::getCartTotal();
 *
 *   // Apply coupon
 *   $result = ShopHelper::applyCoupon('CODE123');
 *
 * Configuration (params.php):
 *   'shop' => [
 *       'enabled' => true,
 *       'currency' => 'EUR',
 *       'taxRate' => 20,
 *       'taxIncluded' => true,
 *   ]
 */
class ShopHelper
{
    /**
     * Check if shop feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['shop'] ?? false;
    }

    /**
     * Get configuration value
     * Checks database settings first for simple keys, then falls back to params.php
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['shop'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            // Map camelCase to snake_case for DB key
            $dbKey = 'shop_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private static function camelToSnake($input)
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    /**
     * Get default currency
     *
     * @return string
     */
    public static function getDefaultCurrency()
    {
        return ConfigHelper::getShopCurrency();
    }

    /**
     * Get default tax rate
     *
     * @return float
     */
    public static function getDefaultTaxRate()
    {
        return ConfigHelper::getShopTaxRate();
    }

    // -------------------------------------------------------------------------
    // Products
    // -------------------------------------------------------------------------

    /**
     * Get products
     *
     * @param int $limit
     * @param int|null $categoryId
     * @param int|null $organizationId
     * @return Product[]
     */
    public static function getProducts($limit = 12, $categoryId = null, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $query = Product::findVisible()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit);

        if ($categoryId) {
            $category = ProductCategory::findOne($categoryId);
            if ($category) {
                $categoryIds = $category->getDescendantIds();
                $query->andWhere(['category_id' => $categoryIds]);
            }
        }

        return $query->all();
    }

    /**
     * Get featured products
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return Product[]
     */
    public static function getFeatured($limit = 4, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return Product::findFeatured()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get products on sale
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return Product[]
     */
    public static function getOnSale($limit = 8, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return Product::findVisible()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['not', ['compare_price' => null]])
            ->andWhere('compare_price > price')
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get new products
     *
     * @param int $limit
     * @param int $withinDays
     * @param int|null $organizationId
     * @return Product[]
     */
    public static function getNew($limit = 8, $withinDays = 30, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $since = time() - ($withinDays * 86400);

        return Product::findVisible()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['>=', 'published_at', $since])
            ->orderBy(['published_at' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get bestsellers
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return Product[]
     */
    public static function getBestsellers($limit = 8, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return Product::findVisible()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['>', 'sales_count', 0])
            ->orderBy(['sales_count' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Search products
     *
     * @param string $query
     * @param int $limit
     * @param int|null $organizationId
     * @return Product[]
     */
    public static function search($query, $limit = 20, $organizationId = null)
    {
        if (!self::isEnabled() || empty($query)) {
            return [];
        }

        return Product::findVisible()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere([
                'or',
                ['like', 'name', $query],
                ['like', 'short_description', $query],
                ['like', 'sku', $query],
            ])
            ->orderBy(['name' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get product by slug
     *
     * @param string $slug
     * @param int|null $organizationId
     * @return Product|null
     */
    public static function getBySlug($slug, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return Product::findBySlug($slug, $organizationId);
    }

    // -------------------------------------------------------------------------
    // Categories
    // -------------------------------------------------------------------------

    /**
     * Get categories
     *
     * @param int|null $organizationId
     * @return ProductCategory[]
     */
    public static function getCategories($organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return ProductCategory::findRoots()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->all();
    }

    /**
     * Get category tree
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getCategoryTree($organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return ProductCategory::getTree($organizationId);
    }

    // -------------------------------------------------------------------------
    // Cart
    // -------------------------------------------------------------------------

    /**
     * Add item to cart
     *
     * @param int $productId
     * @param int $quantity
     * @param int|null $variantId
     * @param array $options
     * @param int|null $organizationId
     * @return Cart|null
     */
    public static function addToCart($productId, $quantity = 1, $variantId = null, $options = [], $organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $item = Cart::addItem($productId, $quantity, $variantId, $options, $organizationId);

        if ($item) {
            FlashHelper::success(T::t('Item added to cart.'));
        }

        return $item;
    }

    /**
     * Get cart items
     *
     * @param int|null $organizationId
     * @return Cart[]
     */
    public static function getCart($organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return Cart::getItems($organizationId);
    }

    /**
     * Get cart count
     *
     * @param int|null $organizationId
     * @return int
     */
    public static function getCartCount($organizationId = null)
    {
        if (!self::isEnabled()) {
            return 0;
        }

        return Cart::getCount($organizationId);
    }

    /**
     * Get cart total
     *
     * @param int|null $organizationId
     * @return float
     */
    public static function getCartTotal($organizationId = null)
    {
        if (!self::isEnabled()) {
            return 0;
        }

        return Cart::getTotal($organizationId);
    }

    /**
     * Update cart item quantity
     *
     * @param int $cartId
     * @param int $quantity
     * @return bool
     */
    public static function updateCartQuantity($cartId, $quantity)
    {
        if (!self::isEnabled()) {
            return false;
        }

        return Cart::updateQuantity($cartId, $quantity);
    }

    /**
     * Remove item from cart
     *
     * @param int $cartId
     * @return bool
     */
    public static function removeFromCart($cartId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $result = Cart::removeItem($cartId);

        if ($result) {
            FlashHelper::success(T::t('Item removed from cart.'));
        }

        return $result;
    }

    /**
     * Clear cart
     *
     * @param int|null $organizationId
     * @return int
     */
    public static function clearCart($organizationId = null)
    {
        if (!self::isEnabled()) {
            return 0;
        }

        $count = Cart::clearCart($organizationId);

        if ($count > 0) {
            ActivityLogHelper::log(
                'cart_cleared',
                'cart',
                null,
                [
                    'items_count' => $count,
                    'organization_id' => $organizationId,
                ]
            );

            FlashHelper::success(T::t('Cart cleared.'));
        }

        return $count;
    }

    // -------------------------------------------------------------------------
    // Coupons
    // -------------------------------------------------------------------------

    /**
     * Validate coupon code
     *
     * @param string $code
     * @param float $orderTotal
     * @param int|null $userId
     * @param int|null $organizationId
     * @return array ['valid' => bool, 'message' => string, 'coupon' => ShopCoupon|null]
     */
    public static function validateCoupon($code, $orderTotal = 0, $userId = null, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return ['valid' => false, 'message' => T::t('Shop is not enabled.'), 'coupon' => null];
        }

        $coupon = ShopCoupon::findByCode($code, $organizationId);
        if (!$coupon) {
            return ['valid' => false, 'message' => T::t('Invalid coupon code.'), 'coupon' => null];
        }

        $result = $coupon->validate($orderTotal, $userId);
        if ($result !== true) {
            return ['valid' => false, 'message' => $result, 'coupon' => null];
        }

        return ['valid' => true, 'message' => T::t('Coupon applied successfully.'), 'coupon' => $coupon];
    }

    /**
     * Calculate coupon discount
     *
     * @param ShopCoupon $coupon
     * @param float $subtotal
     * @param Cart[] $cartItems
     * @return float
     */
    public static function calculateCouponDiscount($coupon, $subtotal, $cartItems = [])
    {
        if (!self::isEnabled()) {
            return 0;
        }

        return $coupon->calculateDiscount($subtotal, $cartItems);
    }

    // -------------------------------------------------------------------------
    // Orders
    // -------------------------------------------------------------------------

    /**
     * Create order from cart
     *
     * @param array $orderData Customer and shipping data
     * @param int|null $organizationId
     * @return ShopOrder|null
     */
    public static function createOrder($orderData, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        $cartItems = self::getCart($organizationId);
        if (empty($cartItems)) {
            return null;
        }

        $orderData['organization_id'] = $organizationId;

        $order = ShopOrder::createFromCart($cartItems, $orderData);
        if ($order) {
            // Log order creation
            ActivityLogHelper::log(
                'shop_order_created',
                'shop_order',
                $order->id,
                [
                    'order_number' => $order->order_number,
                    'customer_id' => $order->customer_id,
                    'total' => $order->total,
                    'items_count' => count($cartItems),
                    'organization_id' => $organizationId,
                ]
            );

            FlashHelper::success(T::t('Order created successfully.'));

            // Clear cart after successful order
            self::clearCart($organizationId);
        }

        return $order;
    }

    /**
     * Get order by number
     *
     * @param string $orderNumber
     * @return ShopOrder|null
     */
    public static function getOrder($orderNumber)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return ShopOrder::findByOrderNumber($orderNumber);
    }

    /**
     * Get user orders
     *
     * @param int|null $userId
     * @param int $limit
     * @return ShopOrder[]
     */
    public static function getUserOrders($userId = null, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $userId = $userId ?? (Yii::$app->user->id ?? null);
        if (!$userId) {
            return [];
        }

        return ShopOrder::findByUser($userId)
            ->limit($limit)
            ->all();
    }

    // -------------------------------------------------------------------------
    // Formatting
    // -------------------------------------------------------------------------

    /**
     * Format price
     *
     * @param float $amount
     * @param string|null $currency
     * @return string
     */
    public static function formatPrice($amount, $currency = null)
    {
        $currency = $currency ?? self::getDefaultCurrency();
        return Yii::$app->formatter->asCurrency($amount, $currency);
    }

    // -------------------------------------------------------------------------
    // Statistics
    // -------------------------------------------------------------------------

    /**
     * Get shop statistics
     *
     * @param int|null $organizationId
     * @param string $period day|week|month|year
     * @return array
     */
    public static function getStats($organizationId = null, $period = 'month')
    {
        if (!self::isEnabled()) {
            return [];
        }

        // Calculate period start
        switch ($period) {
            case 'day':
                $start = strtotime('today');
                break;
            case 'week':
                $start = strtotime('monday this week');
                break;
            case 'year':
                $start = strtotime('first day of January');
                break;
            case 'month':
            default:
                $start = strtotime('first day of this month');
                break;
        }

        $orderQuery = ShopOrder::find()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['>=', 'created_at', $start])
            ->andWhere(['not in', 'status', ['canceled', 'refunded']]);

        $productCount = Product::findActive()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->count();

        return [
            'totalOrders' => (int) (clone $orderQuery)->count(),
            'totalRevenue' => (float) (clone $orderQuery)->andWhere(['payment_status' => 'paid'])->sum('total') ?? 0,
            'averageOrderValue' => (float) (clone $orderQuery)->andWhere(['payment_status' => 'paid'])->average('total') ?? 0,
            'pendingOrders' => (int) (clone $orderQuery)->andWhere(['status' => 'pending'])->count(),
            'productCount' => (int) $productCount,
        ];
    }
}
