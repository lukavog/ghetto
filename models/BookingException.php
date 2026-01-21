<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use app\helpers\T;

/**
 * BookingException model
 *
 * Represents exceptions to regular availability: holidays, special hours, blocked dates.
 *
 * @property int $id
 * @property int|null $service_id
 * @property int|null $organization_id
 * @property string $date
 * @property string $type
 * @property string|null $reason
 * @property string|null $start_time
 * @property string|null $end_time
 * @property int|null $max_participants
 * @property int $all_day
 * @property int $is_recurring
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property BookingService $service
 * @property Organization $organization
 * @property User $createdBy
 */
class BookingException extends ActiveRecord
{
    /**
     * Type constants
     */
    const TYPE_CLOSED = 'closed';
    const TYPE_MODIFIED = 'modified';
    const TYPE_SPECIAL = 'special';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%booking_exception}}';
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
            [['date', 'type'], 'required'],
            [['service_id', 'organization_id', 'max_participants', 'all_day', 'is_recurring'], 'integer'],
            [['created_by', 'created_at', 'updated_at'], 'integer'],
            [['date'], 'safe'],
            [['start_time', 'end_time'], 'string'],
            [['reason'], 'string', 'max' => 255],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['all_day'], 'default', 'value' => 1],
            [['is_recurring'], 'default', 'value' => 0],
            ['type', 'default', 'value' => self::TYPE_CLOSED],
            ['start_time', 'required', 'when' => function($model) {
                return $model->type === self::TYPE_MODIFIED && !$model->all_day;
            }],
            ['end_time', 'required', 'when' => function($model) {
                return $model->type === self::TYPE_MODIFIED && !$model->all_day;
            }],
            [['service_id'], 'exist', 'skipOnError' => true, 'targetClass' => BookingService::class, 'targetAttribute' => ['service_id' => 'id']],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'service_id' => T::t('Service'),
            'organization_id' => T::t('Organization'),
            'date' => T::t('Date'),
            'type' => T::t('Type'),
            'reason' => T::t('Reason'),
            'start_time' => T::t('Start Time'),
            'end_time' => T::t('End Time'),
            'max_participants' => T::t('Max Participants'),
            'all_day' => T::t('All Day'),
            'is_recurring' => T::t('Recurring Yearly'),
            'created_by' => T::t('Created By'),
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

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getOrganization()
    {
        return $this->hasOne(Organization::class, ['id' => 'organization_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find by date
     *
     * @param string $date
     * @return \yii\db\ActiveQuery
     */
    public static function findByDate($date)
    {
        return self::find()
            ->where(['date' => $date])
            ->orWhere([
                'and',
                ['is_recurring' => 1],
                ['MONTH(date)' => date('n', strtotime($date))],
                ['DAY(date)' => date('j', strtotime($date))],
            ])
            ->orderBy(['date' => SORT_ASC]);
    }

    /**
     * Find for service
     *
     * @param int $serviceId
     * @param string|null $fromDate
     * @param string|null $toDate
     * @return \yii\db\ActiveQuery
     */
    public static function findForService($serviceId, $fromDate = null, $toDate = null)
    {
        $service = BookingService::findOne($serviceId);
        if (!$service) {
            return self::find()->where('1=0');
        }

        $query = self::find()
            ->where([
                'or',
                ['service_id' => $serviceId],
                ['and', ['service_id' => null], ['organization_id' => $service->organization_id]],
            ])
            ->orderBy(['date' => SORT_ASC]);

        if ($fromDate) {
            $query->andWhere(['>=', 'date', $fromDate]);
        }

        if ($toDate) {
            $query->andWhere(['<=', 'date', $toDate]);
        }

        return $query;
    }

    /**
     * Find upcoming exceptions
     *
     * @param int|null $serviceId
     * @param int|null $organizationId
     * @param int $limit
     * @return \yii\db\ActiveQuery
     */
    public static function findUpcoming($serviceId = null, $organizationId = null, $limit = 10)
    {
        $query = self::find()
            ->where(['>=', 'date', date('Y-m-d')])
            ->orderBy(['date' => SORT_ASC])
            ->limit($limit);

        if ($serviceId) {
            $query->andWhere([
                'or',
                ['service_id' => $serviceId],
                ['service_id' => null],
            ]);
        }

        if ($organizationId) {
            $query->andFilterWhere(['organization_id' => $organizationId]);
        }

        return $query;
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if exception applies to date
     *
     * @param string $date Date in Y-m-d format
     * @return bool
     */
    public function appliesToDate($date)
    {
        if ($this->date === $date) {
            return true;
        }

        if ($this->is_recurring) {
            $exceptionMonth = date('n', strtotime($this->date));
            $exceptionDay = date('j', strtotime($this->date));
            $checkMonth = date('n', strtotime($date));
            $checkDay = date('j', strtotime($date));

            return $exceptionMonth === $checkMonth && $exceptionDay === $checkDay;
        }

        return false;
    }

    /**
     * Check if exception is closure
     *
     * @return bool
     */
    public function isClosure()
    {
        return $this->type === self::TYPE_CLOSED;
    }

    /**
     * Check if exception modifies hours
     *
     * @return bool
     */
    public function isModified()
    {
        return $this->type === self::TYPE_MODIFIED;
    }

    /**
     * Check if exception is special hours
     *
     * @return bool
     */
    public function isSpecial()
    {
        return $this->type === self::TYPE_SPECIAL;
    }

    /**
     * Get formatted date
     *
     * @return string
     */
    public function getFormattedDate()
    {
        return Yii::$app->formatter->asDate($this->date, 'long');
    }

    /**
     * Get formatted time range
     *
     * @return string|null
     */
    public function getFormattedTimeRange()
    {
        if (!$this->start_time || !$this->end_time) {
            return null;
        }

        $start = date('g:i A', strtotime($this->start_time));
        $end = date('g:i A', strtotime($this->end_time));

        return "$start - $end";
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $types = self::getTypeOptions();
        return $types[$this->type] ?? $this->type;
    }

    /**
     * Get type badge class
     *
     * @return string
     */
    public function getTypeBadgeClass()
    {
        $classes = [
            self::TYPE_CLOSED => 'bg-danger',
            self::TYPE_MODIFIED => 'bg-warning',
            self::TYPE_SPECIAL => 'bg-info',
        ];

        return $classes[$this->type] ?? 'bg-secondary';
    }

    /**
     * Get description
     *
     * @return string
     */
    public function getDescription()
    {
        $parts = [];

        if ($this->reason) {
            $parts[] = $this->reason;
        }

        if ($this->type === self::TYPE_CLOSED) {
            $parts[] = $this->all_day ? T::t('Closed all day') : T::t('Closed');
        } elseif ($this->type === self::TYPE_MODIFIED) {
            $timeRange = $this->getFormattedTimeRange();
            if ($timeRange) {
                $parts[] = strtr(T::t('Modified hours: {time}'), ['{time}' => $timeRange]);
            }
        } elseif ($this->type === self::TYPE_SPECIAL) {
            $timeRange = $this->getFormattedTimeRange();
            if ($timeRange) {
                $parts[] = strtr(T::t('Special hours: {time}'), ['{time}' => $timeRange]);
            }
        }

        if ($this->is_recurring) {
            $parts[] = T::t('(Recurring yearly)');
        }

        return implode(' - ', $parts);
    }

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_CLOSED => T::t('Closed'),
            self::TYPE_MODIFIED => T::t('Modified Hours'),
            self::TYPE_SPECIAL => T::t('Special Hours'),
        ];
    }

    /**
     * Create holiday closure
     *
     * @param string $date
     * @param string $reason
     * @param int|null $organizationId
     * @param bool $recurring
     * @return static
     */
    public static function createHoliday($date, $reason, $organizationId = null, $recurring = true)
    {
        $exception = new self();
        $exception->date = $date;
        $exception->type = self::TYPE_CLOSED;
        $exception->reason = $reason;
        $exception->all_day = 1;
        $exception->is_recurring = $recurring ? 1 : 0;
        $exception->organization_id = $organizationId;
        $exception->created_by = Yii::$app->user->id ?? null;
        $exception->save();

        return $exception;
    }

    /**
     * Create common holidays for organization
     *
     * @param int $organizationId
     * @param int $year
     * @param string $country Country code for holiday set
     * @return array Created exceptions
     */
    public static function createCommonHolidays($organizationId, $year, $country = 'US')
    {
        $holidays = [];

        if ($country === 'US') {
            $holidays = [
                ["$year-01-01", T::t('New Year\'s Day')],
                ["$year-07-04", T::t('Independence Day')],
                ["$year-12-25", T::t('Christmas Day')],
            ];
        } elseif ($country === 'SI') {
            $holidays = [
                ["$year-01-01", T::t('New Year\'s Day')],
                ["$year-02-08", T::t('Preseren Day')],
                ["$year-06-25", T::t('Statehood Day')],
                ["$year-12-25", T::t('Christmas Day')],
                ["$year-12-26", T::t('Independence Day')],
            ];
        }

        $created = [];
        foreach ($holidays as $holiday) {
            $exception = self::createHoliday($holiday[0], $holiday[1], $organizationId, true);
            if ($exception->id) {
                $created[] = $exception;
            }
        }

        return $created;
    }
}
