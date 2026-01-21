<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\SluggableBehavior;
use app\helpers\T;
use app\helpers\AttachmentHelper;
use app\models\traits\FeaturedImageTrait;

/**
 * Community model
 *
 * Communities within organizations for discussions, files, and messaging.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $cover_image
 * @property string|null $icon
 * @property string|null $color
 * @property string $type
 * @property string $join_policy
 * @property array|null $features
 * @property array|null $settings
 * @property int $member_count
 * @property int $post_count
 * @property int $organization_count
 * @property int $channel_count
 * @property int $status
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $meta_keywords
 *
 * @property Organization $organization
 * @property User $createdBy
 * @property CommunityMember[] $members
 * @property CommunityPost[] $posts
 * @property CommunityOrganization[] $memberOrganizations
 * @property CommunityChannel[] $channels
 */
class Community extends ActiveRecord
{
    use FeaturedImageTrait;

    /**
     * Status constants
     */
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 5;
    const STATUS_ACTIVE = 10;

    /**
     * Type constants
     */
    const TYPE_PUBLIC = 'public';
    const TYPE_PRIVATE = 'private';
    const TYPE_SECRET = 'secret';

    /**
     * Join policy constants
     */
    const JOIN_OPEN = 'open';
    const JOIN_APPROVAL = 'approval';
    const JOIN_INVITE = 'invite';

    /**
     * Default features
     */
    const DEFAULT_FEATURES = [
        'discussions' => true,
        'files' => false,
        'events' => false,
        'messaging' => true,
        'polls' => true,
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%community}}';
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
            [['organization_id', 'name'], 'required'],
            [['organization_id', 'member_count', 'post_count', 'organization_count', 'channel_count', 'status', 'created_by'], 'integer'],
            [['created_at', 'updated_at'], 'integer'],
            [['description', 'meta_description'], 'string'],
            [['meta_title', 'meta_keywords'], 'string', 'max' => 255],
            [['features', 'settings'], 'safe'],
            [['name', 'slug'], 'string', 'max' => 255],
            [['cover_image'], 'string', 'max' => 500],
            [['icon'], 'string', 'max' => 50],
            [['color'], 'string', 'max' => 7],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/'],
            [['color'], 'default', 'value' => '#0d6efd'],
            [['type'], 'in', 'range' => array_keys(self::getTypeOptions())],
            [['type'], 'default', 'value' => self::TYPE_PUBLIC],
            [['join_policy'], 'in', 'range' => array_keys(self::getJoinPolicyOptions())],
            [['join_policy'], 'default', 'value' => self::JOIN_OPEN],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['member_count', 'post_count', 'organization_count', 'channel_count'], 'default', 'value' => 0],
            [['slug'], 'unique', 'targetAttribute' => ['slug', 'organization_id']],
            [['organization_id'], 'exist', 'skipOnError' => true, 'targetClass' => Organization::class, 'targetAttribute' => ['organization_id' => 'id']],
            [['featuredImageFile'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg, gif, webp', 'maxSize' => 5 * 1024 * 1024],
        ];
    }

    /**
     * {@inheritdoc}
     */
    protected function getFeaturedImageAttribute(): string
    {
        return 'cover_image';
    }

    /**
     * {@inheritdoc}
     */
    protected function getUploadSubfolder(): string
    {
        return 'community';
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
            'description' => T::t('Description'),
            'cover_image' => T::t('Cover Image'),
            'icon' => T::t('Icon'),
            'color' => T::t('Color'),
            'type' => T::t('Type'),
            'join_policy' => T::t('Join Policy'),
            'features' => T::t('Features'),
            'settings' => T::t('Settings'),
            'member_count' => T::t('Members'),
            'post_count' => T::t('Posts'),
            'organization_count' => T::t('Organizations'),
            'channel_count' => T::t('Channels'),
            'status' => T::t('Status'),
            'created_by' => T::t('Created By'),
            'created_at' => T::t('Created At'),
            'updated_at' => T::t('Updated At'),
            'meta_title' => T::t('Meta Title'),
            'meta_description' => T::t('Meta Description'),
            'meta_keywords' => T::t('Meta Keywords'),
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

        // Delete all attachments
        AttachmentHelper::detachAll('Community', $this->id, true);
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
    public function getMembers()
    {
        return $this->hasMany(CommunityMember::class, ['community_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getActiveMembers()
    {
        return $this->getMembers()->andWhere(['status' => CommunityMember::STATUS_ACTIVE]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPosts()
    {
        return $this->hasMany(CommunityPost::class, ['community_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getMemberOrganizations()
    {
        return $this->hasMany(CommunityOrganization::class, ['community_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getActiveMemberOrganizations()
    {
        return $this->getMemberOrganizations()->andWhere(['status' => CommunityOrganization::STATUS_ACTIVE]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getChannels()
    {
        return $this->hasMany(CommunityChannel::class, ['community_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getActiveChannels()
    {
        return $this->getChannels()->andWhere(['status' => CommunityChannel::STATUS_ACTIVE]);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Find active communities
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
     * @param int $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findByOrganization($organizationId)
    {
        return self::findActive()->andWhere(['organization_id' => $organizationId]);
    }

    /**
     * Find visible to user
     *
     * @param int $userId
     * @param int $organizationId
     * @return \yii\db\ActiveQuery
     */
    public static function findVisibleTo($userId, $organizationId)
    {
        return self::findByOrganization($organizationId)
            ->andWhere([
                'or',
                ['type' => [self::TYPE_PUBLIC, self::TYPE_PRIVATE]],
                ['id' => CommunityMember::find()
                    ->select('community_id')
                    ->where(['user_id' => $userId, 'status' => CommunityMember::STATUS_ACTIVE])
                ],
            ]);
    }

    /**
     * Find by slug
     *
     * @param string $slug
     * @param int $organizationId
     * @return static|null
     */
    public static function findBySlug($slug, $organizationId)
    {
        return self::findByOrganization($organizationId)
            ->andWhere(['slug' => $slug])
            ->one();
    }

    // -------------------------------------------------------------------------
    // Instance Methods
    // -------------------------------------------------------------------------

    /**
     * Check if community is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if community is public
     *
     * @return bool
     */
    public function isPublic()
    {
        return $this->type === self::TYPE_PUBLIC;
    }

    /**
     * Check if community is private
     *
     * @return bool
     */
    public function isPrivate()
    {
        return $this->type === self::TYPE_PRIVATE;
    }

    /**
     * Check if community is secret
     *
     * @return bool
     */
    public function isSecret()
    {
        return $this->type === self::TYPE_SECRET;
    }

    /**
     * Check if feature is enabled
     *
     * @param string $feature
     * @return bool
     */
    public function hasFeature($feature)
    {
        $features = $this->features ?: self::DEFAULT_FEATURES;
        return $features[$feature] ?? false;
    }

    /**
     * Get all enabled features
     *
     * @return array
     */
    public function getEnabledFeatures()
    {
        $features = $this->features ?: self::DEFAULT_FEATURES;
        return array_keys(array_filter($features));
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
        $settings = $this->settings ?: [];
        return $settings[$key] ?? $default;
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabel()
    {
        $types = self::getTypeOptions();
        return $types[$this->type] ?? $this->type;
    }

    /**
     * Get type badge class
     *
     * @return string
     */
    public function getTypeBadgeClass()
    {
        $classes = [
            self::TYPE_PUBLIC => 'bg-success',
            self::TYPE_PRIVATE => 'bg-warning',
            self::TYPE_SECRET => 'bg-danger',
        ];
        return $classes[$this->type] ?? 'bg-secondary';
    }

    /**
     * Get join policy label
     *
     * @return string
     */
    public function getJoinPolicyLabel()
    {
        $policies = self::getJoinPolicyOptions();
        return $policies[$this->join_policy] ?? $this->join_policy;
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
     * Check if user can join
     *
     * @param int $userId
     * @return bool
     */
    public function canJoin($userId)
    {
        if ($this->type === self::TYPE_SECRET) {
            return false;
        }

        // Check if already a member
        $member = $this->getMemberRecord($userId);
        if ($member && $member->status !== CommunityMember::STATUS_BANNED) {
            return false;
        }

        return true;
    }

    /**
     * Check if user can view
     *
     * @param int $userId
     * @return bool
     */
    public function canView($userId)
    {
        if ($this->type === self::TYPE_PUBLIC) {
            return true;
        }

        return $this->isMember($userId);
    }

    /**
     * Check if user is member
     *
     * @param int $userId
     * @return bool
     */
    public function isMember($userId)
    {
        $member = $this->getMemberRecord($userId);
        return $member && $member->status === CommunityMember::STATUS_ACTIVE;
    }

    /**
     * Get member record
     *
     * @param int $userId
     * @return CommunityMember|null
     */
    public function getMemberRecord($userId)
    {
        return CommunityMember::find()
            ->where(['community_id' => $this->id, 'user_id' => $userId])
            ->one();
    }

    /**
     * Get user's role in community
     *
     * @param int $userId
     * @return string|null
     */
    public function getMemberRole($userId)
    {
        $member = $this->getMemberRecord($userId);
        return $member ? $member->role : null;
    }

    /**
     * Check if user is admin or owner
     *
     * @param int $userId
     * @return bool
     */
    public function isAdmin($userId)
    {
        $role = $this->getMemberRole($userId);
        return in_array($role, [CommunityMember::ROLE_OWNER, CommunityMember::ROLE_ADMIN]);
    }

    /**
     * Check if user is moderator or higher
     *
     * @param int $userId
     * @return bool
     */
    public function isModerator($userId)
    {
        $role = $this->getMemberRole($userId);
        return in_array($role, [CommunityMember::ROLE_OWNER, CommunityMember::ROLE_ADMIN, CommunityMember::ROLE_MODERATOR]);
    }

    /**
     * Add member to community
     *
     * @param int $userId
     * @param string $role
     * @param bool $requireApproval
     * @return CommunityMember|null
     */
    public function addMember($userId, $role = CommunityMember::ROLE_MEMBER, $requireApproval = null)
    {
        if ($requireApproval === null) {
            $requireApproval = $this->join_policy === self::JOIN_APPROVAL;
        }

        $member = new CommunityMember();
        $member->community_id = $this->id;
        $member->user_id = $userId;
        $member->role = $role;
        $member->status = $requireApproval ? CommunityMember::STATUS_PENDING : CommunityMember::STATUS_ACTIVE;
        $member->joined_at = time();

        if ($member->save()) {
            if (!$requireApproval) {
                $this->updateCounters(['member_count' => 1]);
            }
            return $member;
        }

        return null;
    }

    /**
     * Remove member from community
     *
     * @param int $userId
     * @return bool
     */
    public function removeMember($userId)
    {
        $member = $this->getMemberRecord($userId);
        if (!$member) {
            return false;
        }

        $wasActive = $member->status === CommunityMember::STATUS_ACTIVE;
        if ($member->delete()) {
            if ($wasActive) {
                $this->updateCounters(['member_count' => -1]);
            }
            return true;
        }

        return false;
    }

    /**
     * Recalculate member count
     *
     * @return void
     */
    public function recalculateMemberCount()
    {
        $count = $this->getActiveMembers()->count();
        $this->updateAttributes(['member_count' => $count]);
    }

    /**
     * Recalculate post count
     *
     * @return void
     */
    public function recalculatePostCount()
    {
        $count = $this->getPosts()
            ->andWhere(['status' => CommunityPost::STATUS_PUBLISHED, 'parent_id' => null])
            ->count();
        $this->updateAttributes(['post_count' => $count]);
    }

    /**
     * Recalculate organization count
     *
     * @return void
     */
    public function recalculateOrganizationCount()
    {
        $count = $this->getActiveMemberOrganizations()->count();
        $this->updateAttributes(['organization_count' => $count]);
    }

    /**
     * Recalculate channel count
     *
     * @return void
     */
    public function recalculateChannelCount()
    {
        $count = $this->getActiveChannels()->count();
        $this->updateAttributes(['channel_count' => $count]);
    }

    // -------------------------------------------------------------------------
    // Member Organization Methods
    // -------------------------------------------------------------------------

    /**
     * Add organization to community
     *
     * @param int $organizationId
     * @param string $role
     * @param bool $requireApproval
     * @return CommunityOrganization|null
     */
    public function addMemberOrganization($organizationId, $role = CommunityOrganization::ROLE_MEMBER, $requireApproval = false)
    {
        // Check if already a member
        if ($this->isMemberOrganization($organizationId)) {
            return null;
        }

        $membership = new CommunityOrganization();
        $membership->community_id = $this->id;
        $membership->organization_id = $organizationId;
        $membership->role = $role;
        $membership->status = $requireApproval ? CommunityOrganization::STATUS_PENDING : CommunityOrganization::STATUS_ACTIVE;
        $membership->joined_at = $requireApproval ? null : time();

        if ($membership->save()) {
            if (!$requireApproval) {
                $this->updateCounters(['organization_count' => 1]);
            }
            return $membership;
        }

        return null;
    }

    /**
     * Remove organization from community
     *
     * @param int $organizationId
     * @return bool
     */
    public function removeMemberOrganization($organizationId)
    {
        $membership = CommunityOrganization::find()
            ->where(['community_id' => $this->id, 'organization_id' => $organizationId])
            ->one();

        if (!$membership) {
            return false;
        }

        $wasActive = $membership->status === CommunityOrganization::STATUS_ACTIVE;
        if ($membership->delete()) {
            if ($wasActive) {
                $this->updateCounters(['organization_count' => -1]);
            }
            return true;
        }

        return false;
    }

    /**
     * Check if organization is a member
     *
     * @param int $organizationId
     * @return bool
     */
    public function isMemberOrganization($organizationId)
    {
        return CommunityOrganization::isMember($this->id, $organizationId);
    }

    /**
     * Get organization's role in community
     *
     * @param int $organizationId
     * @return string|null
     */
    public function getOrganizationRole($organizationId)
    {
        $membership = CommunityOrganization::findActive()
            ->andWhere(['community_id' => $this->id, 'organization_id' => $organizationId])
            ->one();

        return $membership ? $membership->role : null;
    }

    /**
     * Check if user can access community (direct member OR via organization)
     *
     * @param int $userId
     * @return bool
     */
    public function canAccess($userId)
    {
        // Check direct membership
        if ($this->isMember($userId)) {
            return true;
        }

        // Check organization membership
        $userOrgs = OrganizationMember::find()
            ->select('organization_id')
            ->where(['user_id' => $userId, 'status' => OrganizationMember::STATUS_ACTIVE])
            ->column();

        if (empty($userOrgs)) {
            return false;
        }

        return CommunityOrganization::findActive()
            ->andWhere(['community_id' => $this->id])
            ->andWhere(['organization_id' => $userOrgs])
            ->exists();
    }

    /**
     * Get organization through which user accesses the community
     *
     * @param int $userId
     * @return Organization|null
     */
    public function getUserOrganizationInCommunity($userId)
    {
        $userOrgs = OrganizationMember::find()
            ->select('organization_id')
            ->where(['user_id' => $userId, 'status' => OrganizationMember::STATUS_ACTIVE])
            ->column();

        if (empty($userOrgs)) {
            return null;
        }

        $membership = CommunityOrganization::findActive()
            ->andWhere(['community_id' => $this->id])
            ->andWhere(['organization_id' => $userOrgs])
            ->one();

        return $membership ? $membership->organization : null;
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
            self::TYPE_PUBLIC => T::t('Public'),
            self::TYPE_PRIVATE => T::t('Private'),
            self::TYPE_SECRET => T::t('Secret'),
        ];
    }

    /**
     * Get join policy options
     *
     * @return array
     */
    public static function getJoinPolicyOptions()
    {
        return [
            self::JOIN_OPEN => T::t('Open'),
            self::JOIN_APPROVAL => T::t('Requires Approval'),
            self::JOIN_INVITE => T::t('Invite Only'),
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

    /**
     * Get feature options
     *
     * @return array
     */
    public static function getFeatureOptions()
    {
        return [
            'discussions' => T::t('Discussions'),
            'files' => T::t('File Sharing'),
            'events' => T::t('Events'),
            'messaging' => T::t('Private Messages'),
            'polls' => T::t('Polls'),
        ];
    }
}
