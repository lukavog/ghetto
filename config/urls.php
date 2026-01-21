<?php
/**
 * URL Rules Configuration
 *
 * All application routes defined here.
 * Merged into urlManager in config/web.php
 *
 * Pattern: 'url-pattern' => 'controller/action'
 *
 * @see https://www.yiiframework.com/doc/guide/2.0/en/runtime-routing
 */

return [
    // ===================
    // PUBLIC PAGES
    // ===================
    '' => 'site/index',
    'about' => 'site/about',
    'contact' => 'site/contact',
    'login' => 'site/login',
    'signup' => 'site/signup',
    'request-password-reset' => 'site/request-password-reset',
    'content-showcase' => 'site/content-showcase',
    'bg-image' => 'site/bg-image',
    'bg-video' => 'site/bg-video',
    'widget/<id:[\w-]+>' => 'site/widget',

    // ===================
    // ADMIN PANEL
    // ===================
    // Dashboard: AdminController (controllers/AdminController.php)
    'admin' => 'admin/index',
    'admin/clear-cache' => 'admin/clear-cache',
    'admin/toggle-maintenance' => 'admin/toggle-maintenance',

    // Admin sub-controllers (controllers/admin/*.php)
    // Pattern: admin/{controller}/{action}/{id?}
    'admin/<controller:users|roles|languages|translations|subscribers|activity-log|settings|files|notifications|email-logs|content|content-types|content-categories|content-tags|content-comments|events|event-registrations|seat-layouts|chatbots|testimonials|pricing|gallery|organizations|payments|shop|products|product-categories|orders|coupons|invoices|subscriptions|bookings|booking-services|crm|contacts|deals|crm-tags|communities|affiliates|affiliate-payouts|variables|pixels|campaigns|campaign-lists|search|attachment>/<action:[\w-]+>/<id:\d+>' => 'admin/<controller>/<action>',
    'admin/<controller:users|roles|languages|translations|subscribers|activity-log|settings|files|notifications|email-logs|content|content-types|content-categories|content-tags|content-comments|events|event-registrations|seat-layouts|chatbots|testimonials|pricing|gallery|organizations|payments|shop|products|product-categories|orders|coupons|invoices|subscriptions|bookings|booking-services|crm|contacts|deals|crm-tags|communities|affiliates|affiliate-payouts|variables|pixels|campaigns|campaign-lists|search|attachment>/<action:[\w-]+>' => 'admin/<controller>/<action>',
    'admin/<controller:users|roles|languages|translations|subscribers|activity-log|settings|files|notifications|email-logs|content|content-types|content-categories|content-tags|content-comments|events|event-registrations|seat-layouts|chatbots|testimonials|pricing|gallery|organizations|payments|shop|products|product-categories|orders|coupons|invoices|subscriptions|bookings|booking-services|crm|contacts|deals|crm-tags|communities|affiliates|affiliate-payouts|variables|pixels|campaigns|campaign-lists|search|attachment>' => 'admin/<controller>/index',

    // ===================
    // USER AREA
    // ===================
    'user/profile' => 'user/profile',
    'user/settings' => 'user/settings',
    'notification' => 'notification/index',
    'notification/<action:[\w-]+>/<id:\d+>' => 'notification/<action>',

    // ===================
    // EMAIL TRACKING
    // ===================
    'email/track/<id:[\w-]+>' => 'email/track',

    // ===================
    // ATTACHMENTS
    // ===================
    'download/<id:\d+>' => 'admin/attachment/download',

    // ===================
    // CONTENT (Blog, News, Articles, FAQ, Pages)
    // ===================
    '<type:blog|news|article|page|faq>' => 'content/index',
    '<type:blog|news|article|page|faq>/category/<category:[\w-]+>' => 'content/category',
    '<type:blog|news|article|page|faq>/tag/<tag:[\w-]+>' => 'content/tag',
    '<type:blog|news|article|page|faq>/<slug:[\w-]+>' => 'content/view',

    // ===================
    // EVENTS
    // ===================
    'events' => 'event/index',
    'events/<filter:upcoming|past|online>' => 'event/index',
    'event/<slug:[\w-]+>' => 'event/view',
    'event/<slug:[\w-]+>/register' => 'event/register',
    'event/<slug:[\w-]+>/select-seat' => 'event/select-seat',
    'event/<slug:[\w-]+>/password' => 'event/password',
    'event/<slug:[\w-]+>/calendar' => 'event/calendar',
    'event/confirm/<token:[\w-]+>' => 'event/confirm',
    'event/registration/<token:[\w-]+>' => 'event/registration',
    'event/cancel/<token:[\w-]+>' => 'event/cancel',
    'event/check-in/<token:[\w-]+>' => 'event/check-in',
    'event/check-in' => 'event/check-in',
    'event/check-seat-availability' => 'event/check-seat-availability',
    'my-registrations' => 'event/my-registrations',

    // ===================
    // CHATBOT API
    // ===================
    'chatbot/send' => 'chatbot/send',
    'chatbot/stream' => 'chatbot/stream',
    'chatbot/config' => 'chatbot/config',

    // ===================
    // SHOP
    // ===================
    'shop' => 'shop/index',
    'shop/category/<slug:[\w-]+>' => 'shop/category',
    'shop/product/<slug:[\w-]+>' => 'shop/product',
    'cart' => 'cart/index',
    'cart/<action:[\w-]+>' => 'cart/<action>',
    'checkout' => 'checkout/index',
    'checkout/<action:[\w-]+>' => 'checkout/<action>',
    'orders' => 'order/index',
    'order/<id:\d+>' => 'order/view',

    // ===================
    // BOOKING
    // ===================
    'book' => 'booking/index',
    'book/<slug:[\w-]+>' => 'booking/service',
    'book/<slug:[\w-]+>/confirm' => 'booking/confirm',
    'my-bookings' => 'booking/my-bookings',
    'booking/<token:[\w-]+>' => 'booking/view',
    'booking/<token:[\w-]+>/cancel' => 'booking/cancel',
    'booking/<token:[\w-]+>/reschedule' => 'booking/reschedule',

    // ===================
    // COMMUNITY
    // ===================
    'community' => 'community/index',
    'community/<slug:[\w-]+>' => 'community/view',
    'community/<slug:[\w-]+>/join' => 'community/join',
    'community/<slug:[\w-]+>/post/<id:\d+>' => 'community/post',

    // ===================
    // AFFILIATES
    // ===================
    'affiliate' => 'affiliate/index',
    'affiliate/dashboard' => 'affiliate/dashboard',
    'ref/<code:[\w-]+>' => 'affiliate/track',

    // ===================
    // PAYMENTS & INVOICES
    // ===================
    'payment/webhook/<provider:stripe|paypal>' => 'payment/webhook',
    'invoice/<token:[\w-]+>' => 'invoice/view',
    'invoice/<token:[\w-]+>/pay' => 'invoice/pay',
    'invoice/<token:[\w-]+>/pdf' => 'invoice/pdf',
];
