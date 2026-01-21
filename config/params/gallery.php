<?php
/**
 * Gallery Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Image/video gallery widget with multiple layouts and optional albums.
 * Integrates with existing File model and EntityAttachment system.
 *
 * INTEGRATION POINTS:
 *   - Helper: GalleryHelper (query images, check config, parse videos)
 *   - Widget: GalleryWidget (display in views with multiple layouts)
 *   - Models: Gallery (albums), GalleryItem (images/videos)
 *   - Admin: /admin/gallery (CRUD management when albums enabled)
 *
 * WIDGET USAGE:
 *   <?php echo GalleryWidget::widget(['images' => ['/img/1.jpg', '/img/2.jpg']])
 *   <?php echo GalleryWidget::widget(['fileIds' => [1, 2, 3], 'layout' => 'masonry'])
 *   <?php echo GalleryWidget::widget(['entityType' => 'Product', 'entityId' => $product->id])
 *   <?php echo GalleryWidget::widget(['gallerySlug' => 'portfolio-2024', 'layout' => 'carousel'])
 */

return [
    'enabled' => true,

    // ============================================================
    // Albums Feature (optional)
    // ============================================================
    // When enabled, allows organizing images into named collections
    // with admin CRUD at /admin/gallery
    'albums' => [
        'enabled' => true,  // Enable for album organization and admin CRUD at /admin/gallery
    ],

    // ============================================================
    // Default Layout Settings
    // ============================================================
    'defaultLayout' => 'grid',              // 'grid', 'masonry', 'carousel', 'lightbox'
    'defaultColumns' => 4,                  // 2-6 columns for grid/masonry
    'defaultThumbnailSize' => 400,          // Thumbnail size in pixels
    'defaultAspectRatio' => '4:3',          // '1:1', '4:3', '16:9', 'auto'
    'defaultLimit' => 20,                   // Default number of items to show

    // ============================================================
    // Display Options
    // ============================================================
    'showCaptions' => true,                 // Show image captions
    'lazyLoad' => true,                     // Enable lazy loading
    'showDownload' => false,                // Show download button

    // ============================================================
    // Lightbox Settings (GLightbox)
    // ============================================================
    'lightbox' => [
        'enabled' => true,                  // Enable lightbox on click
        'loop' => true,                     // Loop through images
        'zoomable' => true,                 // Allow zoom on images
        'draggable' => true,                // Allow drag navigation
        'slideEffect' => 'fade',            // 'zoom', 'fade', 'slide'
        'closeOnOutsideClick' => true,      // Close when clicking outside
    ],

    // ============================================================
    // Carousel Settings (Bootstrap 5)
    // ============================================================
    'carousel' => [
        'autoplay' => true,                 // Auto-advance slides
        'interval' => 5000,                 // Slide interval in ms
        'showIndicators' => true,           // Show slide indicators
        'showControls' => true,             // Show prev/next controls
        'fade' => false,                    // Use fade transition
        'pauseOnHover' => true,             // Pause on mouse hover
    ],

    // ============================================================
    // Video Support
    // ============================================================
    'video' => [
        'enabled' => true,                  // Enable video support
        'providers' => ['youtube', 'vimeo', 'upload'],  // Allowed providers
        'autoplayInLightbox' => false,      // Autoplay video when opened
    ],

    // ============================================================
    // Animation (AOS integration)
    // ============================================================
    'animation' => [
        'enabled' => true,                  // Enable AOS animations
        'default' => 'fade-up',             // Default animation
        'delay' => 100,                     // Delay between items (ms)
        'duration' => 600,                  // Animation duration (ms)
    ],

    // ============================================================
    // Image Processing
    // ============================================================
    'thumbnails' => [
        'sizes' => [200, 400, 800],         // Available thumbnail sizes
        'quality' => 85,                    // JPEG quality (1-100)
    ],
];
