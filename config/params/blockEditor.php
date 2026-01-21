<?php
/**
 * Block Editor Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Centralized configuration for the Editor.js block editor widget.
 * Used across all entities: Content, Events, Organizations, Products, Communities.
 *
 * USAGE:
 *
 * 1. Global config (applies to ALL editors):
 *    Edit this file to change defaults for all editors site-wide
 *
 * 2. Per-editor override:
 *    BlockEditorCard::widget([
 *        'model' => $model,
 *        'attribute' => 'description',
 *        'allowedBlocks' => [              // Override global config
 *            'heading' => true,
 *            'paragraph' => true,
 *            'list' => false,               // Disable lists for this editor
 *        ],
 *        'debug' => true,                   // Enable debug for this editor only
 *    ])
 *
 * 3. Programmatic access:
 *    Yii::$app->params['blockEditor']['allowedBlocks']['image']
 *
 * INSTALLED BLOCKS (all installed, enable/disable in config):
 *
 * Basic Blocks (enabled by default):
 *   ✅ heading      - H2, H3, H4 headings
 *   ✅ paragraph    - Text paragraphs with inline formatting
 *   ✅ list         - Ordered/unordered lists
 *   ✅ quote        - Block quotes with citation
 *   ✅ image        - Image upload/embed (requires upload endpoint)
 *   ✅ delimiter    - Horizontal divider line
 *   ✅ callout      - Warning/info/tip boxes
 *
 * Advanced Blocks (disabled by default):
 *   ⬜ table        - Tables with rows/columns
 *   ⬜ code         - Code blocks with syntax highlighting
 *   ⬜ embed        - YouTube, Vimeo, Twitter, Instagram embeds
 *   ⬜ checklist    - Todo checklist items
 *   ⬜ link         - Link preview cards (requires endpoint)
 *   ⬜ raw          - Raw HTML embed (CAUTION: security risk!)
 *   ⬜ nestedList   - Advanced nested lists (alternative to 'list')
 *   ⬜ attaches     - File attachments (requires endpoint)
 *
 * Inline Tools (disabled by default):
 *   ⬜ marker       - Highlighted text (CMD+SHIFT+M)
 *   ⬜ inlineCode   - Inline code formatting (CMD+SHIFT+C)
 *   ⬜ underline    - Underline text (CMD+U)
 *
 * To enable a block:
 *   Set its value to true in 'allowedBlocks' below
 */

return [
    // ========================================
    // GLOBAL BLOCK AVAILABILITY
    // ========================================
    // Controls which blocks are available across ALL editors
    // Individual editors can override this (see usage above)
    'allowedBlocks' => [
        // ===== BASIC BLOCKS (enabled by default) =====
        'heading' => true,          // H2, H3, H4 headings
        'paragraph' => true,        // Text paragraphs
        'list' => true,             // Ordered/unordered lists
        'quote' => true,            // Block quotes with citation
        'image' => true,            // Image upload/embed
        'delimiter' => true,        // Horizontal divider
        'callout' => true,          // Warning/info/tip boxes

        // ===== ADVANCED BLOCKS (disabled by default, enable as needed) =====
        'table' => false,           // Tables with rows/columns
        'code' => false,            // Code blocks with syntax highlighting
        'embed' => false,           // YouTube, Vimeo, Twitter, Instagram embeds
        'checklist' => true,       // Todo checklist items
        'link' => true,            // Link preview cards (requires endpoint)
        'raw' => false,             // Raw HTML embed (CAUTION: security risk!)
        'nestedList' => false,      // Advanced nested lists (alternative to 'list')
        'attaches' => true,        // File attachments (requires endpoint)

        // ===== INLINE FORMATTING TOOLS (disabled by default) =====
        'marker' => false,          // Highlight text (CMD+SHIFT+M)
        'inlineCode' => false,      // Inline code formatting (CMD+SHIFT+C)
        'underline' => false,       // Underline text (CMD+U)
    ],

    // ========================================
    // EDITOR DEFAULTS
    // ========================================
    // Default placeholder text (can be overridden per widget)
    'placeholder' => 'Start writing...',

    // Default image upload endpoint
    // This endpoint must return JSON: {success: 1, file: {url: "..."}}
    'imageUploadUrl' => '/admin/content/upload-image',

    // ========================================
    // BEHAVIOR
    // ========================================
    'autofocus' => false,           // Auto-focus on editor load
    'debug' => false,               // Enable console logging (useful for troubleshooting)

    // ========================================
    // APPEARANCE
    // ========================================
    'minHeight' => 400,             // Minimum editor height in pixels

    // ========================================
    // BLOCK-SPECIFIC SETTINGS
    // ========================================
    // Heading levels available
    'headingLevels' => [2, 3, 4],   // H2, H3, H4 (H1 reserved for page title)

    // List styles
    'listDefaultStyle' => 'unordered',  // unordered, ordered
];
