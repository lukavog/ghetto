<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use app\helpers\T;

/**
 * EventSeatCategory model for visual seat categories
 *
 * @property int $id
 * @property int $layout_id
 * @property string $name
 * @property string $color
 * @property int $sort_order
 * @property int $status
 *
 * @property EventSeatLayout $layout
 * @property EventSeat[] $seats
 */
class EventSeatCategory extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Default category colors
     */
    const COLOR_VIP = '#9b59b6';
    const COLOR_REGULAR = '#3498db';
    const COLOR_ECONOMY = '#2ecc71';
    const COLOR_BLOCKED = '#95a5a6';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%event_seat_category}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['layout_id', 'name'], 'required'],
            [['layout_id', 'sort_order', 'status'], 'integer'],
            [['name'], 'string', 'max' => 50],
            [['color'], 'string', 'max' => 7],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/', 'message' => T::t('Color must be a valid hex color (e.g., #3498db)')],
            ['color', 'default', 'value' => self::COLOR_REGULAR],
            ['sort_order', 'default', 'value' => 0],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            [['layout_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSeatLayout::class, 'targetAttribute' => ['layout_id' => 'id']],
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
            'name' => T::t('Category Name'),
            'color' => T::t('Color'),
            'sort_order' => T::t('Sort Order'),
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
     * Gets query for [[Seats]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeats()
    {
        return $this->hasMany(EventSeat::class, ['category_id' => 'id']);
    }

    /**
     * Get seat count in this category
     *
     * @return int
     */
    public function getSeatCount()
    {
        return $this->getSeats()
            ->andWhere(['is_blocked' => false, 'status' => EventSeat::STATUS_ACTIVE])
            ->count();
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
     * Get predefined color options
     *
     * @return array
     */
    public static function getColorOptions()
    {
        return [
            self::COLOR_VIP => T::t('Purple (VIP)'),
            self::COLOR_REGULAR => T::t('Blue (Regular)'),
            self::COLOR_ECONOMY => T::t('Green (Economy)'),
            '#e74c3c' => T::t('Red'),
            '#f39c12' => T::t('Orange'),
            '#1abc9c' => T::t('Teal'),
            '#34495e' => T::t('Dark Gray'),
        ];
    }

    /**
     * Create default categories for a layout
     *
     * @param int $layoutId
     * @return array Array of created categories
     */
    public static function createDefaultCategories($layoutId)
    {
        $defaults = [
            ['name' => 'VIP', 'color' => self::COLOR_VIP, 'sort_order' => 1],
            ['name' => 'Regular', 'color' => self::COLOR_REGULAR, 'sort_order' => 2],
            ['name' => 'Economy', 'color' => self::COLOR_ECONOMY, 'sort_order' => 3],
        ];

        $categories = [];
        foreach ($defaults as $data) {
            $category = new self();
            $category->layout_id = $layoutId;
            $category->name = $data['name'];
            $category->color = $data['color'];
            $category->sort_order = $data['sort_order'];
            if ($category->save()) {
                $categories[] = $category;
            }
        }

        return $categories;
    }
}
