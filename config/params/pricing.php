<?php
/**
 * Pricing Tables Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Pricing plans/tiers display widget for pricing pages.
 * Manage plans via admin panel at /admin/pricing
 *
 * INTEGRATION POINTS:
 *   - Helper: PricingHelper (query plans, check config)
 *   - Widget: PricingWidget (display in views)
 *   - Model: PricingPlan (database model)
 *   - Admin: /admin/pricing (CRUD management)
 *
 * WIDGET USAGE:
 *   <?php echo PricingWidget::widget()
 *   <?php echo PricingWidget::widget(['layout' => 'table'])
 *   <?php echo PricingWidget::widget(['title' => 'Choose Your Plan', 'subtitle' => 'Simple pricing'])
 */

return [
    'enabled' => true,

    // Default settings
    'defaultCurrency' => 'EUR',         // Default currency for new plans
    'showBillingToggle' => false,       // Show monthly/yearly toggle
    'yearlyDiscount' => 20,             // Yearly discount percentage (if toggle enabled)

    // Default widget settings
    'defaultLayout' => 'cards',         // 'cards', 'table', 'minimal'
];
