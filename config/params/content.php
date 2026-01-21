<?php
/**
 * Content Management System Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Configurable content system that can serve as:
 *   - Blog
 *   - News
 *   - Articles
 *   - Pages
 *   - Or any custom content type defined in admin
 *
 * Usage:
 *   ContentHelper::isEnabled()
 *   ContentHelper::getConfig('comments.moderation', 'all')
 *   ContentHelper::getLatest(5, 'blog')
 *   ContentWidget::widget(['type' => 'blog', 'limit' => 5])
 *
 * Models: ContentType, Content, ContentCategory, ContentTag, ContentComment
 * Tables: content_type, content, content_category, content_tag, content_tag_relation, content_comment
 */

return [
    'enabled' => true,

    // Site label for content section (displayed in navigation, titles)
    'siteLabel' => 'Content',               // ⚙️ DB: content_site_label

    // Which content types are enabled for this client
    // Empty array = all types enabled
    // Example: ['blog', 'page'] - only blog and page types available
    'enabledTypes' => [],

    // Pagination settings
    'pagination' => [
        'pageSize' => 12,                   // ⚙️ DB: content_page_size
        'pageSizeOptions' => [12, 24, 48],
    ],

    // Excerpt and reading time
    'excerptLength' => 200,                 // ⚙️ DB: content_excerpt_length
    'readingTimeWpm' => 200,                // ⚙️ DB: content_reading_time_wpm

    // Publishing workflow
    'publishing' => [
        'requireApproval' => false,         // ⚙️ DB: content_require_approval
        'enableScheduling' => true,         // Schedule future publish date
        'defaultStatus' => 'draft',         // draft, pending, published
    ],

    // Comments configuration
    'comments' => [
        'enabled' => true,                  // ⚙️ DB: content_allow_comments
        'moderation' => 'all',              // ⚙️ DB: content_comments_moderation (all, guests, none)
        'allowGuests' => false,             // Allow non-logged-in comments
        'enableReplies' => true,            // Nested replies
        'maxDepth' => 3,                    // Reply nesting depth
    ],

    // SEO configuration
    'seo' => [
        'enableSlug' => true,           // URL slugs enabled
        'autoGenerateSlug' => true,     // Auto-generate from title
        'enableMetaFields' => true,     // Meta title, description, keywords

        // AI-powered auto-generation of SEO fields
        'autoGenerate' => [
            'enabled' => true,              // ⚙️ DB: content_seo_auto_generate
            'provider' => 'openai',         // ⚙️ DB: content_seo_provider (openai, anthropic)
            'model' => 'gpt-4o-mini',       // ⚙️ DB: content_seo_model
            'temperature' => 0.7,           // ⚙️ DB: content_seo_temperature
            'maxContentChars' => 1500,      // Max chars of content to include in prompt
        ],
    ],

    // Media configuration
    'media' => [
        'enableFeaturedImage' => true,
        'enableGallery' => true,
        'enableSlider' => true,
        'maxImagesPerGallery' => 20,
    ],

    // Block types available globally
    // Individual content types can further restrict these
    'blocks' => [
        'heading' => true,
        'paragraph' => true,
        'quote' => true,
        'list' => true,
        'callout' => true,
        'image' => true,
        'gallery' => true,              // Can be disabled for basic plans
        'slider' => true,               // Can be disabled for basic plans
        'divider' => true,
        'spacer' => true,
    ],

    // Widget defaults (ContentWidget)
    // Usage: ContentWidget::widget(['type' => 'blog', 'limit' => 5, 'layout' => 'grid'])
    'widget' => [
        'defaultLimit' => 5,            // Number of items to show
        'defaultLayout' => 'list',      // list, grid, cards, carousel
        'defaultColumns' => 3,          // Grid columns (for grid/cards layout)
        'showImage' => true,            // Show featured image
        'showExcerpt' => true,          // Show excerpt/summary
        'showDate' => true,             // Show publish date
        'showAuthor' => false,          // Show author name
        'showCategory' => false,        // Show category badge
        'showReadingTime' => true,      // Show reading time estimate
        'moreLink' => false,            // Show "View all" link
        'moreLinkText' => 'View all',   // Link text (translated via T::t)
    ],

    // Admin settings
    'admin' => [
        'enableBulkActions' => true,    // Bulk edit/delete
        'enableExport' => false,        // Export to CSV
    ],

    // Permission settings (minimum role to perform action)
    'permissions' => [
        'create' => 'moderator',        // Who can create content
        'publish' => 'admin',           // Who can publish directly
        'delete' => 'admin',            // Who can delete
        'manageTypes' => 'superadmin',  // Who can manage content types
        'manageComments' => 'moderator', // Who can moderate comments
    ],
];
