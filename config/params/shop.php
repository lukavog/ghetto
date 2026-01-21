<?php
/**
 * Shop Configuration
 * Part of params.php - see main file for DB override legend
 *
 * E-commerce shop system with products, cart, and orders.
 *
 * INTEGRATION POINTS:
 *   - Helper: ShopHelper (product queries, cart operations, orders)
 *   - Models: Product, ProductCategory, ProductVariant, Cart, ShopOrder, ShopOrderItem, ShopCoupon
 *   - Database: product, product_category, product_variant, cart, shop_order, shop_order_item, shop_coupon tables
 *   - Feature flag: features.shop enables/disables
 *
 * PRODUCT TYPES:
 *   - physical: Tangible goods requiring shipping
 *   - digital: Downloadable files (ebooks, software)
 *   - service: Service bookings (can integrate with booking system)
 *
 * CART BEHAVIOR:
 *   - Guest carts stored by session_id
 *   - User carts merged on login
 *   - Configurable expiry for abandoned carts
 *
 * USAGE:
 *   $products = ShopHelper::getProducts(12);
 *   $featured = ShopHelper::getFeatured(4);
 *   ShopHelper::addToCart($productId, 1, $variantId);
 *   $order = ShopHelper::createOrder($data);
 */

return [
    'enabled' => true,

    // -------------------------------------------------------------------------
    // General Settings
    // -------------------------------------------------------------------------
    // Settings marked with ⚙️ DB: can be overridden via Admin > Settings > Shop
    //
    'currency' => 'EUR',                    // ⚙️ DB: shop_currency
    'currencySymbol' => '€',                // ⚙️ DB: shop_currency_symbol
    'currencyPosition' => 'before',         // ⚙️ DB: shop_currency_position
    'currencies' => ['EUR', 'USD', 'GBP'],  // Supported currencies (params only)
    'taxRate' => 20,                        // ⚙️ DB: shop_tax_rate
    'taxIncluded' => true,                  // ⚙️ DB: shop_tax_included
    'taxLabel' => 'VAT',                    // ⚙️ DB: shop_tax_label

    // -------------------------------------------------------------------------
    // Product Settings
    // -------------------------------------------------------------------------
    // Complex configs stay in params.php (not DB-configurable)
    //
    'orderPrefix' => 'ORD',                 // ⚙️ DB: shop_order_prefix
    'products' => [
        'types' => ['physical', 'digital', 'service'],  // Enabled product types
        'allowVariants' => true,            // Enable product variants
        'trackInventory' => true,           // Enable inventory tracking
        'lowStockThreshold' => 5,           // ⚙️ DB: shop_low_stock_threshold
        'allowBackorder' => false,          // Allow orders when out of stock
        'maxImagesPerProduct' => 10,        // Max gallery images
    ],

    // -------------------------------------------------------------------------
    // Cart Settings
    // -------------------------------------------------------------------------
    //
    'cart' => [
        'guestCartExpiry' => 30,            // Days to keep guest carts
        'mergeOnLogin' => true,             // Merge guest cart to user on login
        'maxQuantityPerItem' => 99,         // Max quantity per line item
        'showMiniCart' => true,             // Show mini cart in header
    ],

    // -------------------------------------------------------------------------
    // Checkout Settings
    // -------------------------------------------------------------------------
    //
    'checkout' => [
        'allowGuestCheckout' => true,       // ⚙️ DB: shop_guest_checkout
        'requirePhone' => false,            // Require phone number
        'requireAddress' => true,           // Require shipping address
        'defaultShippingCost' => 0,         // Default shipping (0 = free)
        'freeShippingThreshold' => null,    // ⚙️ DB: shop_free_shipping_threshold
    ],

    // -------------------------------------------------------------------------
    // Order Settings
    // -------------------------------------------------------------------------
    //
    'orders' => [
        'numberPrefix' => 'ORD',            // Order number prefix
        'autoConfirm' => true,              // Auto-confirm after payment
        'sendConfirmationEmail' => true,    // Email order confirmation
        'sendShippingEmail' => true,        // Email when shipped
    ],

    // -------------------------------------------------------------------------
    // Coupon Settings
    // -------------------------------------------------------------------------
    //
    'coupons' => [
        'enabled' => true,                  // Enable coupon system
        'allowMultiple' => false,           // Allow multiple coupons per order
        'defaultExpiryDays' => 30,          // Default coupon expiry
    ],

    // -------------------------------------------------------------------------
    // Digital Products
    // -------------------------------------------------------------------------
    //
    'digital' => [
        'downloadLimit' => 5,               // Default max downloads per purchase
        'downloadExpiryDays' => 30,         // Default download expiry
        'storagePath' => '@app/runtime/downloads',  // Storage for digital files
    ],
];
