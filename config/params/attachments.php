<?php
/**
 * Attachments Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Multi-file attachment system with per-entity configuration.
 * Supports drag-drop upload, ordering, captions, visibility control, and download tracking.
 *
 * INTEGRATION POINTS:
 *   - Helper: AttachmentHelper (app\helpers\AttachmentHelper)
 *   - Model: EntityAttachment (app\models\EntityAttachment)
 *   - Widget: AttachmentsCard (admin), AttachmentsWidget (public)
 *   - Controller: admin/AttachmentController (AJAX endpoints)
 *   - Database: entity_attachment table (junction to file table)
 *   - Uses: File model and FileHelper for actual file storage
 *
 * HOW IT WORKS:
 *   1. Admin uploads file(s) via drag-drop widget
 *   2. AttachmentHelper::attach() validates and saves to file table
 *   3. EntityAttachment record created with caption, visibility, sort_order
 *   4. Files displayed via AttachmentsWidget on public pages
 *   5. Download tracking increments counter on each download
 *
 * PER-ENTITY CONFIGURATION:
 *   Each entity can have different limits and allowed file types.
 *   Set 'allowedExtensions' to:
 *     - null: Use global defaults (all categories)
 *     - ['image', 'document']: Restrict to extension categories
 *     - ['pdf', 'jpg', 'png']: Restrict to specific extensions
 */

return [
    'enabled' => true,                          // ⚙️ DB: attachments_enabled
    'trackDownloads' => true,                   // ⚙️ DB: attachments_track_downloads
    'defaultPublic' => true,                    // ⚙️ DB: attachments_default_public

    // Global defaults (used when entity doesn't specify)
    'defaults' => [
        'maxFiles' => 20,                       // ⚙️ DB: attachments_max_files
        'maxFileSize' => 10,                    // ⚙️ DB: attachments_max_file_size (MB)
        'allowedExtensions' => [
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'],
            'video' => ['mp4', 'webm', 'mov', 'avi'],
            'audio' => ['mp3', 'wav', 'ogg', 'm4a'],
        ],
    ],

    // Per-entity configuration (overrides defaults)
    // Each entity can have: enabled, maxFiles, maxFileSize, allowedExtensions
    // DB keys follow pattern: attachments_{entity_lowercase}_{setting}
    'entities' => [
        'Content' => [
            'enabled' => true,                  // ⚙️ DB: attachments_content_enabled
            'maxFiles' => 20,                   // ⚙️ DB: attachments_content_max_files
            'maxFileSize' => 10,                // ⚙️ DB: attachments_content_max_file_size
            'allowedExtensions' => null,        // null = use all defaults
        ],
        'ContentEvent' => [
            'enabled' => true,                  // ⚙️ DB: attachments_contentevent_enabled
            'maxFiles' => 10,                   // ⚙️ DB: attachments_contentevent_max_files
            'maxFileSize' => 5,                 // ⚙️ DB: attachments_contentevent_max_file_size
            'allowedExtensions' => ['image', 'document'],
        ],
        'Community' => [
            'enabled' => true,                  // ⚙️ DB: attachments_community_enabled
            'maxFiles' => 5,                    // ⚙️ DB: attachments_community_max_files
            'maxFileSize' => 5,                 // ⚙️ DB: attachments_community_max_file_size
            'allowedExtensions' => ['image', 'document'],
        ],
        'Product' => [
            'enabled' => true,                  // ⚙️ DB: attachments_product_enabled
            'maxFiles' => 20,                   // ⚙️ DB: attachments_product_max_files
            'maxFileSize' => 10,                // ⚙️ DB: attachments_product_max_file_size
            'allowedExtensions' => null,        // Products: all file types (gallery images + docs)
        ],
        'BookingService' => [
            'enabled' => true,                  // ⚙️ DB: attachments_bookingservice_enabled
            'maxFiles' => 5,                    // ⚙️ DB: attachments_bookingservice_max_files
            'maxFileSize' => 5,                 // ⚙️ DB: attachments_bookingservice_max_file_size
            'allowedExtensions' => ['image', 'document'],
        ],
        'CrmContact' => [
            'enabled' => true,                  // ⚙️ DB: attachments_crmcontact_enabled
            'maxFiles' => 10,                   // ⚙️ DB: attachments_crmcontact_max_files
            'maxFileSize' => 10,                // ⚙️ DB: attachments_crmcontact_max_file_size
            'allowedExtensions' => null,        // Contacts: all file types
        ],
        'Organization' => [
            'enabled' => true,                  // ⚙️ DB: attachments_organization_enabled
            'maxFiles' => 10,                   // ⚙️ DB: attachments_organization_max_files
            'maxFileSize' => 10,                // ⚙️ DB: attachments_organization_max_file_size
            'allowedExtensions' => ['image', 'document'],
        ],
        'ChatBot' => [
            'enabled' => true,                  // ⚙️ DB: attachments_chatbot_enabled
            'maxFiles' => 10,                   // ⚙️ DB: attachments_chatbot_max_files
            'maxFileSize' => 5,                 // ⚙️ DB: attachments_chatbot_max_file_size
            'allowedExtensions' => ['md', 'txt', 'json', 'yaml', 'yml', 'pdf'],
        ],
        'Subscriber' => [
            'enabled' => true,                  // ⚙️ DB: attachments_subscriber_enabled
            'maxFiles' => 10,                   // ⚙️ DB: attachments_subscriber_max_files
            'maxFileSize' => 10,                // ⚙️ DB: attachments_subscriber_max_file_size
            'allowedExtensions' => null,        // Subscribers: all file types
        ],
        'User' => [
            'enabled' => true,                  // ⚙️ DB: attachments_user_enabled
            'maxFiles' => 10,                   // ⚙️ DB: attachments_user_max_files
            'maxFileSize' => 10,                // ⚙️ DB: attachments_user_max_file_size
            'allowedExtensions' => null,        // Users: all file types
        ],
    ],
];
