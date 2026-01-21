<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\SluggableBehavior;
use app\helpers\T;

/**
 * CRM Contact Tag model
 *
 * Tags for categorizing and segmenting CRM contacts.
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $name
 * @property string $slug
 * @property string|null $color
 * @property string|null $description
 * @property int $usage_count
 * @property int $status
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Organization $organization
 * @property User $createdBy
 * @property CrmContact[] $contacts
 */
class CrmContactTag extends ActiveRecord
{
    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Default color palette
     */
    const COLOR_PALETTE = [
        '#6c757d', // Gray
        '#0d6efd', // Blue
        '#198754', // Green
        '#ffc107', // Yellow
        '#dc3545', // Red
        '#0dcaf0', // Cyan
        '#6f42c1', // Purple
        '#fd7e14', // Orange
        '#20c997', // Teal
        '#d63384', // Pink
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%crm_contact_tag}}';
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
            [['organization_id', 'usage_count', 'status', 'created_by', 'created_at', 'updated_at'], 'integer'],
            [['name', 'slug'], 'string', 'max' => 100],
            [['color'], 'string', 'max' => 7],
            [['description'], 'string', 'max' => 255],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['usage_count'], 'default', 'value' => 0],
            [['color'], 'default', 'value' => '#6c757d'],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/'],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'organization_id']],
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
            'organization_id' => T::t('Organization'),
            'name' => T::t('Name'),
            'slug' => T::t('Slug'),
            'color' => T::t('Color'),
            'description' => T::t('Description'),
            'usage_count' => T::t('Usage Count'),
            'status' => T::t('Status'),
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

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getContacts()
    {
        return $this->hasMany(CrmContact::class, ['id' => 'contact_id'])
            ->viaTable('{{%crm_contact_tag_relation}}', ['tag_id' => 'id']);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active tags
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return self::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find by organization
     *
     * @param int|null $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization($organizationId = null)
    {
        $query = self::findActive();
        if ($organizationId) {
            $query->andWhere([
                'or',
                ['organization_id' => $organizationId],
                ['organization_id' => null],
            ]);
        }
        return $query->orderBy(['name' => SORT_ASC]);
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
        $query = self::findActive()->andWhere(['slug' => $slug]);
        if ($organizationId) {
            $query->andWhere([
                'or',
                ['organization_id' => $organizationId],
                ['organization_id' => null],
            ]);
        }
        return $query->one();
    }

    /**
     * Find popular tags
     *
     * @param int $limit
     * @param int|null $organizationId
     * @return array
     */
    public static function findPopular($limit = 10, $organizationId = null)
    {
        return self::findByOrganization($organizationId)
            ->andWhere(['>', 'usage_count', 0])
            ->orderBy(['usage_count' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if tag is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Get badge HTML style
     *
     * @return string
     */
    public function getBadgeStyle()
    {
        return "background-color: {$this->color}; color: " . $this->getContrastColor() . ";";
    }

    /**
     * Get contrast color (white or black) for readability
     *
     * @return string
     */
    public function getContrastColor()
    {
        $hex = ltrim($this->color, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Calculate luminance
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.5 ? '#000000' : '#ffffff';
    }

    /**
     * Recalculate usage count
     *
     * @return void
     */
    public function recalculateUsageCount()
    {
        $count = (new \yii\db\Query())
            ->from('{{%crm_contact_tag_relation}}')
            ->where(['tag_id' => $this->id])
            ->count();

        $this->updateAttributes(['usage_count' => $count]);
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get status options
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
     * Get or create tag by name
     *
     * @param string $name
     * @param int|null $organizationId
     * @return static
     */
    public static function getOrCreate($name, $organizationId = null)
    {
        $slug = \yii\helpers\Inflector::slug($name);
        $tag = self::findBySlug($slug, $organizationId);

        if (!$tag) {
            $tag = new self();
            $tag->name = $name;
            $tag->organization_id = $organizationId;
            $tag->color = self::COLOR_PALETTE[array_rand(self::COLOR_PALETTE)];
            $tag->save();
        }

        return $tag;
    }

    /**
     * Create default tags for organization
     *
     * @param int|null $organizationId
     * @return array Created tags
     */
    public static function createDefaults($organizationId = null)
    {
        $defaults = [
            ['name' => T::t('VIP'), 'color' => '#ffc107'],
            ['name' => T::t('Newsletter'), 'color' => '#0d6efd'],
            ['name' => T::t('Hot Lead'), 'color' => '#dc3545'],
            ['name' => T::t('Interested'), 'color' => '#198754'],
            ['name' => T::t('Follow Up'), 'color' => '#fd7e14'],
        ];

        $created = [];
        foreach ($defaults as $data) {
            $tag = new self();
            $tag->name = $data['name'];
            $tag->color = $data['color'];
            $tag->organization_id = $organizationId;
            if ($tag->save()) {
                $created[] = $tag;
            }
        }

        return $created;
    }
}
