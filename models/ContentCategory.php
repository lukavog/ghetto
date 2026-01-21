<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Inflector;
use app\helpers\T;

/**
 * ContentCategory model for content categories with hierarchy
 *
 * @property int $id
 * @property int|null $content_type_id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $image
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $meta_keywords
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $deleted_at
 *
 * @property ContentType $contentType
 * @property ContentCategory $parent
 * @property ContentCategory[] $children
 * @property Content[] $contents
 */
class ContentCategory extends ActiveRecord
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
        return '{{%content_category}}';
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
            [['name'], 'required'],
            [['content_type_id', 'parent_id', 'sort_order', 'status', 'created_at', 'updated_at', 'deleted_at'], 'integer'],
            [['description', 'meta_description'], 'string'],
            [['name', 'slug'], 'string', 'max' => 100],
            [['image', 'meta_title', 'meta_keywords'], 'string', 'max' => 255],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['sort_order', 'default', 'value' => 0],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'content_type_id'], 'filter' => ['deleted_at' => null], 'message' => T::t('This slug is already taken.')],
            [['content_type_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContentType::class, 'targetAttribute' => ['content_type_id' => 'id']],
            [['parent_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['parent_id' => 'id']],
            [['parent_id'], 'validateParent'],
        ];
    }

    /**
     * Validate parent to prevent circular reference
     *
     * @param string $attribute
     */
    public function validateParent($attribute)
    {
        if (!empty($this->parent_id)) {
            // Cannot be own parent
            if ($this->parent_id == $this->id) {
                $this->addError($attribute, T::t('Category cannot be its own parent.'));
                return;
            }

            // Check for circular reference
            $parent = self::findOne($this->parent_id);
            while ($parent) {
                if ($parent->id == $this->id) {
                    $this->addError($attribute, T::t('Circular reference detected.'));
                    return;
                }
                $parent = $parent->parent;
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        // Auto-generate slug from name if not provided
        if (empty($this->slug)) {
            $this->slug = $this->generateUniqueSlug($this->name);
        }

        return true;
    }

    /**
     * Generate unique slug
     *
     * @param string $name
     * @return string
     */
    protected function generateUniqueSlug($name)
    {
        $slug = Inflector::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while ($this->slugExists($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if slug exists
     *
     * @param string $slug
     * @return bool
     */
    protected function slugExists($slug)
    {
        $query = static::find()
            ->where(['slug' => $slug, 'content_type_id' => $this->content_type_id, 'deleted_at' => null]);

        if (!$this->isNewRecord) {
            $query->andWhere(['!=', 'id', $this->id]);
        }

        return $query->exists();
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'content_type_id' => T::t('Content Type'),
            'parent_id' => T::t('Parent Category'),
            'name' => T::t('Name'),
            'slug' => T::t('Slug'),
            'description' => T::t('Description'),
            'image' => T::t('Image'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'meta_keywords' => T::t('Meta Keywords'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'deleted_at' => T::t('Deleted At'),
        ];
    }

    /**
     * Gets query for [[ContentType]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContentType()
    {
        return $this->hasOne(ContentType::class, ['id' => 'content_type_id']);
    }

    /**
     * Gets query for [[Parent]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getParent()
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    /**
     * Gets query for [[Children]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getChildren()
    {
        return $this->hasMany(self::class, ['parent_id' => 'id'])
            ->andWhere(['status' => self::STATUS_ACTIVE, 'deleted_at' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * Gets query for [[Contents]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContents()
    {
        return $this->hasMany(Content::class, ['category_id' => 'id']);
    }

    /**
     * Get content count
     *
     * @param bool $publishedOnly
     * @return int
     */
    public function getContentCount($publishedOnly = true)
    {
        $query = Content::find()->where(['category_id' => $this->id, 'deleted_at' => null]);

        if ($publishedOnly) {
            $query->andWhere(['status' => Content::STATUS_PUBLISHED]);
        }

        return $query->count();
    }

    /**
     * Get full path (with parent names)
     *
     * @param string $separator
     * @return string
     */
    public function getFullPath($separator = ' > ')
    {
        $path = [$this->name];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }

        return implode($separator, $path);
    }

    /**
     * Get depth level
     *
     * @return int
     */
    public function getDepth()
    {
        $depth = 0;
        $parent = $this->parent;

        while ($parent) {
            $depth++;
            $parent = $parent->parent;
        }

        return $depth;
    }

    /**
     * Soft delete
     *
     * @return bool
     */
    public function softDelete()
    {
        $this->deleted_at = time();
        return $this->save(false);
    }

    /**
     * Restore soft-deleted category
     *
     * @return bool
     */
    public function restore()
    {
        $this->deleted_at = null;
        return $this->save(false);
    }

    /**
     * Scope: Active (not deleted)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function active()
    {
        return static::find()
            ->where(['status' => self::STATUS_ACTIVE, 'deleted_at' => null]);
    }

    /**
     * Scope: By content type
     *
     * @param int|null $contentTypeId NULL for shared categories
     * @return \yii\db\ActiveQuery
     */
    public static function byType($contentTypeId = null)
    {
        $query = static::active();

        if ($contentTypeId === null) {
            $query->andWhere(['content_type_id' => null]);
        } else {
            $query->andWhere(['or', ['content_type_id' => $contentTypeId], ['content_type_id' => null]]);
        }

        return $query->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * Scope: Root categories (no parent)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function roots()
    {
        return static::active()
            ->andWhere(['parent_id' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * Find by slug
     *
     * @param string $slug
     * @param int|null $contentTypeId
     * @return static|null
     */
    public static function findBySlug($slug, $contentTypeId = null)
    {
        $query = static::active()->andWhere(['slug' => $slug]);

        if ($contentTypeId !== null) {
            $query->andWhere(['or', ['content_type_id' => $contentTypeId], ['content_type_id' => null]]);
        }

        return $query->one();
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
     * Get hierarchical dropdown options
     *
     * @param int|null $contentTypeId
     * @param int|null $excludeId Exclude this category and its children
     * @return array
     */
    public static function getDropdownOptions($contentTypeId = null, $excludeId = null)
    {
        $categories = static::byType($contentTypeId)->all();
        $options = [];

        foreach ($categories as $category) {
            if ($excludeId !== null && $category->id == $excludeId) {
                continue;
            }

            $prefix = str_repeat('— ', $category->getDepth());
            $options[$category->id] = $prefix . $category->name;
        }

        return $options;
    }
}
