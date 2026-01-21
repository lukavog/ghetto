<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\SluggableBehavior;
use yii\helpers\ArrayHelper;
use app\helpers\T;

/**
 * ProductCategory model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $image
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property int $sort_order
 * @property int $is_visible
 * @property int $product_count
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property ProductCategory $parent
 * @property ProductCategory[] $children
 * @property Product[] $products
 */
class ProductCategory extends ActiveRecord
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
        return '{{%product_category}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            [
                'class' => SluggableBehavior::class,
                'attribute' => 'name',
                'slugAttribute' => 'slug',
                'ensureUnique' => true,
                'uniqueValidator' => [
                    'targetAttribute' => ['slug', 'organization_id'],
                ],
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
            [['organization_id', 'parent_id', 'sort_order', 'is_visible', 'product_count', 'status'], 'integer'],
            [['description'], 'string'],
            [['name', 'slug', 'meta_title'], 'string', 'max' => 255],
            [['image', 'meta_description'], 'string', 'max' => 500],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'organization_id']],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['sort_order'], 'default', 'value' => 0],
            [['is_visible'], 'default', 'value' => 1],
            [['product_count'], 'default', 'value' => 0],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['parent_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['parent_id' => 'id']],
            [['parent_id'], 'validateParent'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'parent_id' => T::t('Parent Category'),
            'name' => T::t('Name'),
            'slug' => T::t('Slug'),
            'description' => T::t('Description'),
            'image' => T::t('Image'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'sort_order' => T::t('Sort Order'),
            'is_visible' => T::t('Visible'),
            'product_count' => T::t('Product Count'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * Validate parent to prevent circular references
     */
    public function validateParent($attribute)
    {
        if ($this->parent_id && $this->id) {
            if ($this->parent_id == $this->id) {
                $this->addError($attribute, T::t('Category cannot be its own parent.'));
                return;
            }

            // Check for circular reference
            $parent = self::findOne($this->parent_id);
            while ($parent) {
                if ($parent->id == $this->id) {
                    $this->addError($attribute, T::t('Circular reference detected in category hierarchy.'));
                    return;
                }
                $parent = $parent->parent;
            }
        }
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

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
    public function getParent()
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getChildren()
    {
        return $this->hasMany(self::class, ['parent_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProducts()
    {
        return $this->hasMany(Product::class, ['category_id' => 'id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active categories
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find visible categories
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findVisible()
    {
        return self::findActive()->andWhere(['is_visible' => 1]);
    }

    /**
     * Find root categories (no parent)
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findRoots()
    {
        return self::findVisible()->andWhere(['parent_id' => null])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * Find by slug
     *
     * @param string $slug
     * @param int|null $organizationId
     * @return static|null
     */
    public static function findBySlug($slug, $organizationId = null)
    {
        return self::findActive()
            ->andWhere(['slug' => $slug, 'organization_id' => $organizationId])
            ->one();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if category is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status == self::STATUS_ACTIVE;
    }

    /**
     * Check if category is visible
     *
     * @return bool
     */
    public function isVisible()
    {
        return $this->isActive() && $this->is_visible;
    }

    /**
     * Check if has children
     *
     * @return bool
     */
    public function hasChildren()
    {
        return $this->getChildren()->count() > 0;
    }

    /**
     * Check if has products
     *
     * @return bool
     */
    public function hasProducts()
    {
        return $this->product_count > 0;
    }

    /**
     * Get breadcrumb path
     *
     * @return array
     */
    public function getBreadcrumb()
    {
        $path = [];
        $category = $this;

        while ($category) {
            array_unshift($path, [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ]);
            $category = $category->parent;
        }

        return $path;
    }

    /**
     * Get all descendant IDs (for product filtering)
     *
     * @return array
     */
    public function getDescendantIds()
    {
        $ids = [$this->id];
        $children = $this->children;

        foreach ($children as $child) {
            $ids = array_merge($ids, $child->getDescendantIds());
        }

        return $ids;
    }

    /**
     * Update product count cache
     */
    public function updateProductCount()
    {
        $count = Product::find()
            ->where(['category_id' => $this->id, 'status' => Product::STATUS_ACTIVE])
            ->count();

        $this->updateAttributes(['product_count' => $count]);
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
     * Get status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_INACTIVE => T::t('Inactive'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get parent options for dropdown (excludes specified category and its descendants)
     *
     * @param int|null $excludeId Category ID to exclude (and its descendants)
     * @param int|null $organizationId
     * @return array
     */
    public static function getParentOptions($excludeId = null, $organizationId = null)
    {
        $query = self::findActive()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);

        if ($excludeId) {
            // Get all descendant IDs to exclude
            $excludeIds = [$excludeId];
            $category = self::findOne($excludeId);
            if ($category) {
                $excludeIds = $category->getDescendantIds();
            }
            $query->andWhere(['not in', 'id', $excludeIds]);
        }

        $categories = $query->all();

        return ArrayHelper::map($categories, 'id', function ($model) {
            $prefix = '';
            if ($model->parent_id) {
                $prefix = '-- ';
            }
            return $prefix . $model->name;
        });
    }

    /**
     * Get category tree for dropdown (with indentation)
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getCategoryTree($organizationId = null)
    {
        $roots = self::findRoots()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->all();

        $result = [];
        self::buildFlatTree($roots, $result, 0);

        return $result;
    }

    /**
     * Build flat tree with indentation for dropdowns
     *
     * @param ProductCategory[] $categories
     * @param array $result
     * @param int $level
     */
    protected static function buildFlatTree($categories, &$result, $level)
    {
        foreach ($categories as $category) {
            $prefix = str_repeat('— ', $level);
            $result[$category->id] = $prefix . $category->name;

            if ($category->hasChildren()) {
                self::buildFlatTree($category->children, $result, $level + 1);
            }
        }
    }

    /**
     * Get dropdown list
     *
     * @param int|null $organizationId
     * @param bool $includeEmpty
     * @return array
     */
    public static function getDropdownList($organizationId = null, $includeEmpty = true)
    {
        $categories = self::findActive()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        $list = ArrayHelper::map($categories, 'id', function ($model) {
            $prefix = '';
            if ($model->parent_id) {
                $prefix = '-- ';
            }
            return $prefix . $model->name;
        });

        if ($includeEmpty) {
            $list = ['' => T::t('No Category')] + $list;
        }

        return $list;
    }

    /**
     * Get hierarchical tree
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getTree($organizationId = null)
    {
        $roots = self::findRoots()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->all();

        return self::buildTree($roots);
    }

    /**
     * Build tree recursively
     *
     * @param ProductCategory[] $categories
     * @return array
     */
    protected static function buildTree($categories)
    {
        $tree = [];

        foreach ($categories as $category) {
            $node = [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'product_count' => $category->product_count,
                'children' => [],
            ];

            if ($category->hasChildren()) {
                $node['children'] = self::buildTree($category->children);
            }

            $tree[] = $node;
        }

        return $tree;
    }
}
