<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use app\helpers\T;

/**
 * EventSeat model for individual seats within a layout
 *
 * @property int $id
 * @property int $layout_id
 * @property int|null $category_id
 * @property string $label
 * @property string|null $row_name
 * @property int|null $seat_number
 * @property int $x_position
 * @property int $y_position
 * @property int $is_blocked
 * @property int $is_accessible
 * @property int $status
 *
 * @property EventSeatLayout $layout
 * @property EventSeatCategory $category
 * @property ContentEventRegistration[] $registrations
 */
class EventSeat extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 5;
    const STATUS_ACTIVE = 10;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%event_seat}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['layout_id', 'label'], 'required'],
            [['layout_id', 'category_id', 'seat_number', 'x_position', 'y_position', 'status'], 'integer'],
            [['is_blocked', 'is_accessible'], 'boolean'],
            [['label'], 'string', 'max' => 20],
            [['row_name'], 'string', 'max' => 10],
            [['layout_id', 'label'], 'unique', 'targetAttribute' => ['layout_id', 'label'], 'message' => T::t('This seat label already exists in this layout.')],
            ['x_position', 'default', 'value' => 0],
            ['y_position', 'default', 'value' => 0],
            ['is_blocked', 'default', 'value' => 0],
            ['is_accessible', 'default', 'value' => 0],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            [['layout_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSeatLayout::class, 'targetAttribute' => ['layout_id' => 'id']],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSeatCategory::class, 'targetAttribute' => ['category_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'layout_id' => T::t('Layout'),
            'category_id' => T::t('Category'),
            'label' => T::t('Seat Label'),
            'row_name' => T::t('Row'),
            'seat_number' => T::t('Seat Number'),
            'x_position' => T::t('X Position'),
            'y_position' => T::t('Y Position'),
            'is_blocked' => T::t('Blocked'),
            'is_accessible' => T::t('Accessible'),
            'status' => T::t('Status'),
        ];
    }

    /**
     * Gets query for [[Layout]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLayout()
    {
        return $this->hasOne(EventSeatLayout::class, ['id' => 'layout_id']);
    }

    /**
     * Gets query for [[Category]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategory()
    {
        return $this->hasOne(EventSeatCategory::class, ['id' => 'category_id']);
    }

    /**
     * Gets query for [[Registrations]] that have this seat assigned.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRegistrations()
    {
        return $this->hasMany(ContentEventRegistration::class, ['seat_id' => 'id']);
    }

    /**
     * Check if seat is available for a specific event
     *
     * @param int|null $eventId Event ID to check availability for
     * @return bool
     */
    public function isAvailable($eventId = null)
    {
        // Blocked or inactive seats are not available
        if ($this->is_blocked || $this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        // If no event specified, seat is available (layout-level check)
        if ($eventId === null) {
            return true;
        }

        // Check if seat is already booked for this event
        return !ContentEventRegistration::find()
            ->where(['seat_id' => $this->id, 'event_id' => $eventId])
            ->andWhere(['not in', 'status', [
                ContentEventRegistration::STATUS_CANCELLED,
                ContentEventRegistration::STATUS_NO_SHOW
            ]])
            ->exists();
    }

    /**
     * Get the registration that has this seat (for a specific event)
     *
     * @param int $eventId
     * @return ContentEventRegistration|null
     */
    public function getRegistrationForEvent($eventId)
    {
        return ContentEventRegistration::find()
            ->where(['seat_id' => $this->id, 'event_id' => $eventId])
            ->andWhere(['not in', 'status', [
                ContentEventRegistration::STATUS_CANCELLED,
                ContentEventRegistration::STATUS_NO_SHOW
            ]])
            ->one();
    }

    /**
     * Get display label (empty if blocked)
     *
     * @return string
     */
    public function getDisplayLabel()
    {
        if ($this->is_blocked) {
            return '';
        }
        return $this->label;
    }

    /**
     * Get seat color (from category or default)
     *
     * @return string Hex color
     */
    public function getColor()
    {
        if ($this->is_blocked) {
            return EventSeatCategory::COLOR_BLOCKED;
        }

        if ($this->category) {
            return $this->category->color;
        }

        return EventSeatCategory::COLOR_REGULAR;
    }

    /**
     * Convert seat to array for JSON/JavaScript
     *
     * @param int|null $eventId Optional event ID to include availability
     * @return array
     */
    public function toSeatArray($eventId = null)
    {
        $data = [
            'id' => $this->id,
            'label' => $this->label,
            'row_name' => $this->row_name,
            'seat_number' => $this->seat_number,
            'x_position' => $this->x_position,
            'y_position' => $this->y_position,
            'is_blocked' => (bool)$this->is_blocked,
            'is_accessible' => (bool)$this->is_accessible,
            'category_id' => $this->category_id,
            'color' => $this->getColor(),
        ];

        if ($eventId !== null) {
            $data['available'] = $this->isAvailable($eventId);
        }

        return $data;
    }

    /**
     * Bulk create seats from array
     *
     * @param int $layoutId
     * @param array $seatsData Array of seat data
     * @return int Number of seats created
     */
    public static function bulkCreate($layoutId, array $seatsData)
    {
        $count = 0;
        foreach ($seatsData as $seatData) {
            $seat = new self();
            $seat->layout_id = $layoutId;
            $seat->label = $seatData['label'];
            $seat->row_name = $seatData['row_name'] ?? null;
            $seat->seat_number = $seatData['seat_number'] ?? null;
            $seat->x_position = $seatData['x_position'] ?? 0;
            $seat->y_position = $seatData['y_position'] ?? 0;
            $seat->is_blocked = $seatData['is_blocked'] ?? false;
            $seat->is_accessible = $seatData['is_accessible'] ?? false;
            $seat->status = self::STATUS_ACTIVE;

            if ($seat->save()) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Get status options for dropdown
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_ACTIVE => T::t('Active'),
            self::STATUS_INACTIVE => T::t('Inactive'),
        ];
    }
}
