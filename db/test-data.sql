-- ============================================================
-- TEST DATA - Additional Sample Data for Development
-- Run this after schema.sql
-- ============================================================

-- ============================================================
-- Phase 0: Organization (required for community and other org-scoped tables)
-- ============================================================

INSERT INTO `organization` (`id`, `name`, `slug`, `email`, `description`, `timezone`, `currency`, `locale`, `subscription_status`, `status`, `created_at`, `updated_at`, `created_by`) VALUES
(1, 'Demo Organization', 'demo-org', 'contact@demo-org.com', 'Default organization for testing and demonstration purposes.', 'Europe/Ljubljana', 'EUR', 'en', 'active', 10, UNIX_TIMESTAMP() - 86400*120, UNIX_TIMESTAMP(), 1);

-- Add superadmin as organization owner
INSERT INTO `organization_member` (`organization_id`, `user_id`, `role`, `joined_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'owner', UNIX_TIMESTAMP() - 86400*120, 'active', UNIX_TIMESTAMP() - 86400*120, UNIX_TIMESTAMP());

-- ============================================================
-- Phase 1: Content Comments
-- ============================================================

INSERT INTO `content_comment` (`content_id`, `parent_id`, `user_id`, `author_name`, `author_email`, `body`, `status`, `ip_address`, `created_at`, `updated_at`) VALUES
-- Comments on Blog Post 1 (Getting Started with Yii2)
(1, NULL, 4, NULL, NULL, 'Great introduction! This really helped me understand the basics of Yii2. Looking forward to more tutorials.', 10, '192.168.1.100', UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*5),
(1, NULL, 3, NULL, NULL, 'Very comprehensive guide. I especially liked the section about Gii code generation.', 10, '192.168.1.101', UNIX_TIMESTAMP() - 86400*4, UNIX_TIMESTAMP() - 86400*4),
(1, 1, 2, NULL, NULL, 'Glad you found it helpful! Stay tuned for more advanced topics.', 10, '192.168.1.102', UNIX_TIMESTAMP() - 86400*3, UNIX_TIMESTAMP() - 86400*3),
-- Guest comment
(1, NULL, NULL, 'John Developer', 'john.dev@example.com', 'Coming from Laravel, this comparison is really useful. Thanks!', 10, '192.168.1.103', UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2),

-- Comments on Blog Post 2 (Building Forms)
(2, NULL, 4, NULL, NULL, 'The validation rules section is exactly what I was looking for. Clear examples!', 10, '192.168.1.104', UNIX_TIMESTAMP() - 86400*3, UNIX_TIMESTAMP() - 86400*3),
(2, NULL, NULL, 'Sarah Coder', 'sarah@example.com', 'Could you also cover file uploads in forms?', 10, '192.168.1.105', UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2),

-- Comments on Blog Post 3 (Productivity Tips)
(3, NULL, 3, NULL, NULL, 'The debug toolbar tip alone saved me hours of debugging!', 10, '192.168.1.106', UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2),
(3, NULL, 4, NULL, NULL, 'Using these tips already. My productivity has definitely improved.', 10, '192.168.1.107', UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1),

-- Comments on News Post 1 (Introducing CMS)
(5, NULL, 4, NULL, NULL, 'Congratulations on the launch! The block editor looks amazing.', 10, '192.168.1.108', UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1),
(5, NULL, NULL, 'Mike User', 'mike@example.com', 'Been waiting for this! Will definitely try it out.', 10, '192.168.1.109', UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1);

-- ============================================================
-- Phase 2: Event Registrations
-- ============================================================

-- Note: Event 1 = Yii2 Workshop (content_event.id = 1), Tickets 1-3
-- Note: Event 2 = PHP8 Webinar (content_event.id = 2), Ticket 4

INSERT INTO `content_event_registration` (`event_id`, `ticket_id`, `user_id`, `guest_name`, `guest_email`, `guest_phone`, `quantity`, `status`, `payment_status`, `payment_method`, `amount_paid`, `currency`, `confirmation_token`, `confirmation_sent_at`, `confirmed_at`, `check_in_token`, `ip_address`, `created_at`, `updated_at`) VALUES
-- Confirmed registrations for Yii2 Workshop
(1, 1, 4, NULL, NULL, NULL, 1, 'confirmed', 'paid', 'stripe', 49.00, 'EUR', 'conf_token_001', UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, 'checkin_001', '192.168.1.110', UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10),
(1, 2, 3, NULL, NULL, NULL, 2, 'confirmed', 'paid', 'paypal', 158.00, 'EUR', 'conf_token_002', UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*8, 'checkin_002', '192.168.1.111', UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*8),
(1, 3, NULL, 'Alex Student', 'alex.student@university.edu', '+386 40 123 456', 1, 'confirmed', 'paid', 'stripe', 29.00, 'EUR', 'conf_token_003', UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*5, 'checkin_003', '192.168.1.112', UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*5),
-- Pending registration
(1, 2, NULL, 'Maria Developer', 'maria.dev@example.com', NULL, 1, 'pending', 'pending', NULL, 0.00, 'EUR', 'conf_token_004', NULL, NULL, 'checkin_004', '192.168.1.113', UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2),

-- Registrations for PHP8 Webinar (free event - payment_status = 'na')
(2, 4, 4, NULL, NULL, NULL, 1, 'confirmed', 'na', NULL, 0.00, 'EUR', 'conf_token_005', UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7, 'checkin_005', '192.168.1.114', UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7),
(2, 4, 3, NULL, NULL, NULL, 1, 'confirmed', 'na', NULL, 0.00, 'EUR', 'conf_token_006', UNIX_TIMESTAMP() - 86400*6, UNIX_TIMESTAMP() - 86400*6, 'checkin_006', '192.168.1.115', UNIX_TIMESTAMP() - 86400*6, UNIX_TIMESTAMP() - 86400*6),
(2, 4, NULL, 'Peter Guest', 'peter.guest@example.com', '+386 41 234 567', 1, 'confirmed', 'na', NULL, 0.00, 'EUR', 'conf_token_007', UNIX_TIMESTAMP() - 86400*4, UNIX_TIMESTAMP() - 86400*4, 'checkin_007', '192.168.1.116', UNIX_TIMESTAMP() - 86400*4, UNIX_TIMESTAMP() - 86400*4),
(2, 4, NULL, 'Lisa Learner', 'lisa.learner@example.com', NULL, 1, 'pending', 'na', NULL, 0.00, 'EUR', 'conf_token_008', NULL, NULL, 'checkin_008', '192.168.1.117', UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1);

-- Update ticket quantities sold
UPDATE `content_event_ticket` SET `quantity_sold` = 4 WHERE `id` = 1;
UPDATE `content_event_ticket` SET `quantity_sold` = 3 WHERE `id` = 2;
UPDATE `content_event_ticket` SET `quantity_sold` = 1 WHERE `id` = 3;
UPDATE `content_event_ticket` SET `quantity_sold` = 4 WHERE `id` = 4;

-- ============================================================
-- Phase 3: Seat Layout, Categories, and Seats
-- ============================================================

INSERT INTO `event_seat_layout` (`name`, `description`, `layout_type`, `layout_data`, `default_categories`, `total_seats`, `rows`, `columns`, `is_template`, `status`, `created_at`, `updated_at`, `created_by`) VALUES
('Theater Style - Small', 'Small theater-style layout with 30 seats in 5 rows', 'grid',
 '{"rowLabels":"letters","seatFormat":"concat","aisles":[],"stagePosition":"top"}',
 '[{"name":"VIP","color":"#FFD700"},{"name":"Regular","color":"#4A90D9"},{"name":"Economy","color":"#7CB342"}]',
 30, 5, 6, 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1);

-- Seat categories for the layout
INSERT INTO `event_seat_category` (`layout_id`, `name`, `color`, `sort_order`, `status`) VALUES
(1, 'VIP', '#FFD700', 1, 10),
(1, 'Regular', '#4A90D9', 2, 10),
(1, 'Economy', '#7CB342', 3, 10);

-- Generate seats for the layout (5 rows x 6 seats = 30 seats)
-- Row A (VIP) - seats A1-A6
INSERT INTO `event_seat` (`layout_id`, `category_id`, `label`, `row_name`, `seat_number`, `x_position`, `y_position`, `is_blocked`, `is_accessible`, `status`) VALUES
(1, 1, 'A1', 'A', 1, 0, 0, 0, 0, 10),
(1, 1, 'A2', 'A', 2, 1, 0, 0, 0, 10),
(1, 1, 'A3', 'A', 3, 2, 0, 0, 0, 10),
(1, 1, 'A4', 'A', 4, 3, 0, 0, 0, 10),
(1, 1, 'A5', 'A', 5, 4, 0, 0, 0, 10),
(1, 1, 'A6', 'A', 6, 5, 0, 0, 0, 10),
-- Row B (VIP) - seats B1-B6
(1, 1, 'B1', 'B', 1, 0, 1, 0, 0, 10),
(1, 1, 'B2', 'B', 2, 1, 1, 0, 0, 10),
(1, 1, 'B3', 'B', 3, 2, 1, 0, 0, 10),
(1, 1, 'B4', 'B', 4, 3, 1, 0, 0, 10),
(1, 1, 'B5', 'B', 5, 4, 1, 0, 0, 10),
(1, 1, 'B6', 'B', 6, 5, 1, 0, 0, 10),
-- Row C (Regular) - seats C1-C6
(1, 2, 'C1', 'C', 1, 0, 2, 0, 1, 10),
(1, 2, 'C2', 'C', 2, 1, 2, 0, 0, 10),
(1, 2, 'C3', 'C', 3, 2, 2, 0, 0, 10),
(1, 2, 'C4', 'C', 4, 3, 2, 0, 0, 10),
(1, 2, 'C5', 'C', 5, 4, 2, 0, 0, 10),
(1, 2, 'C6', 'C', 6, 5, 2, 0, 1, 10),
-- Row D (Regular) - seats D1-D6
(1, 2, 'D1', 'D', 1, 0, 3, 0, 0, 10),
(1, 2, 'D2', 'D', 2, 1, 3, 0, 0, 10),
(1, 2, 'D3', 'D', 3, 2, 3, 0, 0, 10),
(1, 2, 'D4', 'D', 4, 3, 3, 0, 0, 10),
(1, 2, 'D5', 'D', 5, 4, 3, 0, 0, 10),
(1, 2, 'D6', 'D', 6, 5, 3, 0, 0, 10),
-- Row E (Economy) - seats E1-E6
(1, 3, 'E1', 'E', 1, 0, 4, 0, 0, 10),
(1, 3, 'E2', 'E', 2, 1, 4, 0, 0, 10),
(1, 3, 'E3', 'E', 3, 2, 4, 0, 0, 10),
(1, 3, 'E4', 'E', 4, 3, 4, 0, 0, 10),
(1, 3, 'E5', 'E', 5, 4, 4, 0, 0, 10),
(1, 3, 'E6', 'E', 6, 5, 4, 0, 0, 10);

-- ============================================================
-- Phase 4: Product Categories (Hierarchical)
-- ============================================================

INSERT INTO `product_category` (`organization_id`, `parent_id`, `name`, `slug`, `description`, `meta_title`, `meta_description`, `sort_order`, `is_visible`, `product_count`, `status`, `created_at`, `updated_at`) VALUES
-- Root categories
(NULL, NULL, 'Digital Products', 'digital-products', 'Downloadable digital products including ebooks, courses, and software.', 'Digital Products | Shop', 'Browse our collection of digital products.', 1, 1, 0, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(NULL, NULL, 'Physical Products', 'physical-products', 'Physical merchandise and goods shipped to your door.', 'Physical Products | Shop', 'Shop physical merchandise and goods.', 2, 1, 0, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(NULL, NULL, 'Services', 'services', 'Professional services and consulting.', 'Services | Shop', 'Professional services and consulting offerings.', 3, 1, 0, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),

-- Subcategories for Digital Products
(NULL, 1, 'E-Books', 'ebooks', 'Educational and technical ebooks.', NULL, NULL, 1, 1, 0, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(NULL, 1, 'Video Courses', 'video-courses', 'Online video courses and tutorials.', NULL, NULL, 2, 1, 0, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),

-- Subcategories for Physical Products
(NULL, 2, 'Apparel', 'apparel', 'T-shirts, hoodies, and accessories.', NULL, NULL, 1, 1, 0, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(NULL, 2, 'Books', 'books', 'Printed books and guides.', NULL, NULL, 2, 1, 0, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
-- Phase 5: Products
-- ============================================================

INSERT INTO `product` (`organization_id`, `category_id`, `sku`, `name`, `slug`, `short_description`, `description`, `type`, `price`, `compare_price`, `cost_price`, `currency`, `tax_rate`, `tax_included`, `track_inventory`, `quantity`, `low_stock_threshold`, `allow_backorder`, `weight`, `images`, `has_variants`, `is_featured`, `is_visible`, `sales_count`, `view_count`, `status`, `published_at`, `created_by`, `created_at`, `updated_at`) VALUES
-- Digital Products
(NULL, 4, 'EBOOK-YII2-101', 'Yii2 Framework Essentials', 'yii2-framework-essentials',
 'Complete guide to building web applications with Yii2.',
 'This comprehensive ebook covers everything you need to know about Yii2 framework. From basic concepts to advanced techniques, you will learn how to build modern, secure web applications. Includes practical examples and best practices.',
 'digital', 29.99, 49.99, 5.00, 'EUR', 22.00, 1, 0, 0, NULL, 0, NULL, '[]', 0, 1, 1, 45, 234, 10, UNIX_TIMESTAMP() - 86400*30, 1, UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP()),

(NULL, 5, 'COURSE-PHP-ADV', 'Advanced PHP Development', 'advanced-php-development',
 '20-hour video course on advanced PHP techniques.',
 'Take your PHP skills to the next level with this comprehensive video course. Learn about design patterns, performance optimization, security best practices, and modern PHP features. Includes hands-on projects and quizzes.',
 'digital', 99.00, 149.00, 15.00, 'EUR', 22.00, 1, 0, 0, NULL, 0, NULL, '[]', 0, 1, 1, 23, 156, 10, UNIX_TIMESTAMP() - 86400*20, 1, UNIX_TIMESTAMP() - 86400*20, UNIX_TIMESTAMP()),

-- Physical Products
(NULL, 6, 'TSHIRT-DEV-001', 'Developer T-Shirt', 'developer-tshirt',
 'High-quality cotton t-shirt for developers.',
 'Show your coding pride with this comfortable 100% cotton t-shirt. Features a witty developer-themed design. Pre-shrunk fabric ensures lasting fit. Available in multiple sizes and colors.',
 'physical', 24.99, NULL, 8.00, 'EUR', 22.00, 1, 1, 50, 10, 0, 0.25, '[]', 1, 0, 1, 67, 345, 10, UNIX_TIMESTAMP() - 86400*60, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP()),

(NULL, 7, 'BOOK-CLEAN-CODE', 'Clean Code Handbook', 'clean-code-handbook',
 'Printed guide to writing clean, maintainable code.',
 'This beautifully printed handbook contains all the principles and practices for writing clean code. Perfect desk reference for any developer. Hardcover, 280 pages.',
 'physical', 39.99, 49.99, 12.00, 'EUR', 10.00, 1, 1, 25, 5, 1, 0.5, '[]', 0, 0, 1, 34, 189, 10, UNIX_TIMESTAMP() - 86400*45, 1, UNIX_TIMESTAMP() - 86400*45, UNIX_TIMESTAMP()),

-- Service Product
(NULL, 3, 'SVC-CONSULT-1H', 'Code Review Session', 'code-review-session',
 'One-hour professional code review session.',
 'Get expert feedback on your code from experienced developers. We will review your codebase, identify potential issues, suggest improvements, and answer your questions. Includes a written summary report.',
 'service', 75.00, NULL, 0.00, 'EUR', 22.00, 1, 0, 0, NULL, 0, NULL, '[]', 0, 1, 1, 12, 89, 10, UNIX_TIMESTAMP() - 86400*15, 1, UNIX_TIMESTAMP() - 86400*15, UNIX_TIMESTAMP()),

(NULL, 3, 'SVC-MENTOR-MTH', 'Monthly Mentorship', 'monthly-mentorship',
 'One month of personal development mentorship.',
 'Accelerate your learning with personalized mentorship. Includes 4 one-hour video calls, unlimited email support, code reviews, and career guidance. Perfect for developers wanting to level up their skills.',
 'service', 299.00, 399.00, 0.00, 'EUR', 22.00, 1, 0, 0, NULL, 0, NULL, '[]', 0, 1, 1, 8, 67, 10, UNIX_TIMESTAMP() - 86400*10, 1, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP());

-- Update category product counts
UPDATE `product_category` SET `product_count` = 1 WHERE `id` = 4;
UPDATE `product_category` SET `product_count` = 1 WHERE `id` = 5;
UPDATE `product_category` SET `product_count` = 1 WHERE `id` = 6;
UPDATE `product_category` SET `product_count` = 1 WHERE `id` = 7;
UPDATE `product_category` SET `product_count` = 2 WHERE `id` = 3;
UPDATE `product_category` SET `product_count` = 2 WHERE `id` = 1;
UPDATE `product_category` SET `product_count` = 2 WHERE `id` = 2;

-- ============================================================
-- Phase 6: Product Variants (for T-Shirt)
-- ============================================================

INSERT INTO `product_variant` (`product_id`, `sku`, `name`, `options`, `price`, `compare_price`, `cost_price`, `quantity`, `is_default`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
-- T-Shirt variants (product_id = 3)
(3, 'TSHIRT-DEV-001-S-BLK', 'Small / Black', '{"size":"S","color":"Black"}', 24.99, NULL, 8.00, 15, 0, 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, 'TSHIRT-DEV-001-M-BLK', 'Medium / Black', '{"size":"M","color":"Black"}', 24.99, NULL, 8.00, 20, 1, 2, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, 'TSHIRT-DEV-001-L-BLK', 'Large / Black', '{"size":"L","color":"Black"}', 24.99, NULL, 8.00, 10, 0, 3, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, 'TSHIRT-DEV-001-M-WHT', 'Medium / White', '{"size":"M","color":"White"}', 24.99, NULL, 8.00, 5, 0, 4, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Update product to reflect variants
UPDATE `product` SET `variant_options` = '{"size":["S","M","L"],"color":["Black","White"]}' WHERE `id` = 3;

-- ============================================================
-- Phase 7: Shop Coupons
-- ============================================================

INSERT INTO `shop_coupon` (`organization_id`, `code`, `name`, `description`, `type`, `value`, `currency`, `minimum_order`, `maximum_discount`, `usage_limit`, `usage_limit_per_user`, `used_count`, `applies_to`, `exclude_sale_items`, `first_order_only`, `starts_at`, `expires_at`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
-- Percentage discount
(NULL, 'WELCOME10', 'Welcome Discount', '10% off your first order', 'percentage', 10.00, 'EUR', 20.00, 50.00, 100, 1, 12, 'all', 1, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP() + 86400*120, 10, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP()),

-- Fixed amount discount
(NULL, 'SAVE20', 'Save 20 EUR', '20 EUR off orders over 100 EUR', 'fixed', 20.00, 'EUR', 100.00, NULL, 50, 2, 5, 'all', 0, 0, UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP() + 86400*60, 10, 1, UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP()),

-- Free shipping (type=free_shipping with value=0)
(NULL, 'FREESHIP', 'Free Shipping', 'Free shipping on orders over 50 EUR', 'free_shipping', 0.00, 'EUR', 50.00, NULL, NULL, NULL, 23, 'all', 0, 0, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP() + 86400*365, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP());

-- ============================================================
-- Phase 8: Shop Orders and Order Items
-- ============================================================

INSERT INTO `shop_order` (`organization_id`, `order_number`, `user_id`, `customer_email`, `customer_name`, `customer_phone`, `billing_address`, `shipping_address`, `subtotal`, `discount_amount`, `tax_amount`, `total`, `currency`, `coupon_code`, `coupon_id`, `payment_status`, `payment_method`, `status`, `notes`, `ip_address`, `created_at`, `updated_at`) VALUES
-- Completed order
(NULL, 'ORD-2025-0001', 4, 'user@example.com', 'Test User', '+386 40 111 222',
 '{"name":"Test User","address":"Main Street 1","city":"Ljubljana","postal_code":"1000","country":"Slovenia"}',
 '{"name":"Test User","address":"Main Street 1","city":"Ljubljana","postal_code":"1000","country":"Slovenia"}',
 54.98, 5.50, 10.88, 60.36, 'EUR', 'WELCOME10', 1, 'paid', 'stripe', 'completed', 'Please leave at door', '192.168.1.120', UNIX_TIMESTAMP() - 86400*20, UNIX_TIMESTAMP() - 86400*18),

-- Processing order
(NULL, 'ORD-2025-0002', 3, 'moderator@example.com', 'Moderator User', NULL,
 '{"name":"Moderator User","address":"Tech Park 5","city":"Maribor","postal_code":"2000","country":"Slovenia"}',
 '{"name":"Moderator User","address":"Tech Park 5","city":"Maribor","postal_code":"2000","country":"Slovenia"}',
 99.00, 0.00, 21.78, 120.78, 'EUR', NULL, NULL, 'paid', 'paypal', 'processing', NULL, '192.168.1.121', UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*4),

-- Shipped order
(NULL, 'ORD-2025-0003', 4, 'user@example.com', 'Test User', '+386 40 111 222',
 '{"name":"Test User","address":"Main Street 1","city":"Ljubljana","postal_code":"1000","country":"Slovenia"}',
 '{"name":"Test User","address":"Main Street 1","city":"Ljubljana","postal_code":"1000","country":"Slovenia"}',
 64.98, 20.00, 9.90, 54.88, 'EUR', 'SAVE20', 2, 'paid', 'stripe', 'shipped', NULL, '192.168.1.122', UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*7),

-- Pending order (guest)
(NULL, 'ORD-2025-0004', NULL, 'guest.buyer@example.com', 'Guest Buyer', '+386 41 555 666',
 '{"name":"Guest Buyer","address":"Shopping Ave 10","city":"Celje","postal_code":"3000","country":"Slovenia"}',
 '{"name":"Guest Buyer","address":"Shopping Ave 10","city":"Celje","postal_code":"3000","country":"Slovenia"}',
 29.99, 0.00, 6.60, 36.59, 'EUR', NULL, NULL, 'pending', NULL, 'pending', 'First time customer', '192.168.1.123', UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1);

-- Order Items
INSERT INTO `shop_order_item` (`order_id`, `product_id`, `variant_id`, `sku`, `name`, `variant_name`, `quantity`, `unit_price`, `discount`, `tax_rate`, `tax_amount`, `subtotal`, `total`, `type`, `fulfillment_status`, `created_at`) VALUES
-- Order 1 items (completed order - delivered)
(1, 1, NULL, 'EBOOK-YII2-101', 'Yii2 Framework Essentials', NULL, 1, 29.99, 3.00, 22.00, 5.94, 29.99, 32.93, 'digital', 'delivered', UNIX_TIMESTAMP() - 86400*20),
(1, 3, 2, 'TSHIRT-DEV-001-M-BLK', 'Developer T-Shirt', 'Medium / Black', 1, 24.99, 2.50, 22.00, 4.94, 24.99, 27.43, 'physical', 'delivered', UNIX_TIMESTAMP() - 86400*20),

-- Order 2 items (processing order - delivered for digital)
(2, 2, NULL, 'COURSE-PHP-ADV', 'Advanced PHP Development', NULL, 1, 99.00, 0.00, 22.00, 21.78, 99.00, 120.78, 'digital', 'delivered', UNIX_TIMESTAMP() - 86400*5),

-- Order 3 items
(3, 4, NULL, 'BOOK-CLEAN-CODE', 'Clean Code Handbook', NULL, 1, 39.99, 10.00, 10.00, 3.00, 39.99, 32.99, 'physical', 'shipped', UNIX_TIMESTAMP() - 86400*10),
(3, 3, 1, 'TSHIRT-DEV-001-S-BLK', 'Developer T-Shirt', 'Small / Black', 1, 24.99, 10.00, 22.00, 3.30, 24.99, 18.29, 'physical', 'shipped', UNIX_TIMESTAMP() - 86400*10),

-- Order 4 items
(4, 1, NULL, 'EBOOK-YII2-101', 'Yii2 Framework Essentials', NULL, 1, 29.99, 0.00, 22.00, 6.60, 29.99, 36.59, 'digital', 'pending', UNIX_TIMESTAMP() - 86400*1);

-- Update order tracking for shipped order
UPDATE `shop_order` SET `tracking_number` = 'SI123456789', `tracking_url` = 'https://track.example.com/SI123456789', `shipped_at` = UNIX_TIMESTAMP() - 86400*7 WHERE `id` = 3;

-- Update completed order
UPDATE `shop_order` SET `completed_at` = UNIX_TIMESTAMP() - 86400*18, `delivered_at` = UNIX_TIMESTAMP() - 86400*17 WHERE `id` = 1;

-- ============================================================
-- Phase 9: CRM Contact Tags
-- ============================================================

INSERT INTO `crm_contact_tag` (`organization_id`, `name`, `slug`, `color`, `description`, `usage_count`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(NULL, 'VIP Customer', 'vip-customer', '#FFD700', 'High-value customers with significant purchase history', 0, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),
(NULL, 'Newsletter', 'newsletter', '#4A90D9', 'Subscribed to newsletter', 0, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),
(NULL, 'Developer', 'developer', '#7CB342', 'Technical/developer contacts', 0, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),
(NULL, 'Event Attendee', 'event-attendee', '#9C27B0', 'Has attended events', 0, 10, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP()),
(NULL, 'Hot Lead', 'hot-lead', '#F44336', 'High priority sales lead', 0, 10, 1, UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP());

-- ============================================================
-- Phase 10: CRM Contacts
-- ============================================================

INSERT INTO `crm_contact` (`organization_id`, `user_id`, `type`, `status`, `source`, `first_name`, `last_name`, `company`, `job_title`, `email`, `phone`, `mobile`, `website`, `city`, `country`, `score`, `lifetime_value`, `order_count`, `notes`, `assigned_to`, `created_by`, `created_at`, `updated_at`) VALUES
-- Lead contacts
(NULL, NULL, 'lead', 'active', 'website', 'Michael', 'Johnson', 'Tech Innovations Ltd', 'CTO', 'michael.johnson@techinnovations.com', '+1 555 123 4567', NULL, 'https://techinnovations.com', 'San Francisco', 'US', 75, 0.00, 0, 'Interested in enterprise solution. Requested demo.', 1, 1, UNIX_TIMESTAMP() - 86400*15, UNIX_TIMESTAMP() - 86400*2),
(NULL, NULL, 'lead', 'active', 'referral', 'Sarah', 'Williams', 'Digital Agency Co', 'Project Manager', 'sarah.w@digitalagency.co', NULL, '+44 7700 123456', 'https://digitalagency.co', 'London', 'GB', 60, 0.00, 0, 'Referred by existing customer. Looking for team solution.', 2, 1, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*5),
(NULL, NULL, 'lead', 'active', 'event', 'David', 'Chen', NULL, 'Freelance Developer', 'david.chen.dev@gmail.com', NULL, '+65 9123 4567', NULL, 'Singapore', 'SG', 45, 0.00, 0, 'Met at PHP conference. Interested in learning resources.', NULL, 1, UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7),

-- Customer contacts
(NULL, 4, 'customer', 'active', 'website', 'Test', 'User', NULL, NULL, 'user@example.com', '+386 40 111 222', NULL, NULL, 'Ljubljana', 'SI', 85, 97.93, 2, 'Regular customer. Purchased ebooks and t-shirts.', NULL, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP() - 86400*1),
(NULL, 3, 'customer', 'active', 'website', 'Moderator', 'User', 'Example Corp', 'Developer', 'moderator@example.com', NULL, NULL, NULL, 'Maribor', 'SI', 70, 120.78, 1, 'Purchased video course.', NULL, 1, UNIX_TIMESTAMP() - 86400*45, UNIX_TIMESTAMP() - 86400*5),
(NULL, NULL, 'customer', 'active', 'shop', 'Emma', 'Mueller', 'StartupXYZ', 'CEO', 'emma.mueller@startupxyz.de', '+49 30 12345678', NULL, 'https://startupxyz.de', 'Berlin', 'DE', 90, 450.00, 5, 'VIP customer. Purchased multiple courses and services.', 1, 1, UNIX_TIMESTAMP() - 86400*120, UNIX_TIMESTAMP() - 86400*3),

-- Partner contact
(NULL, NULL, 'partner', 'active', 'outreach', 'James', 'Smith', 'Dev Education Inc', 'Partnership Manager', 'james.smith@deveducation.com', '+1 555 987 6543', NULL, 'https://deveducation.com', 'New York', 'US', 0, 0.00, 0, 'Potential partner for content collaboration.', 1, 1, UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP() - 86400*10);

-- ============================================================
-- Phase 11: CRM Contact Tag Relations
-- ============================================================

INSERT INTO `crm_contact_tag_relation` (`contact_id`, `tag_id`, `created_at`) VALUES
-- Michael Johnson: Hot Lead, Developer
(1, 5, UNIX_TIMESTAMP() - 86400*10),
(1, 3, UNIX_TIMESTAMP() - 86400*15),
-- Sarah Williams: Hot Lead
(2, 5, UNIX_TIMESTAMP() - 86400*5),
-- David Chen: Developer, Event Attendee
(3, 3, UNIX_TIMESTAMP() - 86400*7),
(3, 4, UNIX_TIMESTAMP() - 86400*7),
-- Test User: Newsletter, Event Attendee
(4, 2, UNIX_TIMESTAMP() - 86400*60),
(4, 4, UNIX_TIMESTAMP() - 86400*10),
-- Moderator User: Developer, Newsletter
(5, 3, UNIX_TIMESTAMP() - 86400*45),
(5, 2, UNIX_TIMESTAMP() - 86400*45),
-- Emma Mueller: VIP Customer, Newsletter
(6, 1, UNIX_TIMESTAMP() - 86400*60),
(6, 2, UNIX_TIMESTAMP() - 86400*120);

-- Update tag usage counts
UPDATE `crm_contact_tag` SET `usage_count` = 1 WHERE `id` = 1;
UPDATE `crm_contact_tag` SET `usage_count` = 3 WHERE `id` = 2;
UPDATE `crm_contact_tag` SET `usage_count` = 3 WHERE `id` = 3;
UPDATE `crm_contact_tag` SET `usage_count` = 2 WHERE `id` = 4;
UPDATE `crm_contact_tag` SET `usage_count` = 2 WHERE `id` = 5;

-- ============================================================
-- Phase 12: CRM Deals
-- ============================================================

INSERT INTO `crm_deal` (`organization_id`, `contact_id`, `name`, `value`, `currency`, `stage`, `probability`, `expected_close_date`, `source`, `description`, `assigned_to`, `created_by`, `created_at`, `updated_at`) VALUES
-- Deal with Michael Johnson (negotiation stage)
(NULL, 1, 'Tech Innovations Enterprise License', 5000.00, 'EUR', 'negotiation', 70, DATE_ADD(NOW(), INTERVAL 30 DAY), 'website', 'Enterprise license for 50 users. Discussing pricing and support terms.', 1, 1, UNIX_TIMESTAMP() - 86400*14, UNIX_TIMESTAMP() - 86400*2),

-- Deal with Sarah Williams (proposal stage)
(NULL, 2, 'Digital Agency Team Plan', 2400.00, 'EUR', 'proposal', 50, DATE_ADD(NOW(), INTERVAL 45 DAY), 'referral', 'Annual team subscription for 10 developers. Sent proposal, awaiting feedback.', 2, 1, UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*5),

-- Deal with James Smith (qualified stage)
(NULL, 7, 'Content Partnership Agreement', 10000.00, 'EUR', 'qualified', 30, DATE_ADD(NOW(), INTERVAL 60 DAY), 'outreach', 'Potential content creation and distribution partnership. Initial discussions ongoing.', 1, 1, UNIX_TIMESTAMP() - 86400*25, UNIX_TIMESTAMP() - 86400*10);

-- ============================================================
-- Phase 13: CRM Contact Activities
-- ============================================================

INSERT INTO `crm_contact_activity` (`contact_id`, `deal_id`, `type`, `direction`, `subject`, `description`, `outcome`, `completed_at`, `duration_minutes`, `created_by`, `created_at`, `updated_at`) VALUES
-- Activities for Michael Johnson
(1, 1, 'email', 'outbound', 'Initial inquiry response', 'Responded to website contact form inquiry about enterprise solutions.', 'positive', UNIX_TIMESTAMP() - 86400*14, NULL, 1, UNIX_TIMESTAMP() - 86400*14, UNIX_TIMESTAMP() - 86400*14),
(1, 1, 'call', 'outbound', 'Discovery call', 'Discussed their needs and team size. They are looking for training + tools package.', 'positive', UNIX_TIMESTAMP() - 86400*10, 45, 1, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10),
(1, 1, 'meeting', NULL, 'Demo presentation', 'Presented platform demo to CTO and dev team lead. Very positive reception.', 'positive', UNIX_TIMESTAMP() - 86400*5, 60, 1, UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*5),
(1, 1, 'note', NULL, 'Follow-up needed', 'Need to send revised proposal with volume discount by Friday.', NULL, NULL, NULL, 1, UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2),

-- Activities for Sarah Williams
(2, 2, 'email', 'inbound', 'Referral introduction', 'Received introduction email from existing customer John Doe.', 'positive', UNIX_TIMESTAMP() - 86400*10, NULL, 1, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10),
(2, 2, 'call', 'outbound', 'Initial call', 'Discussed their agency needs. 10-person dev team, interested in courses.', 'positive', UNIX_TIMESTAMP() - 86400*7, 30, 2, UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7),
(2, 2, 'email', 'outbound', 'Proposal sent', 'Sent team plan proposal with 15% annual discount.', 'neutral', UNIX_TIMESTAMP() - 86400*5, NULL, 2, UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*5),

-- Activities for David Chen
(3, NULL, 'note', NULL, 'Conference contact', 'Met at PHP Conference Singapore. Interested in Yii2 ebook and courses.', NULL, NULL, NULL, 1, UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7),

-- Activities for Emma Mueller (VIP customer)
(6, NULL, 'email', 'outbound', 'VIP thank you', 'Sent personalized thank you for continued business and offered early access to new course.', 'positive', UNIX_TIMESTAMP() - 86400*3, NULL, 1, UNIX_TIMESTAMP() - 86400*3, UNIX_TIMESTAMP() - 86400*3);

-- ============================================================
-- Phase 14: Communities
-- ============================================================

INSERT INTO `community` (`organization_id`, `name`, `slug`, `description`, `color`, `type`, `join_policy`, `features`, `settings`, `member_count`, `post_count`, `channel_count`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
-- Public developer community
(1, 'Yii2 Developers', 'yii2-developers', 'A community for Yii2 framework developers to share knowledge, ask questions, and collaborate on projects.', '#4A90D9', 'public', 'open',
 '{"discussions":true,"files":true,"events":true,"polls":true}',
 '{"moderationLevel":"low","guestViewing":true}',
 0, 0, 0, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),

-- Private community
(1, 'Premium Members', 'premium-members', 'Exclusive community for premium subscribers with direct access to instructors and early content releases.', '#FFD700', 'private', 'invite',
 '{"discussions":true,"files":true,"directMessages":true}',
 '{"moderationLevel":"none","guestViewing":false}',
 0, 0, 0, 10, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP());

-- ============================================================
-- Phase 15: Community Members
-- ============================================================

INSERT INTO `community_member` (`community_id`, `user_id`, `role`, `status`, `notifications`, `joined_at`, `post_count`, `created_at`, `updated_at`) VALUES
-- Yii2 Developers community members
(1, 1, 'owner', 'active', 1, UNIX_TIMESTAMP() - 86400*90, 0, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),
(1, 2, 'admin', 'active', 1, UNIX_TIMESTAMP() - 86400*85, 0, UNIX_TIMESTAMP() - 86400*85, UNIX_TIMESTAMP()),
(1, 3, 'moderator', 'active', 1, UNIX_TIMESTAMP() - 86400*80, 0, UNIX_TIMESTAMP() - 86400*80, UNIX_TIMESTAMP()),
(1, 4, 'member', 'active', 1, UNIX_TIMESTAMP() - 86400*60, 0, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP()),

-- Premium Members community
(2, 1, 'owner', 'active', 1, UNIX_TIMESTAMP() - 86400*60, 0, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP()),
(2, 2, 'admin', 'active', 1, UNIX_TIMESTAMP() - 86400*55, 0, UNIX_TIMESTAMP() - 86400*55, UNIX_TIMESTAMP()),
(2, 4, 'member', 'active', 1, UNIX_TIMESTAMP() - 86400*45, 0, UNIX_TIMESTAMP() - 86400*45, UNIX_TIMESTAMP());

-- Update member counts
UPDATE `community` SET `member_count` = 4 WHERE `id` = 1;
UPDATE `community` SET `member_count` = 3 WHERE `id` = 2;

-- ============================================================
-- Phase 16: Community Channels
-- ============================================================

INSERT INTO `community_channel` (`community_id`, `organization_id`, `name`, `slug`, `description`, `icon`, `color`, `type`, `visibility`, `post_count`, `is_default`, `is_locked`, `sort_order`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
-- Yii2 Developers channels
(1, NULL, 'General', 'general', 'General discussions about Yii2 development', 'comments', '#4A90D9', 'discussion', 'public', 0, 1, 0, 1, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),
(1, NULL, 'Help & Support', 'help-support', 'Ask questions and get help with Yii2 issues', 'question-circle', '#7CB342', 'discussion', 'public', 0, 0, 0, 2, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),
(1, NULL, 'Announcements', 'announcements', 'Official announcements and news', 'bullhorn', '#F44336', 'announcements', 'public', 0, 0, 0, 3, 10, 1, UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP()),
(1, NULL, 'Show & Tell', 'show-tell', 'Share your Yii2 projects and get feedback', 'star', '#9C27B0', 'discussion', 'public', 0, 0, 0, 4, 10, 1, UNIX_TIMESTAMP() - 86400*85, UNIX_TIMESTAMP()),

-- Premium Members channels
(2, NULL, 'Lounge', 'lounge', 'Casual chat for premium members', 'coffee', '#FFD700', 'discussion', 'members', 0, 1, 0, 1, 10, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP()),
(2, NULL, 'Early Access', 'early-access', 'Preview and feedback on upcoming content', 'eye', '#4A90D9', 'discussion', 'members', 0, 0, 0, 2, 10, 1, UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP());

-- Update channel counts
UPDATE `community` SET `channel_count` = 4 WHERE `id` = 1;
UPDATE `community` SET `channel_count` = 2 WHERE `id` = 2;

-- ============================================================
-- Phase 17: Community Posts
-- ============================================================

INSERT INTO `community_post` (`community_id`, `channel_id`, `user_id`, `parent_id`, `type`, `title`, `content`, `content_html`, `is_pinned`, `is_locked`, `like_count`, `reply_count`, `view_count`, `status`, `ip_address`, `created_at`, `updated_at`) VALUES
-- General channel posts
(1, 1, 1, NULL, 'discussion', 'Welcome to Yii2 Developers Community!', 'Hello everyone! Welcome to our community. This is a place to share knowledge, ask questions, and connect with fellow Yii2 developers. Please read the community guidelines before posting. Happy coding!', '<p>Hello everyone! Welcome to our community. This is a place to share knowledge, ask questions, and connect with fellow Yii2 developers.</p><p>Please read the community guidelines before posting. Happy coding!</p>', 1, 0, 0, 0, 45, 'published', '192.168.1.130', UNIX_TIMESTAMP() - 86400*90, UNIX_TIMESTAMP() - 86400*90),

(1, 1, 4, NULL, 'discussion', 'Best practices for structuring large Yii2 applications?', 'I am working on a fairly large Yii2 project and wondering about best practices for code organization. How do you structure your models, services, and repositories? Any tips for keeping things maintainable as the codebase grows?', '<p>I am working on a fairly large Yii2 project and wondering about best practices for code organization.</p><p>How do you structure your models, services, and repositories? Any tips for keeping things maintainable as the codebase grows?</p>', 0, 0, 0, 0, 23, 'published', '192.168.1.131', UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP() - 86400*30),

-- Reply to the question
(1, 1, 2, 2, 'discussion', NULL, 'Great question! Here is how I typically structure large projects: 1) Use modules for feature separation, 2) Create a services layer for business logic, 3) Keep controllers thin. Would you like me to share a sample project structure?', '<p>Great question! Here is how I typically structure large projects:</p><ol><li>Use modules for feature separation</li><li>Create a services layer for business logic</li><li>Keep controllers thin</li></ol><p>Would you like me to share a sample project structure?</p>', 0, 0, 0, 0, 0, 'published', '192.168.1.132', UNIX_TIMESTAMP() - 86400*29, UNIX_TIMESTAMP() - 86400*29),

-- Another reply
(1, 1, 3, 2, 'discussion', NULL, 'I also recommend using events and behaviors for cross-cutting concerns. It keeps your code DRY and easier to test.', '<p>I also recommend using events and behaviors for cross-cutting concerns. It keeps your code DRY and easier to test.</p>', 0, 0, 0, 0, 0, 'published', '192.168.1.133', UNIX_TIMESTAMP() - 86400*28, UNIX_TIMESTAMP() - 86400*28),

-- Help channel post
(1, 2, 4, NULL, 'question', 'ActiveRecord relation returning NULL', 'I have a User model with a hasMany relation to Orders but it always returns NULL. Here is my code: [code snippet]. What am I missing?', '<p>I have a User model with a hasMany relation to Orders but it always returns NULL.</p><p>Here is my code: [code snippet]. What am I missing?</p>', 0, 0, 0, 0, 15, 'published', '192.168.1.134', UNIX_TIMESTAMP() - 86400*15, UNIX_TIMESTAMP() - 86400*15),

-- Announcements
(1, 3, 1, NULL, 'announcement', 'Yii2 2.0.50 Released - Important Security Update', 'A new version of Yii2 has been released with important security fixes. Please update your projects as soon as possible. See the changelog for details.', '<p>A new version of Yii2 has been released with important security fixes.</p><p>Please update your projects as soon as possible. See the changelog for details.</p>', 1, 1, 0, 0, 67, 'published', '192.168.1.135', UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7),

-- Show & Tell
(1, 4, 3, NULL, 'discussion', 'My first Yii2 e-commerce project', 'Just finished my first e-commerce site built with Yii2! Features include product catalog, cart, checkout with Stripe. Would love feedback from the community.', '<p>Just finished my first e-commerce site built with Yii2!</p><p>Features include product catalog, cart, checkout with Stripe. Would love feedback from the community.</p>', 0, 0, 0, 0, 34, 'published', '192.168.1.136', UNIX_TIMESTAMP() - 86400*20, UNIX_TIMESTAMP() - 86400*20),

-- Premium Members community posts
(2, 5, 1, NULL, 'discussion', 'Welcome Premium Members!', 'Thank you for being a premium member! This community gives you direct access to instructors and early previews of new content. Feel free to ask anything here.', '<p>Thank you for being a premium member!</p><p>This community gives you direct access to instructors and early previews of new content. Feel free to ask anything here.</p>', 1, 0, 0, 0, 12, 'published', '192.168.1.137', UNIX_TIMESTAMP() - 86400*60, UNIX_TIMESTAMP() - 86400*60);

-- Update reply counts
UPDATE `community_post` SET `reply_count` = 2 WHERE `id` = 2;

-- Update channel post counts
UPDATE `community_channel` SET `post_count` = 4 WHERE `id` = 1;
UPDATE `community_channel` SET `post_count` = 1 WHERE `id` = 2;
UPDATE `community_channel` SET `post_count` = 1 WHERE `id` = 3;
UPDATE `community_channel` SET `post_count` = 1 WHERE `id` = 4;
UPDATE `community_channel` SET `post_count` = 1 WHERE `id` = 5;

-- Update community post counts
UPDATE `community` SET `post_count` = 7 WHERE `id` = 1;
UPDATE `community` SET `post_count` = 1 WHERE `id` = 2;

-- ============================================================
-- Phase 18: Community Post Likes
-- ============================================================

INSERT INTO `community_post_like` (`post_id`, `user_id`, `reaction`, `created_at`) VALUES
-- Likes on welcome post
(1, 2, 'like', UNIX_TIMESTAMP() - 86400*89),
(1, 3, 'like', UNIX_TIMESTAMP() - 86400*88),
(1, 4, 'like', UNIX_TIMESTAMP() - 86400*60),

-- Likes on best practices question
(2, 1, 'like', UNIX_TIMESTAMP() - 86400*29),
(2, 2, 'like', UNIX_TIMESTAMP() - 86400*29),

-- Likes on helpful reply
(3, 1, 'like', UNIX_TIMESTAMP() - 86400*28),
(3, 4, 'like', UNIX_TIMESTAMP() - 86400*28),

-- Likes on security announcement
(6, 2, 'like', UNIX_TIMESTAMP() - 86400*6),
(6, 3, 'like', UNIX_TIMESTAMP() - 86400*6),
(6, 4, 'like', UNIX_TIMESTAMP() - 86400*5),

-- Likes on e-commerce showcase
(7, 1, 'like', UNIX_TIMESTAMP() - 86400*19),
(7, 2, 'like', UNIX_TIMESTAMP() - 86400*18),
(7, 4, 'like', UNIX_TIMESTAMP() - 86400*17);

-- Update like counts
UPDATE `community_post` SET `like_count` = 3 WHERE `id` = 1;
UPDATE `community_post` SET `like_count` = 2 WHERE `id` = 2;
UPDATE `community_post` SET `like_count` = 2 WHERE `id` = 3;
UPDATE `community_post` SET `like_count` = 3 WHERE `id` = 6;
UPDATE `community_post` SET `like_count` = 3 WHERE `id` = 7;

-- Update member post counts
UPDATE `community_member` SET `post_count` = 3 WHERE `community_id` = 1 AND `user_id` = 1;
UPDATE `community_member` SET `post_count` = 1 WHERE `community_id` = 1 AND `user_id` = 2;
UPDATE `community_member` SET `post_count` = 2 WHERE `community_id` = 1 AND `user_id` = 3;
UPDATE `community_member` SET `post_count` = 2 WHERE `community_id` = 1 AND `user_id` = 4;
UPDATE `community_member` SET `post_count` = 1 WHERE `community_id` = 2 AND `user_id` = 1;

-- ============================================================
-- End of Test Data
-- ============================================================
