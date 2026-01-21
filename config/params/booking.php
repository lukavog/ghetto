<?php
/**
 * Booking/Appointments Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Service scheduling and appointment booking system.
 *
 * KEY FEATURES:
 *   - Bookable services with duration, pricing, capacity
 *   - Weekly availability schedules
 *   - Holiday and exception management
 *   - Online, physical, or hybrid location types
 *   - Customer booking with confirmation workflow
 *   - Rescheduling and cancellation policies
 *   - Payment integration
 *   - ICS calendar integration
 *   - Email reminders
 *   - Check-in system with QR codes
 *   - Feedback and ratings
 *
 * DATABASE TABLES:
 *   - booking_service (services with pricing, duration, settings)
 *   - booking_availability (weekly schedules)
 *   - booking_exception (holidays, special hours, closures)
 *   - booking (customer appointments)
 *
 * INTEGRATION POINTS:
 *   - Helper: BookingHelper (main API for booking operations)
 *   - Models: BookingService, BookingAvailability, BookingException, Booking
 *   - Organization: Multi-tenant support via organization_id
 *   - Payments: Integration with PaymentHelper for paid bookings
 *   - Shop: Services can link to products for unified catalog
 *
 * USAGE EXAMPLES:
 *   // Get services
 *   $services = BookingHelper::getServices(10);
 *   $featured = BookingHelper::getFeatured(4);
 *
 *   // Check availability
 *   $slots = BookingHelper::getAvailableSlots($serviceId, '2025-01-15');
 *   $result = BookingHelper::checkAvailability($serviceId, '2025-01-15', '10:00');
 *
 *   // Create booking
 *   $result = BookingHelper::book($serviceId, [
 *       'customer_email' => 'user@example.com',
 *       'customer_name' => 'John Doe',
 *       'date' => '2025-01-15',
 *       'start_time' => '10:00',
 *       'participants' => 1,
 *   ]);
 *
 *   // Confirm/cancel
 *   BookingHelper::confirmByToken($token);
 *   BookingHelper::cancel($bookingId, 'Reason');
 *
 *   // ICS calendar
 *   $ics = BookingHelper::generateICS($booking);
 */

return [
    'enabled' => true,

    // -------------------------------------------------------------------------
    // General Settings
    // -------------------------------------------------------------------------
    //
    'currency' => 'EUR',                    // Default currency
    'timezone' => 'Europe/Ljubljana',       // Default timezone for scheduling
    'slotInterval' => 30,                   // Slot interval in minutes (15, 30, 60)

    // -------------------------------------------------------------------------
    // Booking Defaults
    // -------------------------------------------------------------------------
    //
    'defaults' => [
        'duration' => 60,                   // Default service duration (minutes)
        'bufferBefore' => 0,                // Buffer before appointments (minutes)
        'bufferAfter' => 15,                // Buffer after appointments (minutes)
        'maxParticipants' => 1,             // Default capacity per slot
        'minAdvanceHours' => 2,             // Minimum hours in advance to book
        'maxAdvanceHours' => 720,           // Maximum hours in advance (30 days)
    ],

    // -------------------------------------------------------------------------
    // Confirmation Settings
    // -------------------------------------------------------------------------
    //
    'confirmation' => [
        'requireConfirmation' => false,     // Admin must confirm bookings
        'requirePayment' => false,          // Require payment before confirmation
        'autoConfirmFree' => true,          // Auto-confirm free bookings
        'confirmationMessage' => 'Your booking has been confirmed.',
    ],

    // -------------------------------------------------------------------------
    // Cancellation Settings
    // -------------------------------------------------------------------------
    //
    'cancellation' => [
        'defaultPolicy' => 'flexible',      // flexible, moderate, strict, none
        'flexibleHours' => 24,              // Hours before for flexible policy
        'moderateHours' => 48,              // Hours before for moderate policy
        'strictHours' => 72,                // Hours before for strict policy
        'allowReschedule' => true,          // Allow rescheduling
        'refundOnCancel' => true,           // Issue refunds for cancellations
    ],

    // -------------------------------------------------------------------------
    // Location Settings
    // -------------------------------------------------------------------------
    //
    'location' => [
        'defaultType' => 'physical',        // physical, online, hybrid
        'defaultLocation' => '',            // Default physical location
        'onlineMeetingProvider' => null,    // zoom, google_meet, teams, custom
        'autoGenerateMeetingUrl' => false,  // Auto-generate meeting URLs
    ],

    // -------------------------------------------------------------------------
    // Reminders and Notifications
    // -------------------------------------------------------------------------
    //
    'notifications' => [
        'sendConfirmation' => true,         // Send booking confirmation
        'sendReminders' => true,            // Send booking reminders
        'reminderHours' => [24, 1],         // Hours before to send reminders
        'sendFeedbackRequest' => true,      // Request feedback after appointment
        'feedbackDelayHours' => 24,         // Hours after to request feedback
    ],

    // -------------------------------------------------------------------------
    // Calendar Settings
    // -------------------------------------------------------------------------
    //
    'calendar' => [
        'enableICS' => true,                // Generate ICS calendar files
        'enableGoogleCalendar' => false,    // Google Calendar integration
        'enableOutlookCalendar' => false,   // Outlook Calendar integration
        'weekStartsOn' => 1,                // 0 = Sunday, 1 = Monday
        'displayDays' => 14,                // Days to show in calendar widget
    ],

    // -------------------------------------------------------------------------
    // Check-in Settings
    // -------------------------------------------------------------------------
    //
    'checkin' => [
        'enabled' => true,                  // Enable check-in feature
        'enableQRCode' => true,             // Generate QR codes for check-in
        'allowEarlyCheckin' => true,        // Allow early check-in
        'earlyCheckinMinutes' => 15,        // Minutes before appointment
    ],

    // -------------------------------------------------------------------------
    // Display Settings
    // -------------------------------------------------------------------------
    //
    'display' => [
        'showPrices' => true,               // Show prices on booking page
        'showDuration' => true,             // Show service duration
        'showCapacity' => false,            // Show remaining capacity
        'showDescription' => true,          // Show service description
        'itemsPerPage' => 12,               // Services per page
    ],
];
