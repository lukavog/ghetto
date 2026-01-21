<?php
/**
 * File Upload Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Centralized file upload settings for avatars and general files.
 * Uses web/uploads directory with subdirectories by type.
 *
 * INTEGRATION POINTS:
 *   - Helper: FileHelper (app\helpers\FileHelper)
 *   - Model: File (app\models\File)
 *   - Controller: UserController (avatar upload)
 *   - Database: file table, user.avatar_file_id
 *   - Directory: web/uploads/{avatars,images,documents}
 *
 * HOW IT WORKS:
 *   1. User uploads file via form
 *   2. FileHelper::upload() validates and saves file
 *   3. File record created in database with metadata
 *   4. For avatars: user.avatar_file_id updated
 *   5. Files served from /uploads/{type}/{filename}
 *
 * SECURITY CONSIDERATIONS:
 *   - Extension whitelist (only allowed types)
 *   - Size limit prevents DoS via large uploads
 *   - Unique filenames prevent overwrites
 *   - MIME type validation for images
 */

return [
    'enabled' => true,                      // Enable file upload system
    'maxSizeMb' => 10,                      // ⚙️ DB: files_max_size_mb
    'allowedExtensions' => [                // ⚙️ DB: files_allowed_extensions (CSV)
        'jpg', 'jpeg', 'png', 'gif', 'webp', // Images
        'pdf', 'doc', 'docx',                // Documents
        'xls', 'xlsx', 'csv',                // Spreadsheets
        'txt', 'zip',                        // Other
    ],
    'images' => [
        'maxWidth' => 2048,                 // ⚙️ DB: files_image_max_width
        'maxHeight' => 2048,                // ⚙️ DB: files_image_max_height
        'autoResize' => true,               // Auto-resize images exceeding max dimensions
    ],
    'avatars' => [
        'enabled' => true,                  // Enable user avatars
        'minSize' => 50,                    // Minimum avatar dimension (px)
        'maxSize' => 2000,                  // Maximum avatar dimension (px)
        'defaultUrl' => null,               // Custom default avatar URL (null = ui-avatars.com)
    ],
    'thumbnails' => [
        'enabled' => false,                 // Enable thumbnail generation
        'sizes' => [100, 200, 400],         // Thumbnail sizes to generate
    ],
];
