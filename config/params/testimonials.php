<?php
/**
 * Testimonials Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Customer testimonials/reviews display widget.
 * Manage testimonials via admin panel at /admin/testimonials
 *
 * INTEGRATION POINTS:
 *   - Helper: TestimonialHelper (query testimonials, check config)
 *   - Widget: TestimonialWidget (display in views)
 *   - Model: Testimonial (database model)
 *   - Admin: /admin/testimonials (CRUD management)
 *
 * WIDGET USAGE:
 *   <?php echo TestimonialWidget::widget()
 *   <?php echo TestimonialWidget::widget(['layout' => 'carousel', 'limit' => 5])
 *   <?php echo TestimonialWidget::widget(['featured' => true, 'title' => 'What Our Clients Say'])
 */

return [
    'enabled' => true,

    // Display options
    'showRating' => true,               // Show star ratings
    'showCompany' => true,              // Show company/organization
    'showAuthorImage' => true,          // Show author photos
    'showSource' => false,              // Show source (Google, Facebook, etc.)

    // Default limits
    'defaultLimit' => 6,                // Default number to show
    'featuredLimit' => 3,               // Default featured limit

    // Default widget settings
    'defaultLayout' => 'cards',         // 'cards', 'carousel', 'list', 'grid', 'masonry'
    'defaultColumns' => 3,              // Columns for grid/cards layout
];
