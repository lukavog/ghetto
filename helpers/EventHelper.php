<?php

namespace app\helpers;

use Yii;
use yii\helpers\Html;
use app\models\Content;
use app\models\ContentType;
use app\models\ContentEvent;
use app\models\ContentEventTicket;
use app\models\ContentEventRegistration;
use app\helpers\EmailHelper;
use app\helpers\ActivityLogHelper;

/**
 * EventHelper
 *
 * Helper class for managing events, registrations, and providing convenience methods.
 *
 * Usage:
 *   EventHelper::isEnabled();
 *   EventHelper::getConfig('guestRegistration', true);
 *   EventHelper::getUpcoming(5);
 *   EventHelper::getFeatured(3);
 *   EventHelper::register($event, $ticket, $data);
 *   EventHelper::confirmRegistration($token);
 *   EventHelper::getEventUrl($event);
 */
class EventHelper
{
    /**
     * Check if events feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['events'] ?? false;
        $eventsEnabled = Yii::$app->params['events']['enabled'] ?? false;

        return $featuresEnabled && $eventsEnabled;
    }

    /**
     * Get events configuration
     *
     * @param string|null $key Dot notation key (e.g., 'registration.guestAllowed')
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['events'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys (no dots), check DB first
        if (strpos($key, '.') === false) {
            // Map camelCase to snake_case for DB key
            $dbKey = 'events_' . self::camelToSnake($key);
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
     * Get event content type
     *
     * @return ContentType|null
     */
    public static function getEventType()
    {
        return ContentType::findBySlug('event');
    }

    /**
     * Get upcoming events
     *
     * @param int $limit
     * @param bool $publishedOnly Only get published content
     * @return ContentEvent[]
     */
    public static function getUpcoming($limit = 10, $publishedOnly = true)
    {
        if (!self::isEnabled()) {
            return [];
        }

        $query = ContentEvent::upcoming()
            ->joinWith('content')
            ->andWhere(['{{%content_event}}.visibility' => ContentEvent::VISIBILITY_PUBLIC])
            ->limit($limit);

        if ($publishedOnly) {
            $query->andWhere(['{{%content}}.status' => Content::STATUS_PUBLISHED])
                  ->andWhere(['{{%content}}.deleted_at' => null]);
        }

        return $query->all();
    }

    /**
     * Get featured events
     *
     * @param int $limit
     * @return ContentEvent[]
     */
    public static function getFeatured($limit = 5)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return ContentEvent::upcoming()
            ->joinWith('content')
            ->andWhere(['{{%content}}.status' => Content::STATUS_PUBLISHED])
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->andWhere(['{{%content}}.is_featured' => 1])
            ->andWhere(['{{%content_event}}.visibility' => ContentEvent::VISIBILITY_PUBLIC])
            ->orderBy(['{{%content_event}}.start_datetime' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get past events
     *
     * @param int $limit
     * @return ContentEvent[]
     */
    public static function getPast($limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return ContentEvent::past()
            ->joinWith('content')
            ->andWhere(['{{%content}}.status' => Content::STATUS_PUBLISHED])
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->andWhere(['{{%content_event}}.visibility' => ContentEvent::VISIBILITY_PUBLIC])
            ->limit($limit)
            ->all();
    }

    /**
     * Get events by location/city
     *
     * @param string $city
     * @param int $limit
     * @return ContentEvent[]
     */
    public static function getByCity($city, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return ContentEvent::upcoming()
            ->joinWith('content')
            ->andWhere(['{{%content}}.status' => Content::STATUS_PUBLISHED])
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->andWhere(['{{%content_event}}.visibility' => ContentEvent::VISIBILITY_PUBLIC])
            ->andWhere(['{{%content_event}}.location_city' => $city])
            ->limit($limit)
            ->all();
    }

    /**
     * Get online events
     *
     * @param int $limit
     * @return ContentEvent[]
     */
    public static function getOnlineEvents($limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        return ContentEvent::upcoming()
            ->joinWith('content')
            ->andWhere(['{{%content}}.status' => Content::STATUS_PUBLISHED])
            ->andWhere(['{{%content}}.deleted_at' => null])
            ->andWhere(['{{%content_event}}.visibility' => ContentEvent::VISIBILITY_PUBLIC])
            ->andWhere(['{{%content_event}}.is_online' => 1])
            ->limit($limit)
            ->all();
    }

    /**
     * Register for an event
     *
     * @param ContentEvent $event
     * @param ContentEventTicket $ticket
     * @param array $data Registration data
     * @return ContentEventRegistration|null
     */
    public static function register($event, $ticket, $data)
    {
        if (!self::isEnabled()) {
            return null;
        }

        // Validate event is open for registration
        if (!$event->isRegistrationOpen()) {
            return null;
        }

        // Validate ticket is available
        if (!$ticket->isAvailable()) {
            return null;
        }

        $quantity = $data['quantity'] ?? 1;

        // Check capacity
        if ($ticket->quantity_total !== null) {
            $remaining = $ticket->getRemainingQuantity();
            if ($remaining < $quantity) {
                return null;
            }
        }

        // Create registration
        $registration = new ContentEventRegistration();
        $registration->event_id = $event->id;
        $registration->ticket_id = $ticket->id;
        $registration->quantity = $quantity;

        // User or guest
        if (!Yii::$app->user->isGuest) {
            $registration->user_id = Yii::$app->user->id;
        } else {
            $registration->guest_name = $data['guest_name'] ?? null;
            $registration->guest_email = $data['guest_email'] ?? null;
            $registration->guest_phone = $data['guest_phone'] ?? null;
        }

        // Custom answers
        if (isset($data['custom_answers'])) {
            $registration->setCustomAnswersArray($data['custom_answers']);
        }

        // Payment info for paid tickets
        if ($ticket->type === ContentEventTicket::TYPE_FIXED) {
            $registration->payment_status = ContentEventRegistration::PAYMENT_PENDING;
            $registration->amount_paid = $ticket->price * $quantity;
            $registration->currency = $ticket->currency;
        } elseif ($ticket->type === ContentEventTicket::TYPE_DONATION) {
            $registration->payment_status = ContentEventRegistration::PAYMENT_PENDING;
            $registration->amount_paid = $data['donation_amount'] ?? $ticket->min_donation ?? 0;
            $registration->currency = $ticket->currency;
        }

        // Determine initial status
        if ($ticket->requires_approval || $event->registration_type === ContentEvent::REGISTRATION_APPROVAL) {
            $registration->status = ContentEventRegistration::STATUS_PENDING;
        } elseif ($event->isSoldOut() && $event->waitlist_enabled) {
            $registration->status = ContentEventRegistration::STATUS_WAITLIST;
        } else {
            // For guests, require email confirmation
            if (Yii::$app->user->isGuest && self::getConfig('registration.requireEmailConfirmation', true)) {
                $registration->status = ContentEventRegistration::STATUS_PENDING;
            } else {
                $registration->status = ContentEventRegistration::STATUS_CONFIRMED;
                $registration->confirmed_at = time();
            }
        }

        if ($registration->save()) {
            // Send confirmation email for guests
            if (Yii::$app->user->isGuest && self::getConfig('registration.requireEmailConfirmation', true)) {
                self::sendConfirmationEmail($registration);
            }

            return $registration;
        }

        return null;
    }

    /**
     * Confirm a registration by token
     *
     * @param string $token
     * @return ContentEventRegistration|null
     */
    public static function confirmRegistration($token)
    {
        $registration = ContentEventRegistration::findByConfirmationToken($token);

        if (!$registration || $registration->status !== ContentEventRegistration::STATUS_PENDING) {
            return null;
        }

        if ($registration->confirm()) {
            // Log registration confirmation
            ActivityLogHelper::log(
                'event_registration_confirmed',
                'event_registration',
                $registration->id,
                [
                    'event_id' => $registration->content_event_id,
                    'user_id' => $registration->user_id,
                    'email' => $registration->email,
                ]
            );

            return $registration;
        }

        return null;
    }

    /**
     * Cancel a registration
     *
     * @param ContentEventRegistration $registration
     * @param string|null $reason
     * @return bool
     */
    public static function cancelRegistration($registration, $reason = null)
    {
        if (!$registration->canBeCancelled()) {
            return false;
        }

        $result = $registration->cancel($reason);

        if ($result) {
            // Log registration cancellation
            ActivityLogHelper::log(
                'event_registration_cancelled',
                'event_registration',
                $registration->id,
                [
                    'event_id' => $registration->content_event_id,
                    'user_id' => $registration->user_id,
                    'reason' => $reason,
                ]
            );
        }

        return $result;
    }

    /**
     * Check in an attendee
     *
     * @param string $token Check-in token
     * @param int|null $staffId
     * @return ContentEventRegistration|null
     */
    public static function checkIn($token, $staffId = null)
    {
        $registration = ContentEventRegistration::findByCheckInToken($token);

        if (!$registration) {
            return null;
        }

        // Only check in confirmed registrations
        if ($registration->status !== ContentEventRegistration::STATUS_CONFIRMED) {
            return null;
        }

        if ($registration->checkIn($staffId)) {
            // Log attendee check-in
            ActivityLogHelper::log(
                'event_attendee_checked_in',
                'event_registration',
                $registration->id,
                [
                    'event_id' => $registration->content_event_id,
                    'user_id' => $registration->user_id,
                    'staff_id' => $staffId,
                    'check_in_time' => time(),
                ]
            );

            return $registration;
        }

        return null;
    }

    /**
     * Send confirmation email
     *
     * Uses the event-confirmation template with branded layout and tracking.
     *
     * @param ContentEventRegistration $registration
     * @return bool
     */
    public static function sendConfirmationEmail($registration)
    {
        $event = $registration->event;
        $content = $event->content;
        $ticket = $registration->ticket;

        $confirmUrl = $registration->getConfirmationUrl(true);
        $attendeeName = $registration->getAttendeeName();
        $attendeeEmail = $registration->getAttendeeEmail();

        $subject = T::t('Confirm your registration for {event}', ['event' => $content->title]);

        // Use EmailHelper for consistent tracking and branding
        return EmailHelper::send(
            'event-confirmation',
            $attendeeEmail,
            $subject,
            [
                'registration' => $registration,
                'event' => $event,
                'content' => $content,
                'ticket' => $ticket,
                'confirmUrl' => $confirmUrl,
                'attendeeName' => $attendeeName,
                'attendeeEmail' => $attendeeEmail,
            ],
            [
                'user_id' => $registration->user_id,
                'metadata' => [
                    'event_id' => $event->id,
                    'registration_id' => $registration->id,
                ],
            ]
        );
    }

    /**
     * Get event URL
     *
     * @param ContentEvent $event
     * @param bool $absolute
     * @return string
     */
    public static function getEventUrl($event, $absolute = false)
    {
        $content = $event->content;
        $params = ['/event/view', 'slug' => $content->slug];

        return $absolute
            ? Yii::$app->urlManager->createAbsoluteUrl($params)
            : Yii::$app->urlManager->createUrl($params);
    }

    /**
     * Get registration URL
     *
     * @param ContentEvent $event
     * @return string
     */
    public static function getRegistrationUrl($event)
    {
        $content = $event->content;
        return Yii::$app->urlManager->createUrl(['/event/register', 'slug' => $content->slug]);
    }

    /**
     * Get user's registrations
     *
     * @param int|null $userId
     * @param string|null $status Filter by status
     * @return ContentEventRegistration[]
     */
    public static function getUserRegistrations($userId = null, $status = null)
    {
        if ($userId === null) {
            if (Yii::$app->user->isGuest) {
                return [];
            }
            $userId = Yii::$app->user->id;
        }

        $query = ContentEventRegistration::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC]);

        if ($status !== null) {
            $query->andWhere(['status' => $status]);
        }

        return $query->all();
    }

    /**
     * Check if user is registered for event
     *
     * @param ContentEvent $event
     * @param int|null $userId
     * @return ContentEventRegistration|null
     */
    public static function getUserRegistration($event, $userId = null)
    {
        if ($userId === null) {
            if (Yii::$app->user->isGuest) {
                return null;
            }
            $userId = Yii::$app->user->id;
        }

        return ContentEventRegistration::find()
            ->where(['event_id' => $event->id, 'user_id' => $userId])
            ->andWhere(['not in', 'status', [ContentEventRegistration::STATUS_CANCELLED]])
            ->one();
    }

    /**
     * Get event statistics
     *
     * @return array
     */
    public static function getStats()
    {
        // Base query that excludes events with deleted content
        $baseQuery = function() {
            return ContentEvent::find()
                ->joinWith('content')
                ->andWhere(['{{%content}}.deleted_at' => null]);
        };

        return [
            'total' => $baseQuery()->count(),
            'upcoming' => $baseQuery()
                ->andWhere(['>', '{{%content_event}}.start_datetime', date('Y-m-d H:i:s')])
                ->andWhere(['{{%content_event}}.event_status' => ContentEvent::EVENT_STATUS_SCHEDULED])
                ->count(),
            'past' => $baseQuery()
                ->andWhere(['<', '{{%content_event}}.start_datetime', date('Y-m-d H:i:s')])
                ->count(),
            'registrations' => ContentEventRegistration::find()->count(),
            'confirmed' => ContentEventRegistration::confirmed()->count(),
            'pending' => ContentEventRegistration::pending()->count(),
        ];
    }

    /**
     * Get event statistics for admin dashboard
     *
     * @param ContentEvent $event
     * @return array
     */
    public static function getEventStats($event)
    {
        $registrations = $event->getRegistrations();

        return [
            'total' => $registrations->count(),
            'confirmed' => $registrations->andWhere(['status' => [
                ContentEventRegistration::STATUS_CONFIRMED,
                ContentEventRegistration::STATUS_ATTENDED
            ]])->count(),
            'pending' => (clone $registrations)->andWhere(['status' => ContentEventRegistration::STATUS_PENDING])->count(),
            'waitlist' => (clone $registrations)->andWhere(['status' => ContentEventRegistration::STATUS_WAITLIST])->count(),
            'cancelled' => (clone $registrations)->andWhere(['status' => ContentEventRegistration::STATUS_CANCELLED])->count(),
            'attended' => (clone $registrations)->andWhere(['status' => ContentEventRegistration::STATUS_ATTENDED])->count(),
            'capacity' => $event->capacity,
            'remaining' => $event->getRemainingCapacity(),
        ];
    }

    /**
     * Check if user can create events
     *
     * @return bool
     */
    public static function canCreate()
    {
        return Yii::$app->user->can('createEvent');
    }

    /**
     * Check if user can manage event
     *
     * @param ContentEvent|null $event
     * @return bool
     */
    public static function canManage($event = null)
    {
        if (Yii::$app->user->can('manageEvents')) {
            return true;
        }

        if (Yii::$app->user->can('updateEvent')) {
            return true;
        }

        if ($event && Yii::$app->user->can('updateOwnEvent')) {
            return $event->content->author_id === Yii::$app->user->id;
        }

        return false;
    }

    /**
     * Check if user can manage registrations
     *
     * @return bool
     */
    public static function canManageRegistrations()
    {
        return Yii::$app->user->can('manageEventRegistrations');
    }

    /**
     * Check if user can check in attendees
     *
     * @return bool
     */
    public static function canCheckIn()
    {
        return Yii::$app->user->can('checkInAttendees');
    }

    /**
     * Check if guest registration is allowed
     *
     * @return bool
     */
    public static function isGuestRegistrationAllowed()
    {
        return self::getConfig('registration.guestAllowed', true);
    }

    /**
     * Generate ICS calendar file content
     *
     * @param ContentEvent $event
     * @return string
     */
    public static function generateICS($event)
    {
        $content = $event->content;
        $start = new \DateTime($event->start_datetime);
        $end = $event->end_datetime ? new \DateTime($event->end_datetime) : (clone $start)->modify('+1 hour');

        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//Yii2 Events//EN\r\n";
        $ics .= "BEGIN:VEVENT\r\n";
        $ics .= "UID:" . uniqid() . "@" . Yii::$app->request->hostName . "\r\n";
        $ics .= "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
        $ics .= "DTSTART:" . $start->format('Ymd\THis') . "\r\n";
        $ics .= "DTEND:" . $end->format('Ymd\THis') . "\r\n";
        $ics .= "SUMMARY:" . self::escapeICS($content->title) . "\r\n";
        $ics .= "DESCRIPTION:" . self::escapeICS(strip_tags($content->excerpt ?: '')) . "\r\n";
        $ics .= "LOCATION:" . self::escapeICS($event->getFormattedLocation()) . "\r\n";
        $ics .= "URL:" . self::getEventUrl($event, true) . "\r\n";
        $ics .= "END:VEVENT\r\n";
        $ics .= "END:VCALENDAR\r\n";

        return $ics;
    }

    /**
     * Escape text for ICS format
     *
     * @param string $text
     * @return string
     */
    protected static function escapeICS($text)
    {
        return preg_replace('/[\r\n]+/', '\\n', addcslashes($text, ',;\\'));
    }
}
