<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\SluggableBehavior;
use yii\helpers\Json;
use app\helpers\T;

/**
 * CommunityChannel model
 *
 * Dedicated spaces/channels within a community.
 * Can be community-wide or organization-specific.
 *
 * @property int $id
 * @property int $community_id
 * @property int|null $organization_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $icon
 * @property string|null $color
 * @property string $type
 * @property string $visibility
 * @property string|null $settings
 * @property int $post_count
 * @property int|null $last_post_at
 * @property int|null $last_post_by
 * @property int $is_default
 * @property int $is_locked
 * @property int $sort_order
 * @property int $status
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Community $community
 * @property Organization $organization
 * @property User $createdBy
 * @property User $lastPostBy
 * @property CommunityPost[] $posts
 */
class CommunityChannel extends ActiveRecord
{
    /**
     * Type constants
     */
    const TYPE_DISCUSSION = 'discussion';
    const TYPE_ANNOUNCEMENTS = 'announcements';
    const TYPE_FILES = 'files';
    const TYPE_EVENTS = 'events';

    /**
     * Visibility constants
     */
    const VISIBILITY_PUBLIC = 'public';
    const VISIBILITY_MEMBERS = 'members';
    const VISIBILITY_ORG_ONLY = 'org_only';
    const VISIBILITY_PRIVATE = 'private';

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
        return '{{%community_channel}}';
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
                    'targetAttribute' => ['slug', 'community_id'],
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
            [['community_id', 'name'], 'required'],
            [['community_id', 'organization_id', 'post_count', 'sort_order', 'status', 'created_by'], 'integer'],
            [['last_post_at', 'last_post_by', 'created_at', 'updated_at'], 'integer'],
            [['is_default', 'is_locked'], 'boolean'],
            [['is_default', 'is_locked'], 'default', 'value' => 0],
            [['description', 'settings'], 'string'],
            [['name', 'slug'], 'string', 'max' => 100],
            [['icon'], 'string', 'max' => 50],
            [['color'], 'string', 'max' => 7],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/'],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['type'], 'default', 'value' => self::TYPE_DISCUSSION],
            [['visibility'], 'in', 'range' => array_keys(self::getVisibilityOptions())],
            [['visibility'], 'default', 'value' => self::VISIBILITY_MEMBERS],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['post_count', 'sort_order'], 'default', 'value' => 0],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'community_id']],
            [['community_id'], 'exist', 'skipOnError' => true, 'targetClass' => Community::class, 'targetAttribute' => ['community_id' => 'id']],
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
            'community_id' => T::t('Community'),
            'organization_id' => T::t('Organization'),
            'name' => T::t('Name'),
            'slug' => T::t('Slug'),
            'description' => T::t('Description'),
            'icon' => T::t('Icon'),
            'color' => T::t('Color'),
            'type' => T::t('Type'),
            'visibility' => T::t('Visibility'),
            'settings' => T::t('Settings'),
            'post_count' => T::t('Posts'),
            'last_post_at' => T::t('Last Post'),
            'last_post_by' => T::t('Last Post By'),
            'is_default' => T::t('Default'),
            'is_locked' => T::t('Locked'),
            'sort_order' => T::t('Sort Order'),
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
    public function getCommunity()
    {
        return $this->hasOne(Community::class, ['id' => 'community_id']);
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

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLastPostBy()
    {
        return $this->hasOne(User::class, ['id' => 'last_post_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPosts()
    {
        return $this->hasMany(CommunityPost::class, ['channel_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPublishedPosts()
    {
        return $this->getPosts()->andWhere(['status' => CommunityPost::STATUS_PUBLISHED]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active channels
     *
     * @return \yii\db\ActiveQuery
     */
    public static function findActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Find by community
     *
     * @param int $communityId
     * @return \yii\db\ActiveQuery
     */
    public static function findByCommunity($communityId)
    {
        return self::findActive()
            ->andWhere(['community_id' => $communityId])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }

    /**
     * Find by organization
     *
     * @param int $communityId
     * @param int $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization($communityId, $organizationId)
    {
        return self::findByCommunity($communityId)
            ->andWhere(['organization_id' => $organizationId]);
    }

    /**
     * Find community-wide channels (not org-specific)
     *
     * @param int $communityId
     * @return \yii\db\ActiveQuery
     */
    public static function findCommunityWide($communityId)
    {
        return self::findByCommunity($communityId)
            ->andWhere(['organization_id' => null]);
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if channel is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if channel is organization-specific
     *
     * @return bool
     */
    public function isOrgChannel()
    {
        return $this->organization_id !== null;
    }

    /**
     * Check if channel is community-wide
     *
     * @return bool
     */
    public function isCommunityWide()
    {
        return $this->organization_id === null;
    }

    /**
     * Check if user can view this channel
     *
     * @param int $userId
     * @return bool
     */
    public function canView($userId)
    {
        // Public channels are visible to all community members
        if ($this->visibility === self::VISIBILITY_PUBLIC) {
            return $this->community->canView($userId);
        }

        // Members visibility - user must be community member
        if ($this->visibility === self::VISIBILITY_MEMBERS) {
            return $this->community->isMember($userId);
        }

        // Org-only visibility - user must be member of the org
        if ($this->visibility === self::VISIBILITY_ORG_ONLY && $this->organization_id) {
            return OrganizationMember::find()
                ->where([
                    'organization_id' => $this->organization_id,
                    'user_id' => $userId,
                    'status' => OrganizationMember::STATUS_ACTIVE,
                ])
                ->exists();
        }

        // Private - only channel creator and community admins
        if ($this->visibility === self::VISIBILITY_PRIVATE) {
            return $this->created_by === $userId || $this->community->isAdmin($userId);
        }

        return false;
    }

    /**
     * Check if user can post in this channel
     *
     * @param int $userId
     * @return bool
     */
    public function canPost($userId)
    {
        if ($this->is_locked) {
            return $this->community->isAdmin($userId);
        }

        return $this->canView($userId);
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        return self::getTypeOptions()[$this->type] ?? $this->type;
    }

    /**
     * Get visibility label
     *
     * @return string
     */
    public function getVisibilityLabel()
    {
        return self::getVisibilityOptions()[$this->visibility] ?? $this->visibility;
    }

    /**
     * Get status label
     *
     * @return string
     */
    public function getStatusLabel()
    {
        return self::getStatusOptions()[$this->status] ?? T::t('Unknown');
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

        $decoded = Json::decode($this->settings);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Get setting value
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
     * Recalculate post count
     *
     * @return void
     */
    public function recalculatePostCount()
    {
        $count = $this->getPublishedPosts()
            ->andWhere(['parent_id' => null])
            ->count();
        $this->updateAttributes(['post_count' => $count]);
    }

    /**
     * Update last post info
     *
     * @param int $userId
     * @return void
     */
    public function updateLastPost($userId)
    {
        $this->updateAttributes([
            'last_post_at' => time(),
            'last_post_by' => $userId,
        ]);
    }

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * Get type options
     *
     * @return array
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_DISCUSSION => T::t('Discussion'),
            self::TYPE_ANNOUNCEMENTS => T::t('Announcements'),
            self::TYPE_FILES => T::t('Files'),
            self::TYPE_EVENTS => T::t('Events'),
        ];
    }

    /**
     * Get visibility options
     *
     * @return array
     */
    public static function getVisibilityOptions()
    {
        return [
            self::VISIBILITY_PUBLIC => T::t('Public'),
            self::VISIBILITY_MEMBERS => T::t('Members Only'),
            self::VISIBILITY_ORG_ONLY => T::t('Organization Only'),
            self::VISIBILITY_PRIVATE => T::t('Private'),
        ];
    }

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
}
