<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * PricingPlan model for pricing tables
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property float|null $price
 * @property string $currency
 * @property string $billing_period
 * @property string|null $features
 * @property string|null $cta_text
 * @property string|null $cta_url
 * @property int $is_featured
 * @property int $is_popular
 * @property int $sort_order
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 *
 * @property User $createdBy
 * @property array $featuresArray
 */
class PricingPlan extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_DRAFT = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Billing period constants
     */
    const PERIOD_MONTH = 'month';
    const PERIOD_YEAR = 'year';
    const PERIOD_ONE_TIME = 'one-time';
    const PERIOD_CUSTOM = 'custom';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%pricing_plan}}';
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
                'updatedByAttribute' => false,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'slug'], 'required'],
            [['description', 'features'], 'string'],
            [['price'], 'number', 'min' => 0],
            [['is_featured', 'is_popular', 'sort_order', 'status', 'created_at', 'updated_at', 'created_by'], 'integer'],
            [['name', 'cta_text'], 'string', 'max' => 100],
            [['slug'], 'string', 'max' => 100],
            [['slug'], 'unique'],
            [['slug'], 'match', 'pattern' => '/^[a-z0-9-]+$/', 'message' => T::t('Slug can only contain lowercase letters, numbers, and hyphens.')],
            [['currency'], 'string', 'max' => 3],
            [['billing_period'], 'string', 'max' => 20],
            [['cta_url'], 'string', 'max' => 500],
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['sort_order', 'default', 'value' => 0],
            ['is_featured', 'default', 'value' => 0],
            ['is_popular', 'default', 'value' => 0],
            ['currency', 'default', 'value' => 'EUR'],
            ['billing_period', 'default', 'value' => self::PERIOD_MONTH],
            ['status', 'in', 'range' => [self::STATUS_DELETED, self::STATUS_DRAFT, self::STATUS_ACTIVE]],
            ['billing_period', 'in', 'range' => [self::PERIOD_MONTH, self::PERIOD_YEAR, self::PERIOD_ONE_TIME, self::PERIOD_CUSTOM]],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => T::t('Plan Name'),
            'slug' => T::t('Slug'),
            'description' => T::t('Description'),
            'price' => T::t('Price'),
            'currency' => T::t('Currency'),
            'billing_period' => T::t('Billing Period'),
            'features' => T::t('Features'),
            'cta_text' => T::t('Button Text'),
            'cta_url' => T::t('Button URL'),
            'is_featured' => T::t('Featured'),
            'is_popular' => T::t('Most Popular'),
            'sort_order' => T::t('Sort Order'),
            'status' => T::t('Status'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'created_by' => T::t('Created By'),
        ];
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
     * Find active pricing plans
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Get all pricing plans ordered by sort_order
     *
     * @param int|null $limit
     * @return static[]
     */
    public static function getAll($limit = null)
    {
        $query = static::findActive()->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->all();
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        return self::getStatusLabels()[$this->status] ?? T::t('Unknown');
    }

    /**
     * Get all status labels
     *
     * @return array
     */
    public static function getStatusLabels()
    {
        return [
            self::STATUS_DELETED => T::t('Deleted'),
            self::STATUS_DRAFT => T::t('Draft'),
            self::STATUS_ACTIVE => T::t('Active'),
        ];
    }

    /**
     * Get billing period label
     *
     * @return string
     */
    public function getBillingPeriodLabel()
    {
        return self::getBillingPeriodLabels()[$this->billing_period] ?? T::t('Unknown');
    }

    /**
     * Get all billing period labels
     *
     * @return array
     */
    public static function getBillingPeriodLabels()
    {
        return [
            self::PERIOD_MONTH => T::t('Monthly'),
            self::PERIOD_YEAR => T::t('Yearly'),
            self::PERIOD_ONE_TIME => T::t('One-time'),
            self::PERIOD_CUSTOM => T::t('Custom'),
        ];
    }

    /**
     * Get features as array
     *
     * @return array
     */
    public function getFeaturesArray()
    {
        if (empty($this->features)) {
            return [];
        }

        $decoded = Json::decode($this->features);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Set features from array
     *
     * @param array $features
     */
    public function setFeaturesArray($features)
    {
        $this->features = Json::encode(array_values(array_filter($features)));
    }

    /**
     * Get formatted price display
     *
     * @return string
     */
    public function getFormattedPrice()
    {
        if ($this->price === null) {
            return T::t('Contact Us');
        }

        $currencySymbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
        ];

        $symbol = $currencySymbols[$this->currency] ?? $this->currency . ' ';
        $price = number_format($this->price, 2);

        return $symbol . $price;
    }

    /**
     * Get billing period suffix for display
     *
     * @return string
     */
    public function getBillingPeriodSuffix()
    {
        $suffixes = [
            self::PERIOD_MONTH => '/' . T::t('mo'),
            self::PERIOD_YEAR => '/' . T::t('yr'),
            self::PERIOD_ONE_TIME => '',
            self::PERIOD_CUSTOM => '',
        ];

        return $suffixes[$this->billing_period] ?? '';
    }

    /**
     * Check if plan has custom pricing
     *
     * @return bool
     */
    public function isCustomPricing()
    {
        return $this->price === null || $this->billing_period === self::PERIOD_CUSTOM;
    }

    /**
     * Get CTA button text with fallback
     *
     * @return string
     */
    public function getCtaButtonText()
    {
        if (!empty($this->cta_text)) {
            return T::t($this->cta_text);
        }

        return $this->isCustomPricing() ? T::t('Contact Us') : T::t('Get Started');
    }

    /**
     * Get CTA URL with fallback
     *
     * @return string
     */
    public function getCtaButtonUrl()
    {
        return $this->cta_url ?: '/contact';
    }
}
