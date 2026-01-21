<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * ContentType model for content templates (blog, page, news, article, etc.)
 *
 * @property int $id
 * @property string $name
 * @property string $label
 * @property string $slug
 * @property string|null $icon
 * @property string|null $description
 * @property string|null $default_blocks
 * @property string|null $allowed_blocks
 * @property string|null $settings
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Content[] $contents
 * @property ContentCategory[] $categories
 */
class ContentType extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_ACTIVE = 10;
    const STATUS_INACTIVE = 9;
    const STATUS_DELETED = 0;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content_type}}';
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
            [['name', 'label', 'slug'], 'required'],
            [['description', 'default_blocks', 'allowed_blocks', 'settings'], 'string'],
            [['sort_order', 'status', 'created_at', 'updated_at'], 'integer'],
            [['name', 'label', 'slug'], 'string', 'max' => 100],
            [['icon'], 'string', 'max' => 50],
            [['name'], 'unique'],
            [['slug'], 'unique'],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['sort_order', 'default', 'value' => 0],
            ['icon', 'default', 'value' => 'fas fa-file-alt'],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]],
            [['default_blocks', 'allowed_blocks', 'settings'], 'validateJson'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterFind()
    {
        parent::afterFind();

        // Ensure JSON fields are strings (fix for array conversion issues)
        $jsonFields = ['default_blocks', 'allowed_blocks', 'settings'];
        foreach ($jsonFields as $field) {
            if (is_array($this->$field)) {
                $this->$field = Json::encode($this->$field, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function beforeValidate()
    {
        // Ensure JSON fields are strings (in case they were decoded somewhere)
        $jsonFields = ['default_blocks', 'allowed_blocks', 'settings'];
        foreach ($jsonFields as $field) {
            if (is_array($this->$field)) {
                $this->$field = Json::encode($this->$field);
            }
        }

        return parent::beforeValidate();
    }

    /**
     * Validate JSON fields
     *
     * @param string $attribute
     */
    public function validateJson($attribute)
    {
        if (!empty($this->$attribute)) {
            // Handle case where value might be array
            $value = $this->$attribute;
            if (is_array($value)) {
                $value = Json::encode($value);
                $this->$attribute = $value;
            }

            try {
                Json::decode($value);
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
            'name' => T::t('Name'),
            'label' => T::t('Label'),
            'slug' => T::t('Slug'),
            'icon' => T::t('Icon'),
            'description' => T::t('Description'),
            'default_blocks' => T::t('Default Blocks'),
            'allowed_blocks' => T::t('Allowed Blocks'),
            'settings' => T::t('Settings'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * Gets query for [[Contents]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContents()
    {
        return $this->hasMany(Content::class, ['content_type_id' => 'id']);
    }

    /**
     * Gets query for [[Categories]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategories()
    {
        return $this->hasMany(ContentCategory::class, ['content_type_id' => 'id']);
    }

    /**
     * Get default blocks as array
     *
     * @return array
     */
    public function getDefaultBlocksArray()
    {
        if (empty($this->default_blocks)) {
            return [];
        }

        try {
            return Json::decode($this->default_blocks);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set default blocks from array
     *
     * @param array $blocks
     */
    public function setDefaultBlocksArray(array $blocks)
    {
        $this->default_blocks = Json::encode($blocks);
    }

    /**
     * Get allowed blocks as array
     *
     * @return array
     */
    public function getAllowedBlocksArray()
    {
        if (empty($this->allowed_blocks)) {
            return [];
        }

        try {
            return Json::decode($this->allowed_blocks);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set allowed blocks from array
     *
     * @param array $blocks
     */
    public function setAllowedBlocksArray(array $blocks)
    {
        $this->allowed_blocks = Json::encode($blocks);
    }

    /**
     * Get settings as array
     *
     * @return array
     */
    public function getSettingsArray()
    {
        if (empty($this->settings)) {
            return [];
        }

        try {
            return Json::decode($this->settings);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Set settings from array
     *
     * @param array $settings
     */
    public function setSettingsArray(array $settings)
    {
        $this->settings = Json::encode($settings);
    }

    /**
     * Get a specific setting
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting($key, $default = null)
    {
        $settings = $this->getSettingsArray();
        return $settings[$key] ?? $default;
    }

    /**
     * Check if a block type is allowed
     *
     * @param string $blockType
     * @return bool
     */
    public function isBlockAllowed($blockType)
    {
        $allowed = $this->getAllowedBlocksArray();

        if (empty($allowed)) {
            return true; // All allowed if not specified
        }

        return isset($allowed[$blockType]) && $allowed[$blockType]['enabled'] === true;
    }

    /**
     * Get max count for a block type
     *
     * @param string $blockType
     * @return int -1 for unlimited
     */
    public function getBlockMaxCount($blockType)
    {
        $allowed = $this->getAllowedBlocksArray();

        if (!isset($allowed[$blockType])) {
            return -1;
        }

        return $allowed[$blockType]['max'] ?? -1;
    }

    /**
     * Check if comments are enabled for this type
     *
     * @return bool
     */
    public function commentsEnabled()
    {
        return $this->getSetting('comments', false);
    }

    /**
     * Check if featured is enabled for this type
     *
     * @return bool
     */
    public function featuredEnabled()
    {
        return $this->getSetting('featured', false);
    }

    /**
     * Get content count
     *
     * @param string|null $status Filter by status
     * @return int
     */
    public function getContentCount($status = null)
    {
        $query = Content::find()->where(['content_type_id' => $this->id, 'deleted_at' => null]);

        if ($status !== null) {
            $query->andWhere(['status' => $status]);
        }

        return $query->count();
    }

    /**
     * Scope: Active content types
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Scope: Ordered by sort_order
     *
     * @return \yii\db\ActiveQuery
     */
    public static function ordered()
    {
        return static::active()->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * Find by slug
     *
     * @param string $slug
     * @return static|null
     */
    public static function findBySlug($slug)
    {
        return static::findOne(['slug' => $slug, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find by name
     *
     * @param string $name
     * @return static|null
     */
    public static function findByName($name)
    {
        return static::findOne(['name' => $name, 'status' => self::STATUS_ACTIVE]);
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
            self::STATUS_DELETED => T::t('Deleted'),
        ];
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        $options = self::getStatusOptions();
        return $options[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get status badge class
     *
     * @return string
     */
    public function getStatusBadgeClass()
    {
        $classes = [
            self::STATUS_ACTIVE => 'bg-success',
            self::STATUS_INACTIVE => 'bg-warning',
            self::STATUS_DELETED => 'bg-danger',
        ];

        return $classes[$this->status] ?? 'bg-secondary';
    }

    /**
     * Get all types as dropdown options
     *
     * @return array
     */
    public static function getDropdownOptions()
    {
        $types = static::ordered()->all();
        $options = [];

        foreach ($types as $type) {
            $options[$type->id] = $type->label;
        }

        return $options;
    }

    /**
     * Get available block types with labels
     *
     * @return array
     */
    public static function getBlockTypeOptions()
    {
        return [
            'heading' => T::t('Heading'),
            'paragraph' => T::t('Paragraph'),
            'quote' => T::t('Quote'),
            'list' => T::t('List'),
            'callout' => T::t('Callout'),
            'image' => T::t('Image'),
            'gallery' => T::t('Gallery'),
            'slider' => T::t('Slider'),
            'divider' => T::t('Divider'),
            'spacer' => T::t('Spacer'),
        ];
    }
}
