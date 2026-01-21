<?php

namespace app\helpers;

use Yii;
use app\models\BookingService;
use app\models\BookingAvailability;
use app\models\BookingException;
use app\models\Booking;
use app\helpers\ActivityLogHelper;

/**
 * BookingHelper
 *
 * Helper class for booking/appointment functionality.
 *
 * Usage:
 *   // Check if booking is enabled
 *   if (BookingHelper::isEnabled()) { ... }
 *
 *   // Get services
 *   $services = BookingHelper::getServices(10);
 *   $featured = BookingHelper::getFeatured(4);
 *
 *   // Check availability
 *   $slots = BookingHelper::getAvailableSlots($serviceId, '2025-01-15');
 *   $available = BookingHelper::checkAvailability($serviceId, '2025-01-15', '10:00');
 *
 *   // Create booking
 *   $booking = BookingHelper::book($serviceId, $data);
 *
 *   // Confirm/cancel
 *   BookingHelper::confirmByToken($token);
 *   BookingHelper::cancel($bookingId, 'Reason');
 *
 * Configuration (params.php):
 *   'booking' => [
 *       'currency' => 'EUR',
 *       'timezone' => 'Europe/Ljubljana',
 *       'slotInterval' => 30,
 *       'confirmationRequired' => false,
 *   ]
 */
class BookingHelper
{
    /**
     * Check if booking feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['booking'] ?? false;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['booking'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            $dbKey = 'booking_' . self::camelToSnake($key);
            $dbValue = ConfigHelper::get($dbKey);
            if ($dbValue !== null) {
                return $dbValue;
            }
        }

        // Fall back to params for complex/nested configs
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private static function camelToSnake($input)
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    /**
     * Get default currency
     *
     * @return string
     */
    public static function getDefaultCurrency()
    {
        return self::getConfig('currency', 'EUR');
    }

    /**
     * Get default timezone
     *
     * @return string
     */
    public static function getDefaultTimezone()
    {
        return self::getConfig('timezone', 'UTC');
    }

    // -------------------------------------------------------------------------
    // Services
    // -------------------------------------------------------------------------

    /**
     * Get booking services
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return BookingService[]
     */
    public static function getServices($limit = 12, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return BookingService::findVisible()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get featured services
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return BookingService[]
     */
    public static function getFeatured($limit = 4, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return BookingService::findFeatured()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['sort_order' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get online services
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return BookingService[]
     */
    public static function getOnlineServices($limit = 12, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return BookingService::findVisible()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['in', 'location_type', [BookingService::LOCATION_ONLINE, BookingService::LOCATION_HYBRID]])
            ->orderBy(['sort_order' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get service by slug
     *
     * @param string $slug
     * @param int|null $organizationId
     * @return BookingService|null
     */
    public static function getBySlug($slug, $organizationId = null)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return BookingService::findBySlug($slug, $organizationId);
    }

    /**
     * Get service by ID
     *
     * @param int $id
     * @return BookingService|null
     */
    public static function getService($id)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return BookingService::findOne($id);
    }

    // -------------------------------------------------------------------------
    // Availability
    // -------------------------------------------------------------------------

    /**
     * Check if date/time is available for booking
     *
     * @param int $serviceId
     * @param string $date Date in Y-m-d format
     * @param string $time Time in H:i format
     * @param int $participants
     * @return array ['available' => bool, 'message' => string]
     */
    public static function checkAvailability($serviceId, $date, $time, $participants = 1)
    {
        if (!self::isEnabled()) {
            return ['available' => false, 'message' => T::t('Booking is not enabled.')];
        }

        $service = BookingService::findOne($serviceId);
        if (!$service) {
            return ['available' => false, 'message' => T::t('Service not found.')];
        }

        return $service->checkAvailability($date, $time, $participants);
    }

    /**
     * Get available time slots for a date
     *
     * @param int $serviceId
     * @param string $date Date in Y-m-d format
     * @param int $participants
     * @return array
     */
    public static function getAvailableSlots($serviceId, $date, $participants = 1)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $service = BookingService::findOne($serviceId);
        if (!$service) {
            return [];
        }

        return $service->getAvailableSlots($date, $participants);
    }

    /**
     * Get available dates for a month
     *
     * @param int $serviceId
     * @param int $year
     * @param int $month
     * @param int $participants
     * @return array Dates that have at least one available slot
     */
    public static function getAvailableDates($serviceId, $year, $month, $participants = 1)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $service = BookingService::findOne($serviceId);
        if (!$service) {
            return [];
        }

        $availableDates = [];
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);

            // Skip past dates
            if ($date < date('Y-m-d')) {
                continue;
            }

            $slots = $service->getAvailableSlots($date, $participants);
            if (!empty($slots)) {
                $availableDates[] = $date;
            }
        }

        return $availableDates;
    }

    /**
     * Get schedule summary for service
     *
     * @param int $serviceId
     * @return array
     */
    public static function getSchedule($serviceId)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return BookingAvailability::getScheduleSummary($serviceId);
    }

    /**
     * Get upcoming exceptions for service
     *
     * @param int $serviceId
     * @param int $limit
     * @return BookingException[]
     */
    public static function getUpcomingExceptions($serviceId, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return BookingException::findUpcoming($serviceId, null, $limit)->all();
    }

    // -------------------------------------------------------------------------
    // Bookings
    // -------------------------------------------------------------------------

    /**
     * Create a booking
     *
     * @param int $serviceId
     * @param array $data Booking data
     * @return array ['success' => bool, 'booking' => Booking|null, 'message' => string]
     */
    public static function book($serviceId, $data)
    {
        if (!self::isEnabled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking is not enabled.')];
        }

        $service = BookingService::findOne($serviceId);
        if (!$service) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Service not found.')];
        }

        // Check availability
        $participants = $data['participants'] ?? 1;
        $result = $service->checkAvailability($data['date'], $data['start_time'], $participants);
        if (!$result['available']) {
            return ['success' => false, 'booking' => null, 'message' => $result['message']];
        }

        // Create booking
        $booking = Booking::createFromService($service, $data);
        if (!$booking) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Failed to create booking.')];
        }

        return [
            'success' => true,
            'booking' => $booking,
            'message' => $service->requires_confirmation
                ? T::t('Booking submitted. Awaiting confirmation.')
                : T::t('Booking confirmed!'),
        ];
    }

    /**
     * Get booking by number
     *
     * @param string $bookingNumber
     * @return Booking|null
     */
    public static function getBooking($bookingNumber)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return Booking::findByBookingNumber($bookingNumber);
    }

    /**
     * Get booking by ID
     *
     * @param int $id
     * @return Booking|null
     */
    public static function getBookingById($id)
    {
        if (!self::isEnabled()) {
            return null;
        }

        return Booking::findOne($id);
    }

    /**
     * Confirm booking by token
     *
     * @param string $token
     * @return array ['success' => bool, 'booking' => Booking|null, 'message' => string]
     */
    public static function confirmByToken($token)
    {
        if (!self::isEnabled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking is not enabled.')];
        }

        $booking = Booking::findByConfirmationToken($token);
        if (!$booking) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Invalid confirmation token.')];
        }

        if ($booking->isConfirmed()) {
            return ['success' => true, 'booking' => $booking, 'message' => T::t('Booking was already confirmed.')];
        }

        if ($booking->isCanceled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('This booking has been canceled.')];
        }

        if ($booking->confirm()) {
            // Log booking confirmation
            ActivityLogHelper::log(
                'booking_confirmed',
                'booking',
                $booking->id,
                [
                    'service_id' => $booking->service_id,
                    'date' => $booking->date,
                    'time' => $booking->time,
                    'confirmation_method' => 'token',
                ]
            );

            return ['success' => true, 'booking' => $booking, 'message' => T::t('Booking confirmed!')];
        }

        return ['success' => false, 'booking' => null, 'message' => T::t('Failed to confirm booking.')];
    }

    /**
     * Cancel booking
     *
     * @param int $bookingId
     * @param string|null $reason
     * @param string $canceledBy
     * @return array ['success' => bool, 'booking' => Booking|null, 'message' => string]
     */
    public static function cancel($bookingId, $reason = null, $canceledBy = Booking::CANCELED_BY_CUSTOMER)
    {
        if (!self::isEnabled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking is not enabled.')];
        }

        $booking = Booking::findOne($bookingId);
        if (!$booking) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking not found.')];
        }

        if ($booking->isCanceled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking is already canceled.')];
        }

        // Check if customer can cancel
        if ($canceledBy === Booking::CANCELED_BY_CUSTOMER && !$booking->canBeCanceledByCustomer()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('This booking cannot be canceled.')];
        }

        // Calculate refund if applicable
        $refundAmount = null;
        if ($booking->isEligibleForRefund()) {
            $refundAmount = $booking->price;
        }

        if ($booking->cancel($reason, $canceledBy, $refundAmount)) {
            // Log booking cancellation
            ActivityLogHelper::log(
                'booking_cancelled',
                'booking',
                $booking->id,
                [
                    'service_id' => $booking->service_id,
                    'date' => $booking->date,
                    'time' => $booking->time,
                    'reason' => $reason,
                    'canceled_by' => $canceledBy,
                    'refund_amount' => $refundAmount,
                ]
            );

            return ['success' => true, 'booking' => $booking, 'message' => T::t('Booking canceled.')];
        }

        return ['success' => false, 'booking' => null, 'message' => T::t('Failed to cancel booking.')];
    }

    /**
     * Reschedule booking
     *
     * @param int $bookingId
     * @param string $newDate
     * @param string $newTime
     * @return array ['success' => bool, 'booking' => Booking|null, 'message' => string]
     */
    public static function reschedule($bookingId, $newDate, $newTime)
    {
        if (!self::isEnabled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking is not enabled.')];
        }

        $booking = Booking::findOne($bookingId);
        if (!$booking) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking not found.')];
        }

        if ($booking->isCanceled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Cannot reschedule a canceled booking.')];
        }

        $newBooking = $booking->reschedule($newDate, $newTime);
        if (!$newBooking) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Failed to reschedule. Time slot may not be available.')];
        }

        // Log booking reschedule
        ActivityLogHelper::log(
            'booking_rescheduled',
            'booking',
            $newBooking->id,
            [
                'original_booking_id' => $booking->id,
                'old_date' => $booking->date,
                'old_time' => $booking->time,
                'new_date' => $newDate,
                'new_time' => $newTime,
            ]
        );

        return ['success' => true, 'booking' => $newBooking, 'message' => T::t('Booking rescheduled successfully.')];
    }

    /**
     * Check in by token
     *
     * @param string $token
     * @return array ['success' => bool, 'booking' => Booking|null, 'message' => string]
     */
    public static function checkIn($token)
    {
        if (!self::isEnabled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Booking is not enabled.')];
        }

        $booking = Booking::findByCheckInToken($token);
        if (!$booking) {
            return ['success' => false, 'booking' => null, 'message' => T::t('Invalid check-in token.')];
        }

        if ($booking->check_in_at) {
            return ['success' => true, 'booking' => $booking, 'message' => T::t('Already checked in.')];
        }

        if ($booking->isCanceled()) {
            return ['success' => false, 'booking' => null, 'message' => T::t('This booking has been canceled.')];
        }

        if ($booking->checkIn()) {
            // Log booking check-in
            ActivityLogHelper::log(
                'booking_checked_in',
                'booking',
                $booking->id,
                [
                    'service_id' => $booking->service_id,
                    'date' => $booking->date,
                    'time' => $booking->time,
                    'check_in_time' => time(),
                ]
            );

            return ['success' => true, 'booking' => $booking, 'message' => T::t('Check-in successful!')];
        }

        return ['success' => false, 'booking' => null, 'message' => T::t('Failed to check in.')];
    }

    /**
     * Get user's bookings
     *
     * @param int|null $userId
     * @param int $limit
     * @return Booking[]
     */
    public static function getUserBookings($userId = null, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $userId = $userId ?? (Yii::$app->user->id ?? null);
        if (!$userId) {
            return [];
        }

        return Booking::findByUser($userId)
            ->limit($limit)
            ->all();
    }

    /**
     * Get user's upcoming bookings
     *
     * @param int|null $userId
     * @param int $limit
     * @return Booking[]
     */
    public static function getUserUpcomingBookings($userId = null, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $userId = $userId ?? (Yii::$app->user->id ?? null);
        if (!$userId) {
            return [];
        }

        return Booking::findByUser($userId)
            ->andWhere(['>=', 'date', date('Y-m-d')])
            ->andWhere(['not in', 'status', [Booking::STATUS_CANCELED, Booking::STATUS_RESCHEDULED]])
            ->orderBy(['date' => SORT_ASC, 'start_time' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get bookings by email
     *
     * @param string $email
     * @param int $limit
     * @return Booking[]
     */
    public static function getBookingsByEmail($email, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return Booking::findByEmail($email)
            ->limit($limit)
            ->all();
    }

    // -------------------------------------------------------------------------
    // Calendar / ICS
    // -------------------------------------------------------------------------

    /**
     * Generate ICS calendar content
     *
     * @param Booking $booking
     * @return string
     */
    public static function generateICS($booking)
    {
        $service = $booking->service;
        $location = $booking->getEffectiveLocation();
        $meetingUrl = $booking->getEffectiveMeetingUrl();

        $uid = $booking->booking_number . '@' . Yii::$app->request->hostName;
        $dtstamp = gmdate('Ymd\THis\Z');
        $dtstart = gmdate('Ymd\THis\Z', strtotime("{$booking->date} {$booking->start_time}"));
        $dtend = gmdate('Ymd\THis\Z', strtotime("{$booking->date} {$booking->end_time}"));

        $summary = $service ? $service->name : T::t('Booking');
        $description = $booking->customer_notes ?: '';

        if ($meetingUrl) {
            $description .= "\n\n" . T::t('Meeting URL') . ': ' . $meetingUrl;
        }

        $locationStr = '';
        if ($location) {
            $locationStr = "LOCATION:" . self::escapeICS($location) . "\r\n";
        }

        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//Yii2 Booking System//EN\r\n";
        $ics .= "CALSCALE:GREGORIAN\r\n";
        $ics .= "METHOD:REQUEST\r\n";
        $ics .= "BEGIN:VEVENT\r\n";
        $ics .= "UID:{$uid}\r\n";
        $ics .= "DTSTAMP:{$dtstamp}\r\n";
        $ics .= "DTSTART:{$dtstart}\r\n";
        $ics .= "DTEND:{$dtend}\r\n";
        $ics .= "SUMMARY:" . self::escapeICS($summary) . "\r\n";
        $ics .= "DESCRIPTION:" . self::escapeICS($description) . "\r\n";
        $ics .= $locationStr;
        $ics .= "STATUS:CONFIRMED\r\n";
        $ics .= "END:VEVENT\r\n";
        $ics .= "END:VCALENDAR\r\n";

        return $ics;
    }

    /**
     * Escape string for ICS format
     *
     * @param string $str
     * @return string
     */
    protected static function escapeICS($str)
    {
        return str_replace(["\n", "\r", ",", ";", "\\"], ["\\n", "", "\\,", "\\;", "\\\\"], $str);
    }

    // -------------------------------------------------------------------------
    // Statistics
    // -------------------------------------------------------------------------

    /**
     * Get booking statistics
     *
     * @param int|null $serviceId
     * @param int|null $organizationId
     * @param string $period day|week|month|year
     * @return array
     */
    public static function getStats($serviceId = null, $organizationId = null, $period = 'month')
    {
        if (!self::isEnabled()) {
            return [];
        }

        // Calculate period start
        switch ($period) {
            case 'day':
                $start = date('Y-m-d');
                break;
            case 'week':
                $start = date('Y-m-d', strtotime('monday this week'));
                break;
            case 'year':
                $start = date('Y-01-01');
                break;
            case 'month':
            default:
                $start = date('Y-m-01');
                break;
        }

        $query = Booking::find()
            ->andFilterWhere(['service_id' => $serviceId])
            ->andFilterWhere(['organization_id' => $organizationId])
            ->andWhere(['>=', 'date', $start]);

        $totalBookings = (clone $query)->count();
        $confirmedBookings = (clone $query)->andWhere(['status' => Booking::STATUS_CONFIRMED])->count();
        $completedBookings = (clone $query)->andWhere(['status' => Booking::STATUS_COMPLETED])->count();
        $canceledBookings = (clone $query)->andWhere(['status' => Booking::STATUS_CANCELED])->count();
        $totalRevenue = (clone $query)->andWhere(['payment_status' => Booking::PAYMENT_PAID])->sum('price') ?? 0;
        $avgRating = (clone $query)->andWhere(['not', ['rating' => null]])->average('rating');

        $upcomingQuery = Booking::findUpcoming()
            ->andFilterWhere(['service_id' => $serviceId])
            ->andFilterWhere(['organization_id' => $organizationId]);

        return [
            'totalBookings' => (int) $totalBookings,
            'confirmedBookings' => (int) $confirmedBookings,
            'completedBookings' => (int) $completedBookings,
            'canceledBookings' => (int) $canceledBookings,
            'cancellationRate' => $totalBookings > 0 ? round(($canceledBookings / $totalBookings) * 100, 1) : 0,
            'totalRevenue' => (float) $totalRevenue,
            'avgRating' => $avgRating ? round($avgRating, 1) : null,
            'upcomingCount' => (int) $upcomingQuery->count(),
        ];
    }

    // -------------------------------------------------------------------------
    // Formatting
    // -------------------------------------------------------------------------

    /**
     * Format price
     *
     * @param float $amount
     * @param string|null $currency
     * @return string
     */
    public static function formatPrice($amount, $currency = null)
    {
        if ($amount <= 0) {
            return T::t('Free');
        }

        $currency = $currency ?? self::getDefaultCurrency();
        return Yii::$app->formatter->asCurrency($amount, $currency);
    }

    /**
     * Format duration
     *
     * @param int $minutes
     * @return string
     */
    public static function formatDuration($minutes)
    {
        if ($minutes >= 60) {
            $hours = floor($minutes / 60);
            $mins = $minutes % 60;

            if ($mins > 0) {
                return strtr(T::t('{hours}h {minutes}min'), [
                    '{hours}' => $hours,
                    '{minutes}' => $mins,
                ]);
            }

            return strtr(T::t('{hours} hour(s)'), ['{hours}' => $hours]);
        }

        return strtr(T::t('{minutes} minutes'), ['{minutes}' => $minutes]);
    }
}
