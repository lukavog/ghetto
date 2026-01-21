<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\SluggableBehavior;
use yii\helpers\Json;
use yii\helpers\ArrayHelper;
use app\helpers\T;
use app\helpers\AttachmentHelper;
use app\models\traits\FeaturedImageTrait;

/**
 * Product model
 *
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $category_id
 * @property string|null $sku
 * @property string $name
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property string $type
 * @property float $price
 * @property float|null $compare_price
 * @property float|null $cost_price
 * @property string $currency
 * @property float|null $tax_rate
 * @property int $tax_included
 * @property int $track_inventory
 * @property int $quantity
 * @property int|null $low_stock_threshold
 * @property int $allow_backorder
 * @property float|null $weight
 * @property float|null $length
 * @property float|null $width
 * @property float|null $height
 * @property string|null $images
 * @property string|null $featured_image
 * @property string|null $digital_file
 * @property int|null $download_limit
 * @property int|null $download_expiry
 * @property int|null $service_duration
 * @property int $has_variants
 * @property string|null $variant_options
 * @property string|null $attributes
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $meta_keywords
 * @property int $is_featured
 * @property int $is_visible
 * @property int $sales_count
 * @property int $view_count
 * @property float|null $average_rating
 * @property int $review_count
 * @property int $status
 * @property int|null $published_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property ProductCategory $category
 * @property ProductVariant[] $variants
 * @property User $createdBy
 * @property User $updatedBy
 */
class Product extends ActiveRecord
{
    use FeaturedImageTrait;

    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_DRAFT = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Type constants
     */
    const TYPE_PHYSICAL = 'physical';
    const TYPE_DIGITAL = 'digital';
    const TYPE_SERVICE = 'service';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%product}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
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
            [['name', 'price'], 'required'],
            [['organization_id', 'category_id', 'track_inventory', 'quantity', 'low_stock_threshold', 'allow_backorder'], 'integer'],
            [['download_limit', 'download_expiry', 'service_duration', 'has_variants'], 'integer'],
            [['is_featured', 'is_visible', 'sales_count', 'view_count', 'review_count', 'status', 'tax_included'], 'integer'],
            [['published_at', 'created_by', 'updated_by', 'created_at', 'updated_at'], 'integer'],
            [['description'], 'string'],
            [['price', 'compare_price', 'cost_price', 'tax_rate', 'weight', 'length', 'width', 'height', 'average_rating'], 'number'],
            [['sku'], 'string', 'max' => 100],
            [['name', 'slug', 'meta_title', 'meta_keywords'], 'string', 'max' => 255],
            [['short_description', 'featured_image', 'digital_file', 'meta_description'], 'string', 'max' => 500],
            [['currency'], 'string', 'max' => 3],
            [['images', 'variant_options', 'attributes'], 'safe'],
            [['type'], 'in', 'range' => [self::TYPE_PHYSICAL, self::TYPE_DIGITAL, self::TYPE_SERVICE]],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'organization_id']],
            [['sku'], 'unique', 'targetAttribute' => ['sku', 'organization_id'], 'when' => function ($model) {
                return !empty($model->sku);
            }],
            [['status'], 'default', 'value' => self::STATUS_DRAFT],
            [['type'], 'default', 'value' => self::TYPE_PHYSICAL],
            [['currency'], 'default', 'value' => 'EUR'],
            [['price'], 'default', 'value' => 0],
            [['quantity'], 'default', 'value' => 0],
            [['is_visible'], 'default', 'value' => 1],
            [['tax_included'], 'default', 'value' => 1],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => ProductCategory::class, 'targetAttribute' => ['category_id' => 'id']],
            [['featuredImageFile'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg, gif, webp', 'maxSize' => 5 * 1024 * 1024],
        ];
    }

    /**
     * {@inheritdoc}
     */
    protected function getFeaturedImageAttribute(): string
    {
        return 'featured_image';
    }

    /**
     * {@inheritdoc}
     */
    protected function getUploadSubfolder(): string
    {
        return 'product';
    }

    /**
     * Get gallery images from attachments (images only)
     *
     * @return EntityAttachment[]
     */
    public function getGalleryImages(): array
    {
        if ($this->isNewRecord) {
            return [];
        }
        $attachments = AttachmentHelper::getAttachments('Product', $this->id);
        return array_filter($attachments, function ($attachment) {
            return $attachment->isImage();
        });
    }

    /**
     * Get gallery image count
     *
     * @return int
     */
    public function getGalleryImageCount(): int
    {
        return count($this->getGalleryImages());
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'organization_id' => T::t('Organization'),
            'category_id' => T::t('Category'),
            'sku' => T::t('SKU'),
            'name' => T::t('Name'),
            'slug' => T::t('Slug'),
            'short_description' => T::t('Short Description'),
            'description' => T::t('Description'),
            'type' => T::t('Type'),
            'price' => T::t('Price'),
            'compare_price' => T::t('Compare Price'),
            'cost_price' => T::t('Cost Price'),
            'currency' => T::t('Currency'),
            'tax_rate' => T::t('Tax Rate'),
            'tax_included' => T::t('Tax Included'),
            'track_inventory' => T::t('Track Inventory'),
            'quantity' => T::t('Quantity'),
            'low_stock_threshold' => T::t('Low Stock Threshold'),
            'allow_backorder' => T::t('Allow Backorder'),
            'weight' => T::t('Weight'),
            'length' => T::t('Length'),
            'width' => T::t('Width'),
            'height' => T::t('Height'),
            'images' => T::t('Images'),
            'featured_image' => T::t('Featured Image'),
            'digital_file' => T::t('Digital File'),
            'download_limit' => T::t('Download Limit'),
            'download_expiry' => T::t('Download Expiry'),
            'service_duration' => T::t('Service Duration'),
            'has_variants' => T::t('Has Variants'),
            'variant_options' => T::t('Variant Options'),
            'attributes' => T::t('Attributes'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'meta_keywords' => T::t('Meta Keywords'),
            'is_featured' => T::t('Featured'),
            'is_visible' => T::t('Visible'),
            'sales_count' => T::t('Sales Count'),
            'view_count' => T::t('View Count'),
            'average_rating' => T::t('Average Rating'),
            'review_count' => T::t('Review Count'),
            'status' => T::t('Status'),
            'published_at' => T::t('Published At'),
            'created_by' => T::t('Created By'),
            'updated_by' => T::t('Updated By'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterDelete()
    {
        parent::afterDelete();

        // Delete featured image and thumbnail
        $this->removeFeaturedImage();

        // Delete all attachments (gallery images and files)
        AttachmentHelper::detachAll('Product', $this->id, true);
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
    public function getCategory()
    {
        return $this->hasOne(ProductCategory::class, ['id' => 'category_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getVariants()
    {
        return $this->hasMany(ProductVariant::class, ['product_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active products
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find visible products
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findVisible()
    {
        return self::findActive()->andWhere(['is_visible' => 1]);
    }

    /**
     * Find featured products
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findFeatured()
    {
        return self::findVisible()->andWhere(['is_featured' => 1]);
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

    /**
     * Find by SKU
     *
     * @param string $sku
     * @param int|null $organizationId
     * @return static|null
     */
    public static function findBySku($sku, $organizationId = null)
    {
        return self::findActive()
            ->andWhere(['sku' => $sku, 'organization_id' => $organizationId])
            ->one();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status == self::STATUS_ACTIVE;
    }

    /**
     * Check if visible
     *
     * @return bool
     */
    public function isVisible()
    {
        return $this->isActive() && $this->is_visible;
    }

    /**
     * Check if physical product
     *
     * @return bool
     */
    public function isPhysical()
    {
        return $this->type === self::TYPE_PHYSICAL;
    }

    /**
     * Check if digital product
     *
     * @return bool
     */
    public function isDigital()
    {
        return $this->type === self::TYPE_DIGITAL;
    }

    /**
     * Check if service
     *
     * @return bool
     */
    public function isService()
    {
        return $this->type === self::TYPE_SERVICE;
    }

    /**
     * Check if on sale
     *
     * @return bool
     */
    public function isOnSale()
    {
        return $this->compare_price !== null && $this->compare_price > $this->price;
    }

    /**
     * Get sale percentage
     *
     * @return int
     */
    public function getSalePercentage()
    {
        if (!$this->isOnSale() || $this->compare_price == 0) {
            return 0;
        }

        return (int) round((($this->compare_price - $this->price) / $this->compare_price) * 100);
    }

    /**
     * Check if in stock
     *
     * @param int $quantity
     * @return bool
     */
    public function isInStock($quantity = 1)
    {
        if (!$this->track_inventory) {
            return true;
        }

        if ($this->allow_backorder) {
            return true;
        }

        return $this->quantity >= $quantity;
    }

    /**
     * Check if low stock
     *
     * @return bool
     */
    public function isLowStock()
    {
        if (!$this->track_inventory) {
            return false;
        }

        $threshold = $this->low_stock_threshold ?? 5;
        return $this->quantity <= $threshold && $this->quantity > 0;
    }

    /**
     * Check if out of stock
     *
     * @return bool
     */
    public function isOutOfStock()
    {
        if (!$this->track_inventory) {
            return false;
        }

        return $this->quantity <= 0 && !$this->allow_backorder;
    }

    /**
     * Get effective price (considering variants)
     *
     * @param int|null $variantId
     * @return float
     */
    public function getEffectivePrice($variantId = null)
    {
        if ($variantId && $this->has_variants) {
            $variant = ProductVariant::findOne($variantId);
            if ($variant && $variant->price !== null) {
                return $variant->price;
            }
        }

        return $this->price;
    }

    /**
     * Get formatted price
     *
     * @param int|null $variantId
     * @return string
     */
    public function getFormattedPrice($variantId = null)
    {
        $price = $this->getEffectivePrice($variantId);
        return Yii::$app->formatter->asCurrency($price, $this->currency);
    }

    /**
     * Get images array
     *
     * @return array
     */
    public function getImagesArray()
    {
        if (empty($this->images)) {
            return [];
        }

        if (is_string($this->images)) {
            $decoded = Json::decode($this->images);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->images) ? $this->images : [];
    }

    /**
     * Set images array
     *
     * @param array $images
     */
    public function setImagesArray($images)
    {
        $this->images = is_array($images) ? Json::encode($images) : null;
    }

    /**
     * Get formatted dimensions string (L × W × H)
     *
     * @return string|null
     */
    public function getDimensionsFormatted()
    {
        $dimensions = array_filter([
            $this->length,
            $this->width,
            $this->height,
        ], function ($value) {
            return $value !== null && $value !== '';
        });

        if (empty($dimensions)) {
            return null;
        }

        return implode(' × ', $dimensions) . ' mm';
    }

    /**
     * Check if product has dimensions set
     *
     * @return bool
     */
    public function hasDimensions()
    {
        return $this->length !== null || $this->width !== null || $this->height !== null;
    }

    /**
     * Get volume in cubic millimeters
     *
     * @return float|null
     */
    public function getVolume()
    {
        if ($this->length === null || $this->width === null || $this->height === null) {
            return null;
        }

        return $this->length * $this->width * $this->height;
    }

    /**
     * Get volume in cubic centimeters (cm³)
     *
     * @return float|null
     */
    public function getVolumeCm3()
    {
        $volumeMm3 = $this->getVolume();
        if ($volumeMm3 === null) {
            return null;
        }

        return $volumeMm3 / 1000; // 1 cm³ = 1000 mm³
    }

    /**
     * Get variant options array
     *
     * @return array
     */
    public function getVariantOptionsArray()
    {
        if (empty($this->variant_options)) {
            return [];
        }

        if (is_string($this->variant_options)) {
            $decoded = Json::decode($this->variant_options);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->variant_options) ? $this->variant_options : [];
    }

    /**
     * Get attributes array
     *
     * @return array
     */
    public function getAttributesArray()
    {
        if (empty($this->attributes)) {
            return [];
        }

        if (is_string($this->attributes)) {
            $decoded = Json::decode($this->attributes);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->attributes) ? $this->attributes : [];
    }

    /**
     * Reduce inventory
     *
     * @param int $quantity
     * @param int|null $variantId
     * @return bool
     */
    public function reduceInventory($quantity, $variantId = null)
    {
        if (!$this->track_inventory) {
            return true;
        }

        if ($variantId && $this->has_variants) {
            $variant = ProductVariant::findOne($variantId);
            if ($variant) {
                $variant->quantity = max(0, $variant->quantity - $quantity);
                return $variant->save(false, ['quantity']);
            }
        }

        $this->quantity = max(0, $this->quantity - $quantity);
        return $this->save(false, ['quantity']);
    }

    /**
     * Increase inventory
     *
     * @param int $quantity
     * @param int|null $variantId
     * @return bool
     */
    public function increaseInventory($quantity, $variantId = null)
    {
        if (!$this->track_inventory) {
            return true;
        }

        if ($variantId && $this->has_variants) {
            $variant = ProductVariant::findOne($variantId);
            if ($variant) {
                $variant->quantity += $quantity;
                return $variant->save(false, ['quantity']);
            }
        }

        $this->quantity += $quantity;
        return $this->save(false, ['quantity']);
    }

    /**
     * Increment view count
     */
    public function incrementViewCount()
    {
        $this->updateCounters(['view_count' => 1]);
    }

    /**
     * Increment sales count
     *
     * @param int $quantity
     */
    public function incrementSalesCount($quantity = 1)
    {
        $this->updateCounters(['sales_count' => $quantity]);
    }

    /**
     * Publish product
     *
     * @return bool
     */
    public function publish()
    {
        $this->status = self::STATUS_ACTIVE;
        $this->published_at = time();
        return $this->save(false, ['status', 'published_at']);
    }

    /**
     * Unpublish product
     *
     * @return bool
     */
    public function unpublish()
    {
        $this->status = self::STATUS_DRAFT;
        return $this->save(false, ['status']);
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
        return $types[$this->type] ?? T::t('Unknown');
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
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_PHYSICAL => T::t('Physical'),
            self::TYPE_DIGITAL => T::t('Digital'),
            self::TYPE_SERVICE => T::t('Service'),
        ];
    }

    /**
     * Get dropdown list
     *
     * @param int|null $organizationId
     * @return array
     */
    public static function getDropdownList($organizationId = null)
    {
        $products = self::findActive()
            ->andFilterWhere(['organization_id' => $organizationId])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        return ArrayHelper::map($products, 'id', 'name');
    }
}
