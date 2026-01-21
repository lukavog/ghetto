<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * EventSeatLayout model for seat layout templates
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string $layout_type
 * @property string|null $layout_data
 * @property string|null $default_categories
 * @property int $total_seats
 * @property int|null $rows
 * @property int|null $columns
 * @property int $is_template
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 *
 * @property EventSeatCategory[] $categories
 * @property EventSeat[] $seats
 * @property User $createdBy
 */
class EventSeatLayout extends ActiveRecord
{
    /**
     * Layout type constants
     */
    const TYPE_GRID = 'grid';
    const TYPE_TABLES = 'tables';

    /**
     * Row label type constants
     */
    const ROW_LABEL_LETTERS = 'letters';
    const ROW_LABEL_NUMBERS = 'numbers';
    const ROW_LABEL_ROMAN = 'roman';
    const ROW_LABEL_CUSTOM = 'custom';

    /**
     * Seat label format constants
     */
    const SEAT_FORMAT_CONCAT = 'concat';
    const SEAT_FORMAT_DASH = 'dash';
    const SEAT_FORMAT_TEMPLATE = 'template';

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
        return '{{%event_seat_layout}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'layout_type'], 'required'],
            [['description', 'layout_data', 'default_categories'], 'string'],
            [['total_seats', 'rows', 'columns', 'created_by', 'status', 'created_at', 'updated_at'], 'integer'],
            [['is_template'], 'boolean'],
            [['name'], 'string', 'max' => 100],
            [['layout_type'], 'in', 'range' => [self::TYPE_GRID, self::TYPE_TABLES]],
            [['layout_data', 'default_categories'], 'validateJson'],
            ['layout_type', 'default', 'value' => self::TYPE_GRID],
            ['is_template', 'default', 'value' => 1],
            ['total_seats', 'default', 'value' => 0],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
        ];
    }

    /**
     * Validate JSON fields
     *
     * @param string $attribute
     */
    public function validateJson($attribute)
    {
        if (!empty($this->$attribute)) {
            try {
                Json::decode($this->$attribute);
            } catch (\Exception $e) {
                $this->addError($attribute, T::t('Invalid JSON format'));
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
            'name' => T::t('Layout Name'),
            'description' => T::t('Description'),
            'layout_type' => T::t('Layout Type'),
            'layout_data' => T::t('Layout Data'),
            'default_categories' => T::t('Default Categories'),
            'total_seats' => T::t('Total Seats'),
            'rows' => T::t('Rows'),
            'columns' => T::t('Seats per Row'),
            'is_template' => T::t('Reusable Template'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
        ];
    }

    /**
     * Gets query for [[Categories]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategories()
    {
        return $this->hasMany(EventSeatCategory::class, ['layout_id' => 'id'])
            ->andWhere(['!=', EventSeatCategory::tableName() . '.status', EventSeatCategory::STATUS_DELETED])
            ->orderBy(['sort_order' => SORT_ASC]);
    }

    /**
     * Gets query for [[Seats]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeats()
    {
        return $this->hasMany(EventSeat::class, ['layout_id' => 'id']);
    }

    /**
     * Gets query for available (not blocked) [[Seats]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAvailableSeats()
    {
        return $this->hasMany(EventSeat::class, ['layout_id' => 'id'])
            ->andWhere(['is_blocked' => false, 'status' => EventSeat::STATUS_ACTIVE]);
    }

    /**
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Get layout data as array
     *
     * @return array
     */
    public function getLayoutDataArray()
    {
        if (empty($this->layout_data)) {
            return [];
        }
        try {
            return Json::decode($this->layout_data);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set layout data from array
     *
     * @param array $data
     */
    public function setLayoutDataArray(array $data)
    {
        $this->layout_data = Json::encode($data);
    }

    /**
     * Get default categories as array
     *
     * @return array
     */
    public function getDefaultCategoriesArray()
    {
        if (empty($this->default_categories)) {
            return [];
        }
        try {
            return Json::decode($this->default_categories);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set default categories from array
     *
     * @param array $categories
     */
    public function setDefaultCategoriesArray(array $categories)
    {
        $this->default_categories = Json::encode($categories);
    }

    /**
     * Generate seats based on template configuration
     *
     * @return array Array of seat data
     */
    public function generateSeats()
    {
        $data = $this->getLayoutDataArray();

        if ($this->layout_type === self::TYPE_TABLES) {
            return $this->generateTableSeats($data);
        }

        // Default to grid layout (handles TYPE_GRID and any legacy types)
        return $this->generateGridSeats($data);
    }

    /**
     * Generate grid-style seats with configurable labeling
     *
     * @param array $data Layout configuration
     * @return array
     */
    protected function generateGridSeats($data)
    {
        $rows = $data['rows'] ?? $this->rows ?? 10;
        $seatsPerRow = $data['seatsPerRow'] ?? $data['columns'] ?? $this->columns ?? 20;
        $seatNumberStart = $data['seatNumberStart'] ?? 1;
        $seats = [];

        for ($r = 0; $r < $rows; $r++) {
            $rowLabel = $this->generateRowLabel($r, $data);

            for ($s = 0; $s < $seatsPerRow; $s++) {
                $seatNumber = $s + $seatNumberStart;
                $label = $this->generateSeatLabel($rowLabel, $seatNumber, $data);

                $seats[] = [
                    'row_name' => $rowLabel,
                    'seat_number' => $seatNumber,
                    'label' => $label,
                    'x_position' => $s,
                    'y_position' => $r,
                    'is_blocked' => false,
                ];
            }
        }

        return $seats;
    }

    /**
     * Generate row label based on configuration
     *
     * @param int $rowIndex Zero-based row index
     * @param array $data Layout configuration
     * @return string
     */
    public function generateRowLabel($rowIndex, $data = [])
    {
        if (empty($data)) {
            $data = $this->getLayoutDataArray();
        }

        $type = $data['rowLabelType'] ?? self::ROW_LABEL_LETTERS;
        $prefix = $data['rowLabelPrefix'] ?? '';
        $start = $data['rowLabelStart'] ?? 1;

        switch ($type) {
            case self::ROW_LABEL_LETTERS:
                return $this->numberToLetters($rowIndex);

            case self::ROW_LABEL_NUMBERS:
                return $prefix . ($rowIndex + $start);

            case self::ROW_LABEL_ROMAN:
                return $prefix . $this->numberToRoman($rowIndex + $start);

            case self::ROW_LABEL_CUSTOM:
                return $prefix . ($rowIndex + $start);

            default:
                return $this->numberToLetters($rowIndex);
        }
    }

    /**
     * Generate seat label based on configuration
     *
     * @param string $rowLabel The row label
     * @param int $seatNumber The seat number within the row
     * @param array $data Layout configuration
     * @return string
     */
    public function generateSeatLabel($rowLabel, $seatNumber, $data = [])
    {
        if (empty($data)) {
            $data = $this->getLayoutDataArray();
        }

        $format = $data['seatLabelFormat'] ?? self::SEAT_FORMAT_CONCAT;
        $template = $data['seatLabelTemplate'] ?? '{row}{seat}';

        switch ($format) {
            case self::SEAT_FORMAT_CONCAT:
                return $rowLabel . $seatNumber;

            case self::SEAT_FORMAT_DASH:
                return $rowLabel . '-' . $seatNumber;

            case self::SEAT_FORMAT_TEMPLATE:
                return str_replace(
                    ['{row}', '{seat}'],
                    [$rowLabel, $seatNumber],
                    $template
                );

            default:
                return $rowLabel . $seatNumber;
        }
    }

    /**
     * Convert number to letters (0=A, 1=B, ..., 25=Z, 26=AA, etc.)
     *
     * @param int $num Zero-based index
     * @return string
     */
    protected function numberToLetters($num)
    {
        $letters = '';
        $num++;
        while ($num > 0) {
            $num--;
            $letters = chr(65 + ($num % 26)) . $letters;
            $num = intval($num / 26);
        }
        return $letters;
    }

    /**
     * Convert number to Roman numerals
     *
     * @param int $num Positive integer
     * @return string
     */
    protected function numberToRoman($num)
    {
        $map = [
            'M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400,
            'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40,
            'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1
        ];
        $roman = '';
        foreach ($map as $r => $v) {
            while ($num >= $v) {
                $roman .= $r;
                $num -= $v;
            }
        }
        return $roman;
    }

    /**
     * Generate table-style seats (numbered tables with seats per table)
     *
     * @param array $data Layout configuration
     * @return array
     */
    protected function generateTableSeats($data)
    {
        $tables = $data['tables'] ?? 10;
        $seatsPerTable = $data['seatsPerTable'] ?? 8;
        $seats = [];

        // Arrange tables in a grid (5 tables per row)
        $tablesPerRow = 5;

        for ($t = 1; $t <= $tables; $t++) {
            for ($s = 1; $s <= $seatsPerTable; $s++) {
                $tableRow = floor(($t - 1) / $tablesPerRow);
                $tableCol = ($t - 1) % $tablesPerRow;

                // Arrange seats around table in a circle pattern
                $seatAngle = ($s - 1) * (360 / $seatsPerTable);
                $xOffset = round(cos(deg2rad($seatAngle)));
                $yOffset = round(sin(deg2rad($seatAngle)));

                $seats[] = [
                    'row_name' => 'T' . $t,
                    'seat_number' => $s,
                    'label' => 'T' . $t . '-S' . $s,
                    'x_position' => $tableCol * 3 + $xOffset + 1,
                    'y_position' => $tableRow * 3 + $yOffset + 1,
                    'is_blocked' => false,
                ];
            }
        }

        return $seats;
    }

    /**
     * Get layout type options for dropdown
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_GRID => T::t('Grid Layout'),
            self::TYPE_TABLES => T::t('Round Tables'),
        ];
    }

    /**
     * Get row label type options for dropdown
     *
     * @return array
     */
    public static function getRowLabelTypeOptions()
    {
        return [
            self::ROW_LABEL_LETTERS => T::t('Letters (A, B, C...)'),
            self::ROW_LABEL_NUMBERS => T::t('Numbers (1, 2, 3...)'),
            self::ROW_LABEL_ROMAN => T::t('Roman Numerals (I, II, III...)'),
            self::ROW_LABEL_CUSTOM => T::t('Custom Prefix'),
        ];
    }

    /**
     * Get seat label format options for dropdown
     *
     * @return array
     */
    public static function getSeatLabelFormatOptions()
    {
        return [
            self::SEAT_FORMAT_CONCAT => T::t('Concatenated (A1, A2)'),
            self::SEAT_FORMAT_DASH => T::t('Dash-separated (A-1, A-2)'),
            self::SEAT_FORMAT_TEMPLATE => T::t('Custom Template'),
        ];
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

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $types = self::getTypeOptions();
        return $types[$this->layout_type] ?? T::t('Unknown');
    }

    /**
     * Scope for active layouts
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Scope for template layouts
     *
     * @return \yii\db\ActiveQuery
     */
    public static function templates()
    {
        return static::find()
            ->where(['is_template' => 1, 'status' => self::STATUS_ACTIVE])
            ->orderBy(['name' => SORT_ASC]);
    }
}
