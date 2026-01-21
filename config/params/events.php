<?php
/**
 * Events Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Complete event management system with registration, tickets, and check-in.
 * Events are a content type extension - each event has a content item plus event metadata.
 *
 * INTEGRATION POINTS:
 *   - Helper: EventHelper::getUpcoming(), EventHelper::register(), EventHelper::checkIn()
 *   - Models: ContentEvent, ContentEventTicket, ContentEventRegistration
 *   - Controllers: EventController (public), admin/EventsController, admin/EventRegistrationsController
 *   - Database: content_event, content_event_ticket, content_event_registration tables
 *   - URL Routes: /events, /events/view/<slug>, /events/register/<slug>
 *
 * FEATURES:
 *   - Event listings with filters (upcoming, past, online)
 *   - Flexible ticket types: free, fixed price, donation, energy exchange
 *   - Guest and user registration with email confirmation
 *   - Custom registration questions per event
 *   - Capacity management with waitlist support
 *   - Hidden/private events with password protection
 *   - Post-registration instructions with reveal timing
 *   - Attendee check-in with QR codes
 *   - ICS calendar file download
 *
 * PERMISSIONS (RBAC):
 *   - manageEvents: Full event management access
 *   - createEvent: Create new events
 *   - updateEvent: Edit any event
 *   - updateOwnEvent: Edit own events only
 *   - deleteEvent: Delete events
 *   - publishEvent: Publish/unpublish events
 *   - manageEventRegistrations: View and manage registrations
 *   - checkInAttendees: Check in attendees at events
 *   - exportRegistrations: Export registration data
 */

return [
    'enabled' => true,

    // Site label for events section
    'siteLabel' => 'Events',                // ⚙️ DB: events_site_label

    // Pagination settings
    'pagination' => [
        'pageSize' => 12,
    ],

    // Registration settings
    'registration' => [
        'guestAllowed' => true,             // ⚙️ DB: events_guest_registration
        'requireEmailConfirmation' => true, // ⚙️ DB: events_require_confirmation
        'confirmationExpiryHours' => 24,    // How long confirmation link is valid
        'maxPerUser' => 1,                  // Max registrations per user per event
    ],

    // Ticket defaults
    'tickets' => [
        'defaultCurrency' => 'EUR',         // ⚙️ DB: events_default_currency
        'allowDonation' => true,            // Allow donation-based tickets
        'allowExchange' => true,            // Allow energy exchange tickets
    ],

    // Capacity management
    'capacity' => [
        'enableWaitlist' => true,           // ⚙️ DB: events_waitlist_enabled
        'notifyWaitlist' => true,           // Email waitlisted when spots open
    ],

    // Check-in settings
    'checkIn' => [
        'enabled' => true,                  // ⚙️ DB: events_check_in_enabled
        'allowMultiple' => false,           // Allow checking in same person multiple times
        'generateQrCodes' => true,          // Generate QR codes for tickets
    ],

    // Email notifications
    'notifications' => [
        'sendConfirmation' => true,         // Send registration confirmation email
        'sendReminder' => true,             // Send reminder before event
        'reminderHoursBefore' => 24,        // ⚙️ DB: events_reminder_hours
        'notifyOrganizer' => true,          // Notify organizer of new registrations
    ],

    // Calendar integration
    'calendar' => [
        'enableIcs' => true,            // Allow ICS file download
        'enableGoogleCalendar' => true, // Add to Google Calendar link
    ],

    // Display settings
    'display' => [
        'showMap' => true,              // Show map for physical events
        'showOrganizer' => true,        // Show organizer info
        'showAttendeeCount' => true,    // Show "X attending"
        'showRemainingSpots' => true,   // Show remaining capacity
    ],

    // Admin settings
    'admin' => [
        'enableBulkActions' => true,
        'enableExport' => true,         // Export registrations to CSV
        'enableScanner' => true,        // QR code scanner for check-in
    ],
];
