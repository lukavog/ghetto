<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * BookingAvailability model
 *
 * Represents weekly recurring availability schedules for booking services.
 *
 * @property int $id
 * @property int $service_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property int|null $max_participants
 * @property int $is_active
 * @property string|null $valid_from
 * @property string|null $valid_until
 * @property int $created_at
 * @property int $updated_at
 *
 * @property BookingService $service
 */
class BookingAvailability extends ActiveRecord
{
    /**
     * Day of week constants
     */
    const DAY_SUNDAY = 0;
    const DAY_MONDAY = 1;
    const DAY_TUESDAY = 2;
    const DAY_WEDNESDAY = 3;
    const DAY_THURSDAY = 4;
    const DAY_FRIDAY = 5;
    const DAY_SATURDAY = 6;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%booking_availability}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['service_id', 'day_of_week', 'start_time', 'end_time'], 'required'],
            [['service_id', 'day_of_week', 'max_participants', 'is_active'], 'integer'],
            [['created_at', 'updated_at'], 'integer'],
            [['start_time', 'end_time'], 'string'],
            [['valid_from', 'valid_until'], 'safe'],
            [['day_of_week'], 'in', 'range' => [0, 1, 2, 3, 4, 5, 6]],
            [['is_active'], 'default', 'value' => 1],
            ['end_time', 'validateTimeRange'],
            [['service_id'], 'exist', 'skipOnError' => true, 'targetClass' => BookingService::class, 'targetAttribute' => ['service_id' => 'id']],
        ];
    }

    /**
     * Validate that end time is after start time
     *
     * @param string $attribute
     * @param array $params
     */
    public function validateTimeRange($attribute, $params)
    {
        if (!$this->hasErrors()) {
            $start = strtotime($this->start_time);
            $end = strtotime($this->end_time);

            if ($end <= $start) {
                $this->addError($attribute, T::t('End time must be after start time.'));
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'service_id' => T::t('Service'),
            'day_of_week' => T::t('Day'),
            'start_time' => T::t('Start Time'),
            'end_time' => T::t('End Time'),
            'max_participants' => T::t('Max Participants'),
            'is_active' => T::t('Active'),
            'valid_from' => T::t('Valid From'),
            'valid_until' => T::t('Valid Until'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getService()
    {
        return $this->hasOne(BookingService::class, ['id' => 'service_id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active availabilities
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['is_active' => 1]);
    }

    /**
     * Find by service
     *
     * @param int $serviceId
     * @return \yii\db\ActiveQuery
     */
    public static function findByService($serviceId)
    {
        return self::findActive()
            ->andWhere(['service_id' => $serviceId])
            ->orderBy(['day_of_week' => SORT_ASC, 'start_time' => SORT_ASC]);
    }

    /**
     * Find for day
     *
     * @param int $serviceId
     * @param int $dayOfWeek
     * @param string|null $date Date to check validity
     * @return \yii\db\ActiveQuery
     */
    public static function findForDay($serviceId, $dayOfWeek, $date = null)
    {
        $query = self::findActive()
            ->andWhere(['service_id' => $serviceId])
            ->andWhere(['day_of_week' => $dayOfWeek])
            ->orderBy(['start_time' => SORT_ASC]);

        if ($date) {
            $query->andWhere([
                'or',
                ['valid_from' => null],
                ['<=', 'valid_from', $date],
            ])
            ->andWhere([
                'or',
                ['valid_until' => null],
                ['>=', 'valid_until', $date],
            ]);
        }

        return $query;
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if availability is valid for date
     *
     * @param string $date Date in Y-m-d format
     * @return bool
     */
    public function isValidForDate($date)
    {
        if ($this->valid_from && $date < $this->valid_from) {
            return false;
        }

        if ($this->valid_until && $date > $this->valid_until) {
            return false;
        }

        return true;
    }

    /**
     * Get duration in minutes
     *
     * @return int
     */
    public function getDurationMinutes()
    {
        $start = strtotime($this->start_time);
        $end = strtotime($this->end_time);

        return ($end - $start) / 60;
    }

    /**
     * Get formatted time range
     *
     * @return string
     */
    public function getFormattedTimeRange()
    {
        $start = date('g:i A', strtotime($this->start_time));
        $end = date('g:i A', strtotime($this->end_time));

        return "$start - $end";
    }

    /**
     * Get day name
     *
     * @return string
     */
    public function getDayName()
    {
        $days = self::getDayOptions();
        return $days[$this->day_of_week] ?? '';
    }

    /**
     * Get short day name
     *
     * @return string
     */
    public function getShortDayName()
    {
        $days = self::getShortDayOptions();
        return $days[$this->day_of_week] ?? '';
    }

    /**
     * Get day options
     *
     * @return array
     */
    public static function getDayOptions()
    {
        return [
            self::DAY_SUNDAY => T::t('Sunday'),
            self::DAY_MONDAY => T::t('Monday'),
            self::DAY_TUESDAY => T::t('Tuesday'),
            self::DAY_WEDNESDAY => T::t('Wednesday'),
            self::DAY_THURSDAY => T::t('Thursday'),
            self::DAY_FRIDAY => T::t('Friday'),
            self::DAY_SATURDAY => T::t('Saturday'),
        ];
    }

    /**
     * Get short day options
     *
     * @return array
     */
    public static function getShortDayOptions()
    {
        return [
            self::DAY_SUNDAY => T::t('Sun'),
            self::DAY_MONDAY => T::t('Mon'),
            self::DAY_TUESDAY => T::t('Tue'),
            self::DAY_WEDNESDAY => T::t('Wed'),
            self::DAY_THURSDAY => T::t('Thu'),
            self::DAY_FRIDAY => T::t('Fri'),
            self::DAY_SATURDAY => T::t('Sat'),
        ];
    }

    /**
     * Create default weekly schedule for service
     *
     * @param int $serviceId
     * @param string $startTime Default start time
     * @param string $endTime Default end time
     * @param array $activeDays Days to create (defaults to Mon-Fri)
     * @return bool
     */
    public static function createDefaultSchedule($serviceId, $startTime = '09:00', $endTime = '17:00', $activeDays = null)
    {
        if ($activeDays === null) {
            $activeDays = [
                self::DAY_MONDAY,
                self::DAY_TUESDAY,
                self::DAY_WEDNESDAY,
                self::DAY_THURSDAY,
                self::DAY_FRIDAY,
            ];
        }

        $success = true;
        foreach ($activeDays as $day) {
            $availability = new self();
            $availability->service_id = $serviceId;
            $availability->day_of_week = $day;
            $availability->start_time = $startTime;
            $availability->end_time = $endTime;
            $availability->is_active = 1;

            if (!$availability->save()) {
                $success = false;
            }
        }

        return $success;
    }

    /**
     * Get schedule summary for service
     *
     * @param int $serviceId
     * @return array
     */
    public static function getScheduleSummary($serviceId)
    {
        $availabilities = self::findByService($serviceId)->all();
        $summary = [];

        foreach ($availabilities as $avail) {
            $day = $avail->day_of_week;
            if (!isset($summary[$day])) {
                $summary[$day] = [
                    'day' => $avail->getDayName(),
                    'slots' => [],
                ];
            }
            $summary[$day]['slots'][] = $avail->getFormattedTimeRange();
        }

        return $summary;
    }
}
